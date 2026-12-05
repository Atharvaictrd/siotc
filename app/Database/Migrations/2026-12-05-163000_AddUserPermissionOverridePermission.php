<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserPermissionOverridePermission extends Migration
{
    public function up()
    {
        $module = $this->db->table('modules')
            ->select('module_id')
            ->where('module_key', 'create_user')
            ->get()
            ->getRowArray();

        if ($module === null) {
            throw new \RuntimeException('The Create User module was not found.');
        }

        $existingPermission = $this->db->table('permissions')
            ->where('module_id', $module['module_id'])
            ->where('action_name', 'user_permission_override')
            ->get()
            ->getRowArray();

        if ($existingPermission === null) {
            $inserted = $this->db->table('permissions')->insert([
                'module_id' => (int) $module['module_id'],
                'action_name' => 'user_permission_override',
            ]);

            if ($inserted !== true) {
                throw new \RuntimeException('Unable to add User Permission - Override.');
            }
        }
    }

    public function down()
    {
        $permission = $this->db->table('permissions p')
            ->select('p.permission_id')
            ->join('modules m', 'm.module_id = p.module_id')
            ->where('m.module_key', 'create_user')
            ->where('p.action_name', 'user_permission_override')
            ->get()
            ->getRowArray();

        if ($permission === null) {
            return;
        }

        $permissionId = (int) $permission['permission_id'];

        $this->db->transBegin();
        $this->db->table('role_permissions')
            ->where('permission_id', $permissionId)
            ->delete();
        $this->db->table('user_permissions')
            ->where('permission_id', $permissionId)
            ->delete();
        $this->db->table('permissions')
            ->where('permission_id', $permissionId)
            ->delete();

        if ($this->db->transStatus() === false || $this->db->transCommit() !== true) {
            $this->db->transRollback();
            throw new \RuntimeException('Unable to remove User Permission - Override.');
        }
    }
}
