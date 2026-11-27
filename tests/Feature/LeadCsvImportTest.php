<?php

namespace Tests\Feature;

use App\Models\Industry;
use App\Models\Lead;
use App\Models\Permission;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LeadCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = [
        'Industry Type',
        'Calling Date',
        'S.NO',
        'Business Name',
        'Phone Number',
        'Business Number',
        'Contact Name',
        'Website',
        'LinkedIn URL',
        'Facebook',
        'Instagram',
        'Meeting Date',
        'Meeting Start',
        'Meeting End',
    ];

    private const REQUESTED_HEADERS = [
        'Data Type (Industry type)',
        'Calling Date',
        'S.No',
        '(F1) Business Name',
        '(F2) Contact No',
        '(F3) Business No',
        '(F4) Contact Name',
        '(F5) LinWebsite k',
        '(F6) Facebook Page',
        '(F7) Instagram ID',
        '(F8) Email ID',
        'Leads Type',
        'Meeting (S) Date',
        'Meeting (D) Date',
        'Notes',
    ];

    public function test_import_maps_the_requested_csv_columns_and_shows_them_in_preview(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        $industry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-11',
            'file' => $this->csvFile([
                [
                    'Packer & Mover',
                    '2026-11-27',
                    '1',
                    'North Star Movers',
                    '+91 98765 43210',
                    '020 1234',
                    'Asha Patel',
                    'https://linkedin.example/northstar',
                    'https://facebook.example/northstar',
                    'https://instagram.example/northstar',
                    'info@northstar.example',
                    'Hot',
                    '2026-11-28',
                    '2026-12-01',
                    'Call before noon',
                ],
            ], self::REQUESTED_HEADERS),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 1)
            ->assertSee('North Star Movers')
            ->assertSee('info@northstar.example')
            ->assertSee('Hot')
            ->assertSee('2026-11-28')
            ->assertSee('2026-12-01')
            ->assertSee('Call before noon');

        $this->post(route('leads.imports.confirm'), [
            'token' => $previewResponse->viewData('token'),
        ])->assertRedirect(route('leads.imports.index'));

        $lead = Lead::where('business_name', 'North Star Movers')->firstOrFail();
        $this->assertSame($industry->id, $lead->industry_id);
        $this->assertSame('+91 98765 43210', $lead->phone_number);
        $this->assertSame('020 1234', $lead->business_number);
        $this->assertSame('Asha Patel', $lead->contact_name);
        $this->assertSame('info@northstar.example', $lead->email);
        $this->assertSame('Hot', $lead->lead_type);
        $this->assertSame('https://linkedin.example/northstar', $lead->linkedin_url);
        $this->assertSame('https://facebook.example/northstar', $lead->facebook);
        $this->assertSame('https://instagram.example/northstar', $lead->instagram);
        $this->assertSame('2026-11-28', $lead->meeting_start_date->toDateString());
        $this->assertSame('2026-12-01', $lead->meeting_due_date->toDateString());
        $this->assertSame('Call before noon', $lead->notes);
        $this->actingAs($employee)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee('info@northstar.example')
            ->assertSee('Hot')
            ->assertSee('Start: 2026-11-28')
            ->assertSee('Due: 2026-12-01');
    }

    public function test_excel_separator_preamble_is_skipped_before_reading_csv_headers(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-11',
            'file' => $this->csvFile([
                [
                    'Packer & Mover',
                    '2026-11-27',
                    '1',
                    'Excel Separator Movers',
                    '1234567890',
                    '',
                    '',
                    '',
                    '',
                    '',
                    'info@example.test',
                    'Warm',
                    '',
                    '',
                    '',
                ],
            ], self::REQUESTED_HEADERS, ',', true, true),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 1)
            ->assertSee('Excel Separator Movers')
            ->assertSee('info@example.test');
    }

    public function test_unrecognized_multi_column_headers_are_rejected_instead_of_showing_blank_leads(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();

        $response = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-11',
            'file' => $this->csvFile([
                ['Packer & Mover', 'Movers Company', '1234567890'],
            ], ['Unknown Industry', 'Company Title', 'Contact Phone']),
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors('file');
    }

    public function test_employee_can_preview_and_import_leads_owned_by_the_uploader(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        $industry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);
        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-11',
            'file' => $this->csvFile([
                [
                    'Packer & Mover',
                    '27/11/2026',
                    '1',
                    'North Star Movers',
                    '+91 98765 43210',
                    '020 1234',
                    'Asha Patel',
                    'https://northstar.example',
                    'https://linkedin.example/northstar',
                    'https://facebook.example/northstar',
                    'https://instagram.example/northstar',
                    '28/11/2026',
                    '9:30 AM',
                    '10:30 AM',
                ],
            ]),
        ]);

        $previewResponse->assertOk()->assertViewIs('leads.import-preview');
        $previewResponse->assertViewHas('preview.valid_count', 1);
        $token = $previewResponse->viewData('token');

        $response = $this->post(route('leads.imports.confirm'), ['token' => $token]);

        $response->assertRedirect(route('leads.imports.index'));
        $this->assertDatabaseHas('leads', [
            'owner_id' => $employee->id,
            'industry_id' => $industry->id,
            'business_name' => 'North Star Movers',
            'phone_number_normalized' => '919876543210',
            'business_number_normalized' => '0201234',
            'meeting_start' => '09:30:00',
            'meeting_end' => '10:30:00',
        ]);
        $lead = Lead::where('business_name', 'North Star Movers')->firstOrFail();
        $this->assertSame('2026-11-01', $lead->lead_month->toDateString());
        $this->assertSame('2026-11-27', $lead->calling_date->toDateString());
        $this->assertSame('2026-11-28', $lead->meeting_date->toDateString());
        $this->assertSame(1, session('lead_import_result')['imported_count']);
        $this->actingAs($employee)
            ->get(route('leads.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('North Star Movers');
        $this->get(route('leads.index', ['month' => '2026-10']))
            ->assertOk()
            ->assertDontSee('North Star Movers');
    }

    public function test_one_csv_assigns_each_lead_to_its_matching_industry(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        $movingIndustry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);
        $travelIndustry = Industry::create([
            'name' => 'Tour and Travel',
            'code' => 'TOUR_TRAVEL',
        ]);

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-07',
            'file' => $this->csvFile([
                ['Packer & Mover', '', '1', 'Mover Lead', '1230001', '', '', '', '', '', '', '', '', ''],
                ['TOUR_TRAVEL', '', '2', 'Travel Lead', '1230002', '', '', '', '', '', '', '', '', ''],
            ]),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 2)
            ->assertSee('Mover Lead')
            ->assertSee('Travel Lead');

        $this->post(route('leads.imports.confirm'), [
            'token' => $previewResponse->viewData('token'),
        ])->assertRedirect(route('leads.imports.index'));

        $this->assertDatabaseHas('leads', [
            'business_name' => 'Mover Lead',
            'industry_id' => $movingIndustry->id,
        ]);
        $this->assertDatabaseHas('leads', [
            'business_name' => 'Travel Lead',
            'industry_id' => $travelIndustry->id,
        ]);
    }

    public function test_import_skips_phone_or_business_number_duplicates_in_existing_data_and_csv(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        $industry = Industry::create([
            'name' => 'Tour and Travel',
            'code' => 'TOUR_TRAVEL',
        ]);
        Lead::create([
            'owner_id' => $employee->id,
            'industry_id' => $industry->id,
            'business_name' => 'Existing Lead',
            'phone_number' => '555-0001',
            'phone_number_normalized' => '5550001',
        ]);

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-01',
            'file' => $this->csvFile([
                ['Tour and Travel', '', '1', 'Existing Match', '7770001', '5550001', '', '', '', '', '', '', '', ''],
                ['TOUR_TRAVEL', '', '2', 'New Travel Lead', '7770002', '8880002', '', '', '', '', '', '', '', ''],
                ['Tour and Travel', '', '3', 'CSV Duplicate', '8880002', '9990003', '', '', '', '', '', '', '', ''],
            ]),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.duplicate_count', 2)
            ->assertViewHas('preview.valid_count', 1);

        $this->post(route('leads.imports.confirm'), [
            'token' => $previewResponse->viewData('token'),
        ])->assertRedirect(route('leads.imports.index'));

        $this->assertDatabaseCount('leads', 2);
        $this->assertDatabaseHas('leads', [
            'business_name' => 'New Travel Lead',
            'owner_id' => $employee->id,
            'industry_id' => $industry->id,
        ]);
        $lead = Lead::where('business_name', 'New Travel Lead')->firstOrFail();
        $this->assertSame('2026-01-01', $lead->lead_month->toDateString());
        $this->assertDatabaseMissing('leads', ['business_name' => 'CSV Duplicate']);
    }

    public function test_rows_with_unknown_industries_are_reported_and_not_imported(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        $industry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-03',
            'file' => $this->csvFile([
                ['Unknown Industry', '', '1', 'Unmatched Lead', '1234567', '', '', '', '', '', '', '', '', ''],
            ]),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.invalid_count', 1)
            ->assertSee('does not match an admin-created industry name or code');

        $this->post(route('leads.imports.confirm'), [
            'token' => $previewResponse->viewData('token'),
        ])->assertRedirect(route('leads.imports.index'));

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_row_with_empty_lead_fields_is_imported_using_selected_industry_and_month(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        $industry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-02',
            'file' => $this->csvFile([
                ['', '', '1', '', '', '', '', '', '', '', '', '', '', ''],
            ]),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 1)
            ->assertViewHas('preview.invalid_count', 0);

        $this->post(route('leads.imports.confirm'), [
            'token' => $previewResponse->viewData('token'),
        ])->assertRedirect(route('leads.imports.index'));

        $this->assertDatabaseHas('leads', [
            'owner_id' => $employee->id,
            'industry_id' => null,
            'business_name' => '',
            'phone_number_normalized' => null,
            'business_number_normalized' => null,
        ]);
        $lead = Lead::firstOrFail();
        $this->assertSame('2026-02-01', $lead->lead_month->toDateString());
        $this->actingAs($employee)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee('Unassigned');
    }

    public function test_csv_with_no_recognized_columns_can_still_import_rows(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-04',
            'file' => $this->csvFile([['1']], ['Legacy Row']),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 1)
            ->assertViewHas('preview.invalid_count', 0);

        $this->post(route('leads.imports.confirm'), [
            'token' => $previewResponse->viewData('token'),
        ])->assertRedirect(route('leads.imports.index'));

        $this->assertDatabaseHas('leads', [
            'owner_id' => $employee->id,
            'industry_id' => null,
            'business_name' => '',
        ]);
    }

    public function test_semicolon_csv_preview_displays_values_and_maps_mobile_number(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        $industry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);
        $headers = self::HEADERS;
        $headers[5] = 'Mobile Number';

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-05',
            'file' => $this->csvFile([
                [
                    'Packer & Mover',
                    '27/11/2026',
                    '1',
                    'Semicolon Movers',
                    '+91 98765 43210',
                    '020 1234',
                    'Asha Patel',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                ],
            ], $headers, ';'),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 1)
            ->assertSee('Semicolon Movers')
            ->assertSee('020 1234');
    }

    public function test_headerless_csv_uses_the_standard_column_order_and_preserves_its_first_row(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        $industry = Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-06',
            'file' => $this->csvFile([
                [
                    'Packer & Mover',
                    '',
                    '1',
                    'Headerless Movers',
                    '1234567890',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                ],
            ], null, ',', false),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 1)
            ->assertSee('Headerless Movers')
            ->assertSee('1234567890');
    }

    public function test_headerless_csv_uses_the_requested_column_order(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();
        Industry::create([
            'name' => 'Packer & Mover',
            'code' => 'PACKER_MOVER',
        ]);

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-06',
            'file' => $this->csvFile([
                [
                    'Packer & Mover',
                    '',
                    '1',
                    'Headerless Modern Movers',
                    '1234567890',
                    '',
                    '',
                    'https://linkedin.example/movers',
                    '',
                    '',
                    'info@movers.example',
                    'Warm',
                    '2026-06-15',
                    '2026-06-20',
                    'Follow up next week',
                ],
            ], null, ',', false),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 1)
            ->assertSee('Headerless Modern Movers')
            ->assertSee('info@movers.example')
            ->assertSee('Warm')
            ->assertSee('2026-06-15')
            ->assertSee('2026-06-20')
            ->assertSee('Follow up next week');
    }

    public function test_invalid_meeting_start_date_is_reported_in_the_import_preview(): void
    {
        Storage::fake('local');
        $employee = $this->employeeWithImportPermission();

        $previewResponse = $this->actingAs($employee)->post(route('leads.imports.preview'), [
            'lead_month' => '2026-06',
            'file' => $this->csvFile([
                [
                    '',
                    '',
                    '1',
                    'Invalid Date Lead',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    'not-a-date',
                    '',
                    '',
                ],
            ], self::REQUESTED_HEADERS),
        ]);

        $previewResponse->assertOk()
            ->assertViewHas('preview.valid_count', 0)
            ->assertViewHas('preview.invalid_count', 1)
            ->assertSee('Meeting (S) Date is invalid.');
    }

    public function test_import_form_does_not_ask_for_one_industry_for_the_whole_csv(): void
    {
        $employee = $this->employeeWithImportPermission();

        $this->actingAs($employee)
            ->get(route('leads.imports.index'))
            ->assertOk()
            ->assertDontSee('Select an industry')
            ->assertSee('Industry Type');
    }

    public function test_employee_without_import_permission_cannot_upload_csv(): void
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $this->actingAs($employee)
            ->get(route('leads.imports.index'))
            ->assertForbidden();
    }

    private function employeeWithImportPermission(): User
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
        $team = Team::create([
            'name' => 'Import Team',
            'code' => 'IMPORT',
            'is_active' => true,
        ]);
        $membership = TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $employee->id,
            'is_active' => true,
        ]);
        foreach (['imports' => 'Lead Imports', 'leads' => 'Leads'] as $slug => $name) {
            $permission = Permission::create([
                'name' => $name,
                'slug' => $slug,
                'group' => 'Administration',
            ]);
            $membership->permissions()->attach($permission);
        }

        return $employee;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, string>|null  $headers
     */
    private function csvFile(
        array $rows,
        ?array $headers = null,
        string $delimiter = ',',
        bool $includeHeaders = true,
        bool $includeSeparatorPreamble = false,
    ): UploadedFile {
        $stream = fopen('php://temp', 'r+');
        if ($includeSeparatorPreamble) {
            fwrite($stream, 'sep='.$delimiter.PHP_EOL);
        }

        if ($includeHeaders) {
            fputcsv($stream, $headers ?? self::HEADERS, $delimiter, '"', '\\');
        }

        foreach ($rows as $row) {
            fputcsv($stream, $row, $delimiter, '"', '\\');
        }

        rewind($stream);
        $contents = stream_get_contents($stream);
        fclose($stream);

        return UploadedFile::fake()->createWithContent('leads.csv', $contents);
    }
}
