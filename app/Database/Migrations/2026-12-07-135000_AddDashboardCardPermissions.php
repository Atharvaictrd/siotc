<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDashboardCardPermissions extends Migration
{
    private const DASHBOARD_MODULES = [
        [
            'module_name' => 'Student Attendance Daily',
            'module_key' => 'student_attendance_daily',
            'route' => 'stu_attendence_daily',
            'icon' => 'fa fa-pencil',
        ],
        [
            'module_name' => 'Database Backup',
            'module_key' => 'database_backup',
            'route' => 'download-backup',
            'icon' => 'fa fa-database',
        ],
    ];

    public function up()
    {
        if ($this->db->transBegin() !== true) {
            throw new \RuntimeException('Unable to start dashboard permission setup.');
        }

        try {
            foreach (self::DASHBOARD_MODULES as $module) {
                $moduleExists = $this->db->table('modules')
                    ->groupStart()
                        ->where('module_key', $module['module_key'])
                        ->orWhere('route', $module['route'])
                    ->groupEnd()
                    ->countAllResults();

                if ($moduleExists > 0) {
                    throw new \RuntimeException(
                        'A dashboard permission module key or route is already in use: '
                        . $module['module_key']
                    );
                }

                $inserted = $this->db->table('modules')->insert([
                    'parent_id' => null,
                    'module_name' => $module['module_name'],
                    'module_key' => $module['module_key'],
                    'route' => $module['route'],
                    'icon' => $module['icon'],
                    'sort_order' => 999,
                    'is_menu' => 0,
                    'status' => 1,
                ]);

                if ($inserted !== true) {
                    throw new \RuntimeException(
                        'Unable to add dashboard permission module: ' . $module['module_key']
                    );
                }

                $permissionInserted = $this->db->table('permissions')->insert([
                    'module_id' => (int) $this->db->insertID(),
                    'action_name' => 'view',
                ]);

                if ($permissionInserted !== true) {
                    throw new \RuntimeException(
                        'Unable to add dashboard view permission: ' . $module['module_key']
                    );
                }
            }

            if ($this->db->transStatus() === false || $this->db->transCommit() !== true) {
                throw new \RuntimeException('Dashboard permission setup failed.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function down()
    {
        if ($this->db->transBegin() !== true) {
            throw new \RuntimeException('Unable to start dashboard permission rollback.');
        }

        try {
            foreach (self::DASHBOARD_MODULES as $module) {
                $moduleRow = $this->db->table('modules')
                    ->select('module_id')
                    ->where('module_key', $module['module_key'])
                    ->get()
                    ->getRowArray();

                if ($moduleRow === null) {
                    continue;
                }

                $permissionRows = $this->db->table('permissions')
                    ->select('permission_id')
                    ->where('module_id', (int) $moduleRow['module_id'])
                    ->get()
                    ->getResultArray();
                $permissionIds = array_column($permissionRows, 'permission_id');

                if ($permissionIds !== []) {
                    foreach (['role_permissions', 'user_permissions'] as $table) {
                        $this->db->table($table)
                            ->whereIn('permission_id', $permissionIds)
                            ->delete();
                    }

                    $this->db->table('permissions')
                        ->whereIn('permission_id', $permissionIds)
                        ->delete();
                }

                $this->db->table('modules')
                    ->where('module_id', (int) $moduleRow['module_id'])
                    ->delete();
            }

            if ($this->db->transStatus() === false || $this->db->transCommit() !== true) {
                throw new \RuntimeException('Dashboard permission rollback failed.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
