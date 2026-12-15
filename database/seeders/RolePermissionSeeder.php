<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Organization
            'organization.view',
            'organization.create',
            'organization.update',
            'organization.delete',

            // Employee
            'employee.view',
            'employee.create',
            'employee.update',
            'employee.delete',

            // User & Access
            'user.view',
            'user.create',
            'user.update',
            'user.deactivate',
            'role.view',
            'role.manage',

            // Project
            'project.view',
            'project.create',
            'project.update',
            'project.delete',
            'project.manage_members',
            'project.close',

            // Task
            'task.view',
            'task.create',
            'task.assign',
            'task.update',
            'task.delete',
            'task.cancel',

            // Progress
            'progress.view',
            'progress.submit',
            'progress.update',

            // Review & Approval
            'review.view',
            'review.submit',
            'review.approve',
            'approval.view',
            'approval.head',
            'approval.project_manager',

            // Operational & SLA
            'operation.view',
            'operation.manage',
            'sla.view',
            'sla.manage',

            // Issue & Risk
            'issue.view',
            'issue.create',
            'issue.update',
            'issue.resolve',

            // Performance & Reporting
            'kpi.view',
            'kpi.evaluate',
            'kpi.finalize',
            'report.view',
            'report.export',

            // System
            'system.settings',
            'activity_log.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $roles = [
            'Head of IT Department',
            'Head Software Development',
            'Head System Analysis',
            'Head Infrastructure',
            'Project Manager',
            'Team Member',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        $allPermissions = Permission::where(
            'guard_name',
            'web'
        )->get();

        // Head of IT Department
        Role::findByName(
            'Head of IT Department',
            'web'
        )->syncPermissions($allPermissions);

        // Head of each IT function
        $headPermissions = [
            'organization.view',
            'employee.view',
            'employee.create',
            'employee.update',
            'project.view',
            'project.update',
            'task.view',
            'task.create',
            'task.assign',
            'task.update',
            'task.cancel',
            'progress.view',
            'review.view',
            'review.approve',
            'approval.view',
            'approval.head',
            'operation.view',
            'operation.manage',
            'sla.view',
            'issue.view',
            'issue.create',
            'issue.update',
            'issue.resolve',
            'kpi.view',
            'kpi.evaluate',
            'report.view',
            'report.export',
        ];

        foreach ([
            'Head Software Development',
            'Head System Analysis',
            'Head Infrastructure',
        ] as $roleName) {
            Role::findByName($roleName, 'web')
                ->syncPermissions($headPermissions);
        }

        // Project Manager
        $projectManagerPermissions = [
            'organization.view',
            'employee.view',
            'project.view',
            'project.create',
            'project.update',
            'project.manage_members',
            'project.close',
            'task.view',
            'task.create',
            'task.assign',
            'task.update',
            'task.cancel',
            'progress.view',
            'review.view',
            'review.approve',
            'approval.view',
            'approval.project_manager',
            'issue.view',
            'issue.create',
            'issue.update',
            'issue.resolve',
            'kpi.view',
            'report.view',
            'report.export',
        ];

        Role::findByName(
            'Project Manager',
            'web'
        )->syncPermissions($projectManagerPermissions);

        // Team Member
        $memberPermissions = [
            'organization.view',
            'employee.view',
            'project.view',
            'task.view',
            'task.update',
            'progress.view',
            'progress.submit',
            'review.view',
            'review.submit',
            'issue.view',
            'issue.create',
        ];

        Role::findByName(
            'Team Member',
            'web'
        )->syncPermissions($memberPermissions);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
