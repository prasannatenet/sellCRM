<?php

namespace Database\Seeders;

use App\Models\Designation;
use App\Models\User;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class EmployeeSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Number of employees to seed.
     */
    public const COUNT = 10;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $designations = $this->ensureDesignationsExist();

        for ($i = 1; $i <= self::COUNT; $i++) {
            $employeeId = sprintf('EMP-%03d', $i);

            if (User::where('employee_id', $employeeId)->exists()) {
                continue;
            }

            $designation = $designations[($i - 1) % $designations->count()];

            EmployeeFactory::new()->create([
                'employee_id' => $employeeId,
                'designation' => $designation->name,
                'designation_id' => $designation->id,
            ]);
        }

        $this->command?->info('Seeded '.self::COUNT.' employees.');
    }

    /**
     * Ensure active designations exist for the employees.
     *
     * @return Collection<int, Designation>
     */
    private function ensureDesignationsExist(): Collection
    {
        $designations = [
            ['name' => 'Sales Manager', 'code' => 'SM', 'sort_order' => 10],
            ['name' => 'Team Leader', 'code' => 'TL', 'sort_order' => 20],
            ['name' => 'BDE', 'code' => 'BDE', 'sort_order' => 30],
            ['name' => 'BE', 'code' => 'BE', 'sort_order' => 40],
            ['name' => 'Sales Executive', 'code' => 'SE', 'sort_order' => 50],
        ];

        return collect($designations)->map(function (array $designation): Designation {
            return Designation::updateOrCreate(
                ['code' => $designation['code']],
                array_merge($designation, [
                    'handles_team' => false,
                    'is_active' => true,
                ]),
            );
        });
    }
}
