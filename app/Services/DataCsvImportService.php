<?php

namespace App\Services;

use App\Models\City;
use App\Models\Data;
use App\Models\Industry;
use App\Models\User;
use App\Services\BusinessCodeService;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DataCsvImportService
{
    private const MAX_ROWS = 5000;

    private const DELIMITERS = [',', ';', "\t", '|'];

    /**
     * @var array<int, string|null>
     */
    private const DEFAULT_COLUMN_FIELDS = [
        'industry_type',
        'calling_date',
        null,
        'business_name',
        'phone_number',
        'business_number',
        'contact_name',
        'linkedin_url',
        'facebook',
        'instagram',
        'email',
        'data_type',
        'meeting_start_date',
        'meeting_due_date',
        'notes',
    ];

    /**
     * @var array<int, string|null>
     */
    private const LEGACY_DEFAULT_COLUMN_FIELDS = [
        'industry_type',
        'calling_date',
        null,
        'business_name',
        'phone_number',
        'business_number',
        'contact_name',
        'website',
        'linkedin_url',
        'facebook',
        'instagram',
        'meeting_date',
        'meeting_start',
        'meeting_end',
    ];

    /**
     * @var array<string, string|null>
     */
    private const HEADER_FIELDS = [
        'data' => 'industry_type',
        'datatype' => 'industry_type',
        'datatypeindustrytype' => 'industry_type',
        'datatypeindustry' => 'industry_type',
        'industrytype' => 'industry_type',
        'callingdate' => 'calling_date',
        'sno' => null,
        'f1businessname' => 'business_name',
        'businessname' => 'business_name',
        'f2contactno' => 'phone_number',
        'contactno' => 'phone_number',
        'contactnumber' => 'phone_number',
        'phonenumber' => 'phone_number',
        'contactphone' => 'phone_number',
        'f3businessno' => 'business_number',
        'f3busniessno' => 'business_number',
        'businessno' => 'business_number',
        'businessnumber' => 'business_number',
        'mobilenumber' => 'business_number',
        'f4contactname' => 'contact_name',
        'contactname' => 'contact_name',
        'website' => 'website',
        'f5linwebsitek' => 'linkedin_url',
        'f5linkedinurl' => 'linkedin_url',
        'linwebsitek' => 'linkedin_url',
        'linkedin' => 'linkedin_url',
        'linkedinurl' => 'linkedin_url',
        'f6facebookpage' => 'facebook',
        'facebookpage' => 'facebook',
        'facebook' => 'facebook',
        'f7instagramid' => 'instagram',
        'instagramid' => 'instagram',
        'instagram' => 'instagram',
        'f8emailid' => 'email',
        'emailid' => 'email',
        'emailaddress' => 'email',
        'email' => 'email',
        'leadstype' => 'data_type',
        'leadtype' => 'data_type',
        'datastatus' => 'data_type',
        'meetingsdate' => 'meeting_start_date',
        'meetingstartdate' => 'meeting_start_date',
        'meetingddate' => 'meeting_due_date',
        'meetingduedate' => 'meeting_due_date',
        'notes' => 'notes',
        'meetingdate' => 'meeting_date',
        'meetingstart' => 'meeting_start',
        'meetingend' => 'meeting_end',
    ];

    /**
     * @return array{
     *     total_rows: int,
     *     valid_count: int,
     *     duplicate_count: int,
     *     invalid_count: int,
     *     rows: array<int, array<string, mixed>>
     * }
     */
    public function preview(string $filePath, string $dataMonth, City $city, Industry $industry): array
    {
        return $this->analyze($filePath, $dataMonth, $city, $industry);
    }

    /**
     * @return array{
     *     total_rows: int,
     *     imported_count: int,
     *     duplicate_count: int,
     *     invalid_count: int,
     *     issues: array<int, array<string, mixed>>
     * }
     */
    public function import(string $filePath, User $owner, string $dataMonth, City $city, Industry $industry): array
    {
        $analysis = $this->analyze($filePath, $dataMonth, $city, $industry);
        $validRows = array_filter($analysis['rows'], fn (array $row): bool => $row['status'] === 'Ready');

        DB::transaction(function () use ($validRows, $owner, $city, $industry): void {
            foreach ($validRows as $row) {
                Data::create([
                    ...$row['data'],
                    'owner_id' => $owner->id,
                    'city_id' => $city->id,
                    'industry_id' => $industry->id,
                ]);
            }
        });

        $issues = array_values(array_filter(
            $analysis['rows'],
            fn (array $row): bool => $row['status'] !== 'Ready',
        ));

        return [
            'total_rows' => $analysis['total_rows'],
            'imported_count' => count($validRows),
            'duplicate_count' => $analysis['duplicate_count'],
            'invalid_count' => $analysis['invalid_count'],
            'issues' => array_map(
                fn (array $row): array => [
                    'line' => $row['line'],
                    'business_name' => $row['business_name'],
                    'status' => $row['status'],
                    'errors' => $row['errors'],
                ],
                array_slice($issues, 0, 50),
            ),
        ];
    }

    /**
     * @return array{
     *     total_rows: int,
     *     valid_count: int,
     *     duplicate_count: int,
     *     invalid_count: int,
     *     rows: array<int, array<string, mixed>>
     * }
     */
    private function analyze(string $filePath, string $dataMonth, City $city, Industry $industry): array
    {
        $stream = fopen($filePath, 'rb');

        if (! is_resource($stream)) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded CSV could not be read. Please upload it again.',
            ]);
        }

        try {
            $delimiter = $this->detectDelimiter($stream);
            $headers = fgetcsv($stream, null, $delimiter, '"', '\\');

            while ($headers !== false && ($this->isBlankRecord($headers) || $this->isSeparatorPreamble($headers))) {
                $headers = fgetcsv($stream, null, $delimiter, '"', '\\');
            }

            if ($headers === false) {
                throw ValidationException::withMessages([
                    'file' => 'The uploaded CSV is empty.',
                ]);
            }

            $headerMap = $this->mapHeaders($headers);
            $hasRecognizedHeaders = $this->hasRecognizedHeader($headers);
            $headerlessColumnCounts = [
                count(self::DEFAULT_COLUMN_FIELDS),
                count(self::LEGACY_DEFAULT_COLUMN_FIELDS),
            ];
            $hasMappedHeaders = count(array_filter(
                $headerMap,
                fn (?string $field): bool => $field !== null,
            )) > 0;

            if (
                ! $hasMappedHeaders
                && (
                    $hasRecognizedHeaders
                    || (
                        count($headers) > 1
                        && ! in_array(count($headers), $headerlessColumnCounts, true)
                    )
                )
            ) {
                throw ValidationException::withMessages([
                    'file' => 'The CSV headers could not be matched. Use the documented headers or the supported headerless column order.',
                ]);
            }

            $hasHeaders = $hasRecognizedHeaders
                || ! in_array(count($headers), $headerlessColumnCounts, true);

            if (! $hasHeaders) {
                $headerMap = $this->defaultHeaderMap(count($headers));
            }

            $sourceRows = $this->readRows(
                $stream,
                $headerMap,
                $delimiter,
                $hasHeaders ? null : $headers,
            );
        } finally {
            fclose($stream);
        }

        $seenNumbers = $this->existingNumbers($sourceRows);
        $existingBusinessNames = DB::table('data')
            ->where('industry_id', $industry->id)
            ->where('city_id', $city->id)
            ->pluck('business_name_normalized')
            ->mapWithKeys(fn ($name): array => [(string) $name => true])
            ->all();
        $businessCodeService = app(BusinessCodeService::class);
        $rows = [];
        $validCount = 0;
        $duplicateCount = 0;
        $invalidCount = 0;

        foreach ($sourceRows as $sourceRow) {
            $row = $this->validateRow($sourceRow, $dataMonth, $industry);

            if ($row['errors'] !== []) {
                $row['status'] = 'Needs attention';
                $invalidCount++;
                $rows[] = $row;

                continue;
            }

            $numbers = array_values(array_filter([
                $row['data']['phone_number_normalized'],
                $row['data']['business_number_normalized'],
            ]));

            $normalizedBusinessName = $businessCodeService->normalizedBusinessName((string) $row['data']['business_name']);
            $businessNameKey = $normalizedBusinessName;
            if (array_intersect($numbers, array_keys($seenNumbers)) !== []) {
                $row['status'] = 'Duplicate';
                $row['errors'][] = 'Phone Number or Business Number already exists.';
                $duplicateCount++;
                $rows[] = $row;

                continue;
            }

            if ($normalizedBusinessName !== '' && isset($existingBusinessNames[$businessNameKey])) {
                $row['status'] = 'Duplicate';
                $row['errors'][] = 'Business Name already exists for this industry and city.';
                $duplicateCount++;
                $rows[] = $row;

                continue;
            }

            foreach ($numbers as $number) {
                $seenNumbers[$number] = true;
            }
            if ($normalizedBusinessName !== '') {
                $existingBusinessNames[$businessNameKey] = true;
            }

            $row['status'] = 'Ready';
            $validCount++;
            $rows[] = $row;
        }

        return [
            'total_rows' => count($sourceRows),
            'valid_count' => $validCount,
            'duplicate_count' => $duplicateCount,
            'invalid_count' => $invalidCount,
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<int, mixed>  $headers
     * @return array<int, string|null>
     */
    private function mapHeaders(array $headers): array
    {
        $headerMap = [];
        $mappedFields = [];

        foreach ($headers as $index => $header) {
            $normalizedHeader = $this->normalizeHeader((string) $header);
            $field = self::HEADER_FIELDS[$normalizedHeader] ?? null;

            if ($field !== null && isset($mappedFields[$field])) {
                throw ValidationException::withMessages([
                    'file' => "The CSV contains more than one column for {$field}.",
                ]);
            }

            if ($field !== null) {
                $mappedFields[$field] = true;
            }

            $headerMap[$index] = $field;
        }

        return $headerMap;
    }

    /**
     * @param  resource  $stream
     */
    private function detectDelimiter($stream): string
    {
        $bestDelimiter = ',';
        $bestRecognizedHeaders = -1;
        $bestColumnCount = -1;

        foreach (self::DELIMITERS as $delimiter) {
            rewind($stream);
            $record = fgetcsv($stream, null, $delimiter, '"', '\\');

            if ($record === false) {
                continue;
            }

            $recognizedHeaders = $this->recognizedHeaderCount($record);
            $columnCount = count($record);

            if (
                $recognizedHeaders > $bestRecognizedHeaders
                || ($recognizedHeaders === $bestRecognizedHeaders && $columnCount > $bestColumnCount)
            ) {
                $bestDelimiter = $delimiter;
                $bestRecognizedHeaders = $recognizedHeaders;
                $bestColumnCount = $columnCount;
            }
        }

        rewind($stream);

        return $bestDelimiter;
    }

    /**
     * @param  array<int, mixed>  $headers
     */
    private function hasRecognizedHeader(array $headers): bool
    {
        return $this->recognizedHeaderCount($headers) > 0;
    }

    /**
     * @param  array<int, mixed>  $headers
     */
    private function recognizedHeaderCount(array $headers): int
    {
        $count = 0;

        foreach ($headers as $header) {
            if (array_key_exists($this->normalizeHeader((string) $header), self::HEADER_FIELDS)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  array<int, mixed>  $record
     */
    private function isSeparatorPreamble(array $record): bool
    {
        return count($record) === 2
            && strtolower(trim((string) $record[0])) === 'sep='
            && trim((string) $record[1]) === '';
    }

    /**
     * @param  array<int, mixed>  $record
     */
    private function isBlankRecord(array $record): bool
    {
        return array_filter($record, fn ($value): bool => trim((string) $value) !== '') === [];
    }

    /**
     * @return array<int, string|null>
     */
    private function defaultHeaderMap(int $columnCount): array
    {
        $fields = $columnCount === count(self::DEFAULT_COLUMN_FIELDS)
            ? self::DEFAULT_COLUMN_FIELDS
            : self::LEGACY_DEFAULT_COLUMN_FIELDS;
        $headerMap = [];

        for ($index = 0; $index < $columnCount; $index++) {
            $headerMap[$index] = $fields[$index] ?? null;
        }

        return $headerMap;
    }

    /**
     * @param  resource  $stream
     * @param  array<int, string|null>  $headerMap
     * @param  array<int, mixed>|null  $firstDataRow
     * @return array<int, array{line: int, values: array<string, string>}>
     */
    private function readRows($stream, array $headerMap, string $delimiter, ?array $firstDataRow = null): array
    {
        $rows = [];
        $line = 0;

        if ($firstDataRow !== null) {
            $line++;
            $this->appendRow($rows, $firstDataRow, $headerMap, $line);
        }

        while (($csvRow = fgetcsv($stream, null, $delimiter, '"', '\\')) !== false) {
            $line++;
            $this->appendRow($rows, $csvRow, $headerMap, $line);
        }

        return $rows;
    }

    /**
     * @param  array<int, array{line: int, values: array<string, string>}>  $rows
     * @param  array<int, mixed>  $csvRow
     * @param  array<int, string|null>  $headerMap
     */
    private function appendRow(array &$rows, array $csvRow, array $headerMap, int $line): void
    {
        if (array_filter($csvRow, fn ($value): bool => trim((string) $value) !== '') === []) {
            return;
        }

        if (count($rows) >= self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'The CSV exceeds the maximum of '.self::MAX_ROWS.' data rows.',
            ]);
        }

        $values = [];
        foreach ($headerMap as $index => $field) {
            if ($field !== null) {
                $values[$field] = trim($this->toUtf8((string) ($csvRow[$index] ?? '')));
            }
        }

        $rows[] = ['line' => $line, 'values' => $values];
    }

    private function toUtf8(string $value): string
    {
        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        return mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }

    /**
     * @return array<string, Industry|null>
     */
    private function industryLookup(): array
    {
        $lookup = [];

        foreach (Industry::query()->get(['id', 'name', 'code']) as $industry) {
            foreach ([$industry->name, $industry->code] as $value) {
                $key = $this->normalizeIndustry($value);

                if (array_key_exists($key, $lookup)) {
                    if ($lookup[$key]?->id !== $industry->id) {
                        $lookup[$key] = null;
                    }
                } else {
                    $lookup[$key] = $industry;
                }
            }
        }

        return $lookup;
    }

    /**
     * @param  array<int, array{line: int, values: array<string, string>}>  $sourceRows
     * @return array<string, bool>
     */
    private function existingNumbers(array $sourceRows): array
    {
        $numbers = [];

        foreach ($sourceRows as $sourceRow) {
            foreach (['phone_number', 'business_number'] as $field) {
                $number = $this->normalizePhone($sourceRow['values'][$field] ?? '');
                if ($number !== '') {
                    $numbers[$number] = true;
                }
            }
        }

        if ($numbers === []) {
            return [];
        }

        $existingData = Data::query()
            ->whereIn('phone_number_normalized', array_keys($numbers))
            ->orWhereIn('business_number_normalized', array_keys($numbers))
            ->get(['phone_number_normalized', 'business_number_normalized']);

        $seenNumbers = [];
        foreach ($existingData as $dataRecord) {
            foreach ([$dataRecord->phone_number_normalized, $dataRecord->business_number_normalized] as $number) {
                if ($number !== null && $number !== '') {
                    $seenNumbers[$number] = true;
                }
            }
        }

        return $seenNumbers;
    }

    /**
     * @param  array{line: int, values: array<string, string>}  $sourceRow
     * @return array<string, mixed>
     */
    private function validateRow(
        array $sourceRow,
        string $dataMonth,
        Industry $industry,
    ): array {
        $values = $sourceRow['values'];
        $errors = [];
        $businessName = $values['business_name'] ?? '';
        $phoneNumber = $values['phone_number'] ?? '';
        $businessNumber = $values['business_number'] ?? '';
        $normalizedPhone = $this->normalizePhone($phoneNumber);
        $normalizedBusinessNumber = $this->normalizePhone($businessNumber);

        if (
            $businessName === ''
            && $normalizedPhone === ''
            && $normalizedBusinessNumber === ''
            && ($values['data_type'] ?? '') !== ''
        ) {
            $errors[] = 'Business Name or a phone number is required for a data record.';
        }

        if (mb_strlen($businessName) > 255) {
            $errors[] = 'Business Name exceeds 255 characters.';
        }

        foreach ([
            'Contact Name' => [$values['contact_name'] ?? '', 150],
            'Phone Number' => [$phoneNumber, 50],
            'Business Number' => [$businessNumber, 50],
            'Website' => [$values['website'] ?? '', 255],
            'LinkedIn URL' => [$values['linkedin_url'] ?? '', 255],
            'Facebook' => [$values['facebook'] ?? '', 255],
            'Instagram' => [$values['instagram'] ?? '', 255],
            'Email ID' => [$values['email'] ?? '', 255],
            'Data Status' => [$values['data_type'] ?? '', 255],
        ] as $label => [$value, $maxLength]) {
            if (mb_strlen($value) > $maxLength) {
                $errors[] = "{$label} exceeds {$maxLength} characters.";
            }
        }

        $callingDate = $this->parseDate($values['calling_date'] ?? '');
        if (($values['calling_date'] ?? '') !== '' && $callingDate === null) {
            $errors[] = 'Calling Date is invalid.';
        }

        $meetingDate = $this->parseDate($values['meeting_date'] ?? '');
        if (($values['meeting_date'] ?? '') !== '' && $meetingDate === null) {
            $errors[] = 'Meeting Date is invalid.';
        }

        $meetingStart = $this->parseTime($values['meeting_start'] ?? '');
        if (($values['meeting_start'] ?? '') !== '' && $meetingStart === null) {
            $errors[] = 'Meeting Start is invalid.';
        }

        $meetingEnd = $this->parseTime($values['meeting_end'] ?? '');
        if (($values['meeting_end'] ?? '') !== '' && $meetingEnd === null) {
            $errors[] = 'Meeting End is invalid.';
        }

        $meetingStartDate = $this->parseDate($values['meeting_start_date'] ?? '');
        if (($values['meeting_start_date'] ?? '') !== '' && $meetingStartDate === null) {
            $errors[] = 'Meeting (S) Date is invalid.';
        }

        $meetingDueDate = $this->parseDate($values['meeting_due_date'] ?? '');
        if (($values['meeting_due_date'] ?? '') !== '' && $meetingDueDate === null) {
            $errors[] = 'Meeting (D) Date is invalid.';
        }

        if ($meetingStart !== null && $meetingEnd !== null && $meetingEnd <= $meetingStart) {
            $errors[] = 'Meeting End must be later than Meeting Start.';
        }

        return [
            'line' => $sourceRow['line'],
            'business_name' => $businessName,
            'industry_type' => $industry->name,
            'data_month' => $dataMonth,
            'phone_number' => $phoneNumber,
            'business_number' => $businessNumber,
            'contact_name' => $values['contact_name'] ?? '',
            'calling_date' => $callingDate,
            'meeting_date' => $meetingDate,
            'meeting_start' => $meetingStart,
            'meeting_end' => $meetingEnd,
            'linkedin_url' => $values['linkedin_url'] ?? '',
            'facebook' => $values['facebook'] ?? '',
            'instagram' => $values['instagram'] ?? '',
            'email' => $values['email'] ?? '',
            'data_type' => $values['data_type'] ?? '',
            'meeting_start_date' => $meetingStartDate,
            'meeting_due_date' => $meetingDueDate,
            'notes' => $values['notes'] ?? '',
            'errors' => $errors,
            'status' => '',
            'data' => [
                'industry_id' => $industry->id,
                'data_month' => $dataMonth,
                'business_name' => $businessName,
                'business_name_normalized' => app(BusinessCodeService::class)->normalizedBusinessName($businessName),
                'contact_name' => $values['contact_name'] ?? null,
                'phone_number' => $phoneNumber !== '' ? $phoneNumber : null,
                'phone_number_normalized' => $normalizedPhone !== '' ? $normalizedPhone : null,
                'business_number' => $businessNumber !== '' ? $businessNumber : null,
                'business_number_normalized' => $normalizedBusinessNumber !== '' ? $normalizedBusinessNumber : null,
                'website' => $values['website'] ?? null,
                'linkedin_url' => $values['linkedin_url'] ?? null,
                'facebook' => $values['facebook'] ?? null,
                'instagram' => $values['instagram'] ?? null,
                'email' => ($values['email'] ?? '') !== '' ? $values['email'] : null,
                'data_type' => ($values['data_type'] ?? '') !== '' ? $values['data_type'] : null,
                'meeting_start_date' => $meetingStartDate,
                'meeting_due_date' => $meetingDueDate,
                'notes' => ($values['notes'] ?? '') !== '' ? $values['notes'] : null,
                'calling_date' => $callingDate,
                'meeting_date' => $meetingDate,
                'meeting_start' => $meetingStart,
                'meeting_end' => $meetingEnd,
            ],
        ];
    }

    private function normalizeHeader(string $header): string
    {
        $header = ltrim($header, "\xEF\xBB\xBF");

        return strtolower(preg_replace('/[^a-z0-9]/i', '', trim($header)) ?? '');
    }

    private function normalizeIndustry(string $value): string
    {
        $value = preg_replace('/^\p{L}\.\s*/u', '', trim($value)) ?? trim($value);
        $value = str_replace('&', ' and ', $value);
        $value = mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? $value);
        $words = preg_split('/\s+/', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $pluralAliases = [
            'packers' => 'packer',
            'movers' => 'mover',
            'tours' => 'tour',
            'travels' => 'travel',
        ];

        return implode(' ', array_map(
            fn (string $word): string => $pluralAliases[$word] ?? $word,
            $words,
        ));
    }

    private function normalizePhone(string $value): string
    {
        return preg_replace('/\D+/', '', trim($value)) ?? '';
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value >= 1 && (float) $value <= 100000) {
            $days = (int) floor((float) $value);

            return (new DateTimeImmutable('1899-12-30'))->modify("+{$days} days")->format('Y-m-d');
        }

        foreach ([
            '!Y-m-d',
            '!Y-m-d H:i:s',
            '!Y-m-d H:i',
            '!d/m/Y',
            '!d/m/y',
            '!m/d/Y',
            '!m/d/y',
            '!d-m-Y',
            '!m-d-Y',
            '!d.m.Y',
            '!j M Y',
            '!j F Y',
        ] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    private function parseTime(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            $seconds = (int) round((float) $value * 86400);
            if ($seconds >= 86400) {
                return null;
            }

            return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
        }

        foreach (['!H:i:s', '!H:i', '!g:i A', '!g:i:s A', '!h:i A', '!h:i:s A'] as $format) {
            $time = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            if ($time !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $time->format('H:i:s');
            }
        }

        return null;
    }
}
