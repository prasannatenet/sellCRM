<?php

namespace App\Services;

use App\Models\Industry;
use App\Models\Lead;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadCsvImportService
{
    private const MAX_ROWS = 5000;

    /**
     * @var array<string, string|null>
     */
    private const HEADER_FIELDS = [
        'industrytype' => 'industry_type',
        'callingdate' => 'calling_date',
        'sno' => null,
        'businessname' => 'business_name',
        'phonenumber' => 'phone_number',
        'businessnumber' => 'business_number',
        'contactname' => 'contact_name',
        'website' => 'website',
        'linkedin' => 'linkedin_url',
        'linkedinurl' => 'linkedin_url',
        'facebook' => 'facebook',
        'instagram' => 'instagram',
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
    public function preview(string $filePath): array
    {
        return $this->analyze($filePath);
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
    public function import(string $filePath, User $owner): array
    {
        $analysis = $this->analyze($filePath);
        $validRows = array_filter($analysis['rows'], fn (array $row): bool => $row['status'] === 'Ready');

        DB::transaction(function () use ($validRows, $owner): void {
            foreach ($validRows as $row) {
                Lead::create([
                    ...$row['data'],
                    'owner_id' => $owner->id,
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
    private function analyze(string $filePath): array
    {
        $stream = fopen($filePath, 'rb');

        if (! is_resource($stream)) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded CSV could not be read. Please upload it again.',
            ]);
        }

        try {
            $headers = fgetcsv($stream, null, ',', '"', '\\');

            if ($headers === false) {
                throw ValidationException::withMessages([
                    'file' => 'The uploaded CSV is empty.',
                ]);
            }

            $headerMap = $this->mapHeaders($headers);
            $this->validateHeaders($headerMap);
            $sourceRows = $this->readRows($stream, $headerMap);
        } finally {
            fclose($stream);
        }

        $industries = $this->industryLookup();
        $seenNumbers = $this->existingNumbers($sourceRows);
        $rows = [];
        $validCount = 0;
        $duplicateCount = 0;
        $invalidCount = 0;

        foreach ($sourceRows as $sourceRow) {
            $row = $this->validateRow($sourceRow, $industries);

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

            if (array_intersect($numbers, array_keys($seenNumbers)) !== []) {
                $row['status'] = 'Duplicate';
                $row['errors'][] = 'Phone Number or Business Number already exists.';
                $duplicateCount++;
                $rows[] = $row;

                continue;
            }

            foreach ($numbers as $number) {
                $seenNumbers[$number] = true;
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
     * @param  array<int, string|null>  $headerMap
     */
    private function validateHeaders(array $headerMap): void
    {
        $mappedFields = array_values(array_filter($headerMap));
        $missingHeaders = array_diff(['industry_type', 'business_name'], $mappedFields);

        if (! in_array('phone_number', $mappedFields, true) && ! in_array('business_number', $mappedFields, true)) {
            $missingHeaders[] = 'Phone Number or Business Number';
        }

        if ($missingHeaders !== []) {
            throw ValidationException::withMessages([
                'file' => 'The CSV is missing required columns: '.implode(', ', $missingHeaders).'.',
            ]);
        }
    }

    /**
     * @param  resource  $stream
     * @param  array<int, string|null>  $headerMap
     * @return array<int, array{line: int, values: array<string, string>}>
     */
    private function readRows($stream, array $headerMap): array
    {
        $rows = [];
        $line = 1;

        while (($csvRow = fgetcsv($stream, null, ',', '"', '\\')) !== false) {
            $line++;

            if (array_filter($csvRow, fn ($value): bool => trim((string) $value) !== '') === []) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                throw ValidationException::withMessages([
                    'file' => 'The CSV exceeds the maximum of '.self::MAX_ROWS.' data rows.',
                ]);
            }

            $values = [];
            foreach ($headerMap as $index => $field) {
                if ($field !== null) {
                    $values[$field] = trim((string) ($csvRow[$index] ?? ''));
                }
            }

            $rows[] = ['line' => $line, 'values' => $values];
        }

        return $rows;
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
                    $lookup[$key] = null;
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

        $existingLeads = Lead::query()
            ->whereIn('phone_number_normalized', array_keys($numbers))
            ->orWhereIn('business_number_normalized', array_keys($numbers))
            ->get(['phone_number_normalized', 'business_number_normalized']);

        $seenNumbers = [];
        foreach ($existingLeads as $lead) {
            foreach ([$lead->phone_number_normalized, $lead->business_number_normalized] as $number) {
                if ($number !== null && $number !== '') {
                    $seenNumbers[$number] = true;
                }
            }
        }

        return $seenNumbers;
    }

    /**
     * @param  array{line: int, values: array<string, string>}  $sourceRow
     * @param  array<string, Industry|null>  $industries
     * @return array<string, mixed>
     */
    private function validateRow(array $sourceRow, array $industries): array
    {
        $values = $sourceRow['values'];
        $errors = [];
        $businessName = $values['business_name'] ?? '';
        $industryType = $values['industry_type'] ?? '';
        $industry = $industries[$this->normalizeIndustry($industryType)] ?? null;
        $phoneNumber = $values['phone_number'] ?? '';
        $businessNumber = $values['business_number'] ?? '';
        $normalizedPhone = $this->normalizePhone($phoneNumber);
        $normalizedBusinessNumber = $this->normalizePhone($businessNumber);

        if ($businessName === '') {
            $errors[] = 'Business Name is required.';
        } elseif (mb_strlen($businessName) > 255) {
            $errors[] = 'Business Name exceeds 255 characters.';
        }

        if ($industryType === '') {
            $errors[] = 'Industry Type is required.';
        } elseif ($industry === null) {
            $errors[] = "Industry Type '{$industryType}' does not match an admin-created industry name or code.";
        }

        if ($normalizedPhone === '' && $normalizedBusinessNumber === '') {
            $errors[] = 'Provide a Phone Number or Business Number.';
        }

        foreach ([
            'Contact Name' => [$values['contact_name'] ?? '', 150],
            'Phone Number' => [$phoneNumber, 50],
            'Business Number' => [$businessNumber, 50],
            'Website' => [$values['website'] ?? '', 255],
            'LinkedIn URL' => [$values['linkedin_url'] ?? '', 255],
            'Facebook' => [$values['facebook'] ?? '', 255],
            'Instagram' => [$values['instagram'] ?? '', 255],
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

        if ($meetingStart !== null && $meetingEnd !== null && $meetingEnd <= $meetingStart) {
            $errors[] = 'Meeting End must be later than Meeting Start.';
        }

        return [
            'line' => $sourceRow['line'],
            'business_name' => $businessName,
            'industry_type' => $industryType,
            'phone_number' => $phoneNumber,
            'business_number' => $businessNumber,
            'contact_name' => $values['contact_name'] ?? '',
            'calling_date' => $callingDate,
            'meeting_date' => $meetingDate,
            'meeting_start' => $meetingStart,
            'meeting_end' => $meetingEnd,
            'errors' => $errors,
            'status' => '',
            'data' => [
                'industry_id' => $industry?->id,
                'business_name' => $businessName,
                'contact_name' => $values['contact_name'] ?? null,
                'phone_number' => $phoneNumber !== '' ? $phoneNumber : null,
                'phone_number_normalized' => $normalizedPhone !== '' ? $normalizedPhone : null,
                'business_number' => $businessNumber !== '' ? $businessNumber : null,
                'business_number_normalized' => $normalizedBusinessNumber !== '' ? $normalizedBusinessNumber : null,
                'website' => $values['website'] ?? null,
                'linkedin_url' => $values['linkedin_url'] ?? null,
                'facebook' => $values['facebook'] ?? null,
                'instagram' => $values['instagram'] ?? null,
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
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($value)) ?? '');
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
