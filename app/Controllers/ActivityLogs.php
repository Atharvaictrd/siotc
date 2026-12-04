<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;

class ActivityLogs extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $logs = (new ActivityLogModel())
            ->orderBy('id', 'DESC')
            ->findAll();

        $roleNames = [];
        foreach ($db->table('roles')->select('role_id, role_name')->get()->getResultArray() as $role) {
            $roleNames[(int) $role['role_id']] = $role['role_name'];
        }

        $moduleMap = [];
        foreach ($db->table('modules')->select('module_id, module_name, parent_id')->get()->getResultArray() as $module) {
            $moduleMap[(int) $module['module_id']] = $module;
        }

        $permissionLabels = [];
        $permissionRows = $db->table('permissions p')
            ->select('p.permission_id, p.action_name, p.module_id')
            ->get()
            ->getResultArray();
        foreach ($permissionRows as $permission) {
            $moduleId = (int) $permission['module_id'];
            $modulePath = [];
            $visitedModuleIds = [];
            while ($moduleId > 0 && isset($moduleMap[$moduleId]) && !isset($visitedModuleIds[$moduleId])) {
                $visitedModuleIds[$moduleId] = true;
                array_unshift($modulePath, $moduleMap[$moduleId]['module_name']);
                $moduleId = (int) ($moduleMap[$moduleId]['parent_id'] ?? 0);
            }

            $moduleLabel = $modulePath !== [] ? implode(' > ', $modulePath) : 'Page';
            $permissionLabels[(int) $permission['permission_id']] =
                $moduleLabel . ' - ' . ucfirst($permission['action_name']);
        }

        foreach ($logs as &$log) {
            $oldData = $this->decodeLogData($log['old_data'] ?? null);
            $newData = $this->decodeLogData($log['new_data'] ?? null);
            $presentation = $this->presentLog($log, $oldData, $newData, $roleNames, $permissionLabels);

            $log['summary'] = $presentation['summary'];
            $log['change_details'] = $presentation['details'];
        }
        unset($log);

        return view('administrator/activity_logs', ['logs' => $logs]);
    }

    private function decodeLogData($json): array
    {
        if (!is_string($json) || trim($json) === '') {
            return [];
        }

        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }

    private function presentLog(
        array $log,
        array $oldData,
        array $newData,
        array $roleNames,
        array $permissionLabels
    ): array {
        $description = trim((string) ($log['description'] ?? ''));
        $module = strtolower(trim((string) ($log['module'] ?? '')));

        if ($module === 'role permissions') {
            $oldIds = array_values(array_unique(array_map(
                'intval',
                is_array($oldData['permission_ids'] ?? null) ? $oldData['permission_ids'] : []
            )));
            $newIds = array_values(array_unique(array_map(
                'intval',
                is_array($newData['permission_ids'] ?? null) ? $newData['permission_ids'] : []
            )));
            $addedIds = array_values(array_diff($newIds, $oldIds));
            $removedIds = array_values(array_diff($oldIds, $newIds));
            $roleId = (int) ($log['record_id'] ?? 0);
            $roleName = $roleNames[$roleId] ?? ('ID ' . $roleId);

            $details = [];
            $this->appendPermissionDetails($details, 'Added', $addedIds, $permissionLabels);
            $this->appendPermissionDetails($details, 'Removed', $removedIds, $permissionLabels);

            if ($details === []) {
                $details[] = 'No permission changes were detected.';
            }

            return [
                'summary' => sprintf(
                    'Updated permissions of role "%s" (+%d added, -%d removed)',
                    $roleName,
                    count($addedIds),
                    count($removedIds)
                ),
                'details' => $details,
            ];
        }

        $details = $this->describeChangedFields($oldData, $newData);
        return [
            'summary' => $description !== '' ? $description : 'Activity recorded.',
            'details' => $details !== [] ? $details : ['No additional field changes were recorded.'],
        ];
    }

    private function appendPermissionDetails(
        array &$details,
        string $changeType,
        array $permissionIds,
        array $permissionLabels
    ): void {
        if ($permissionIds === []) {
            return;
        }

        $labels = [];
        foreach ($permissionIds as $permissionId) {
            $labels[] = $permissionLabels[$permissionId] ?? ('Permission ID ' . $permissionId);
        }

        $visibleLabels = array_slice($labels, 0, 10);
        $remainingCount = count($labels) - count($visibleLabels);
        $detail = $changeType . ' permissions: ' . implode(', ', $visibleLabels);
        if ($remainingCount > 0) {
            $detail .= ', and ' . $remainingCount . ' more';
        }

        $details[] = $detail;
    }

    private function describeChangedFields(array $oldData, array $newData): array
    {
        $fieldLabels = [
            'full_name' => 'Name',
            'user_name' => 'Username',
            'email' => 'Email',
            'mobile' => 'Mobile',
            'address' => 'Address',
            'role_name' => 'Role',
            'status' => 'Status',
        ];
        $details = [];
        $changedName = isset($oldData['full_name']) || isset($newData['full_name']);
        $fields = array_unique(array_merge(array_keys($oldData), array_keys($newData)));

        foreach ($fields as $field) {
            if (
                in_array($field, ['user_id', 'role_id', 'permission_ids', 'permission_overrides'], true)
                || preg_match('/password|secret|token|credential/i', (string) $field)
                || ($field === 'user_name' && $changedName)
            ) {
                continue;
            }

            $oldValue = $oldData[$field] ?? null;
            $newValue = $newData[$field] ?? null;
            $valuesMatch = is_array($oldValue) || is_array($newValue)
                ? $oldValue === $newValue
                : (string) $oldValue === (string) $newValue;
            if ($valuesMatch) {
                continue;
            }

            $label = $fieldLabels[$field] ?? ucwords(str_replace(['_', '-'], ' ', (string) $field));
            $details[] = $label . ': ' . $this->displayValue($oldValue)
                . ' -> ' . $this->displayValue($newValue);
        }

        $oldHasPermissions = isset($oldData['permission_ids']) || isset($oldData['permission_overrides']);
        $newHasPermissions = isset($newData['permission_ids']) || isset($newData['permission_overrides']);
        if ($oldHasPermissions || $newHasPermissions) {
            $details[] = 'Permission settings were updated.';
        }

        return $details;
    }

    private function displayValue($value): string
    {
        if ($value === null || $value === '') {
            return 'Not set';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return 'Updated';
    }
}
