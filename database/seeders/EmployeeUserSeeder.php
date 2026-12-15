<?php

namespace Database\Seeders;

use App\Models\Organization\Department;
use App\Models\Organization\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class EmployeeUserSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $department = Department::where('code', 'IT')
                ->firstOrFail();

            $role = Role::findByName(
                'Head of IT Department',
                'web'
            );

            $employee = Employee::firstOrCreate(
                [
                    'employee_code' => 'EMP0001',
                ],
                [
                    'department_id' => $department->id,
                    'team_id' => null,
                    'name' => 'Andika Administrator',
                    'email' => 'andika@pastijayamandiri.com',
                    'position' => 'Head of IT Department',
                    'manager_id' => null,
                    'join_date' => null,
                    'is_active' => true,
                ]
            );

            // Validate existing employee data.
            if (
                $employee->department_id !== $department->id ||
                $employee->name !== 'Andika Administrator' ||
                $employee->position !== 'Head of IT Department'
            ) {
                throw new RuntimeException(
                    'Existing employee EMP0001 does not match the administrator configuration.'
                );
            }

            $user = User::where('employee_id', $employee->id)
                ->first();

            if (!$user) {
                $password = config('app.initial_admin_password');

                if (!is_string($password) || $password === '') {
                    throw new RuntimeException(
                        'IT_ADMIN_PASSWORD must be configured in the .env file.'
                    );
                }

                // Prevent username or email conflicts.
                $conflictingUser = User::where('username', 'andika')
                    ->orWhere('email', 'andika@pastijayamandiri.com')
                    ->exists();

                if ($conflictingUser) {
                    throw new RuntimeException(
                        'Username or email is already used by another account.'
                    );
                }

                $user = User::create([
                    'employee_id' => $employee->id,
                    'username' => 'andika',
                    'name' => 'Andika Administrator',
                    'email' => 'andika@pastijayamandiri.com',
                    'password' => $password,
                    'is_active' => true,
                ]);
            } else {
                if (
                    $user->username !== 'andika' ||
                    $user->email !== 'andika@pastijayamandiri.com'
                ) {
                    throw new RuntimeException(
                        'Existing administrator account does not match the configured username and email.'
                    );
                }
            }

            // Assign the administrator role.
            $user->assignRole($role);
        });
    }
}
