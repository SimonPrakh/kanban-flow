<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Board permissions
            'board.view',
            'board.create',
            'board.update',
            'board.delete',
            'board.manage-members',

            // Task permissions
            'task.view',
            'task.create',
            'task.update',
            'task.delete',
            'task.assign',

            // Subtask permissions
            'subtask.view',
            'subtask.create',
            'subtask.update',
            'subtask.delete',

            // Comment permissions
            'comment.view',
            'comment.create',
            'comment.update',
            'comment.delete',

            // Label permissions
            'label.view',
            'label.create',
            'label.update',
            'label.delete',

            // Admin permissions
            'user.view',
            'user.create',
            'user.update',
            'user.delete',
            'role.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles and assign permissions
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->givePermissionTo(Permission::all());

        $manager = Role::firstOrCreate(['name' => 'manager']);
        $manager->givePermissionTo([
            'board.view', 'board.create', 'board.update', 'board.manage-members',
            'task.view', 'task.create', 'task.update', 'task.delete', 'task.assign',
            'subtask.view', 'subtask.create', 'subtask.update', 'subtask.delete',
            'comment.view', 'comment.create', 'comment.update', 'comment.delete',
            'label.view', 'label.create', 'label.update', 'label.delete',
        ]);

        $member = Role::firstOrCreate(['name' => 'member']);
        $member->givePermissionTo([
            'board.view',
            'task.view', 'task.create', 'task.update',
            'subtask.view', 'subtask.create', 'subtask.update',
            'comment.view', 'comment.create', 'comment.update',
            'label.view',
        ]);

        $viewer = Role::firstOrCreate(['name' => 'viewer']);
        $viewer->givePermissionTo([
            'board.view',
            'task.view',
            'subtask.view',
            'comment.view',
            'label.view',
        ]);
    }
}
