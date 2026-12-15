<?php

namespace Database\Seeders;

use App\Models\Organization\Department;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        // Parent Department
        $itDepartment = Department::updateOrCreate(
            ['code' => 'IT'],
            [
                'name' => 'IT Department',
                'description' => 'Overall Information Technology Department.',
                'parent_department_id' => null,
                'is_active' => true,
            ]
        );

        // Child Departments
        $departments = [
            [
                'code' => 'SD',
                'name' => 'Software Development',
                'description' => 'Function responsible for software development, application engineering, and system implementation.',
            ],
            [
                'code' => 'SA',
                'name' => 'System Analysis',
                'description' => 'Function responsible for business process analysis, system requirements, and solution design.',
            ],
            [
                'code' => 'INF',
                'name' => 'Infrastructure',
                'description' => 'Function responsible for IT infrastructure, network, server, security, and operational technology services.',
            ],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(
                ['code' => $department['code']],
                [
                    'name' => $department['name'],
                    'description' => $department['description'],
                    'parent_department_id' => $itDepartment->id,
                    'is_active' => true,
                ]
            );
        }
    }
}
