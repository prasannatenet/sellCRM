<?php

namespace Database\Seeders;

use App\Models\Designation;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (['Sales Manager', 'Team Leader', 'BDE', 'BE', 'Sales Executive'] as $legacyName) {
            $legacyDesignation = Designation::where('name', $legacyName)->first();

            if ($legacyDesignation && ! $legacyDesignation->users()->exists()) {
                $legacyDesignation->delete();
            } elseif ($legacyDesignation) {
                $legacyDesignation->update(['is_active' => false]);
            }
        }

        $adminDesignation = Designation::updateOrCreate(
            ['name' => 'Head(Sales and marketing)'],
            ['code' => 'HSM', 'sort_order' => 10, 'handles_team' => true, 'is_active' => true],
        );

        $permissions = [
            ['Dashboard', 'dashboard', 'Core'],
            ['Data', 'data', 'CRM'],
            ['Lead Sharing', 'lead_sharing', 'CRM'],
            ['Follow-ups', 'followups', 'CRM'],
            ['Calls', 'calls', 'CRM'],
            ['Teams', 'teams', 'Management'],
            ['Employees', 'employees', 'Management'],
            ['Data Imports', 'imports', 'Administration'],
            ['Data Distribution', 'distribution', 'Administration'],
            ['Reports', 'reports', 'Reporting'],
            ['Live Activity', 'live_activity', 'Monitoring'],
            ['Notifications', 'notifications', 'Communication'],
            ['Settings', 'settings', 'Administration'],
            ['Audit Logs', 'audit_logs', 'Administration'],
        ];

        foreach ($permissions as [$name, $slug, $group]) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'group' => $group],
            );
        }

        User::updateOrCreate(
            ['email' => 'admin@crm.local'],
            [
                'name' => 'Super Admin',
                'password' => 'Admin@123',
                'role' => User::ROLE_SUPER_ADMIN,
                'employee_id' => 'ADM-001',
                'designation' => $adminDesignation->name,
                'designation_id' => $adminDesignation->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $this->call(EmployeeSeeder::class);
    }
}
