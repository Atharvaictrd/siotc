<?php

use App\Models\ActivityLogModel;

if (!function_exists('activity_log')) {

    function activity_log(
        string $module,
        string $action,
        string $description,
        ?int $recordId = null,
        ?array $oldData = null,
        ?array $newData = null
    ) {
        $session = session();
        $request = service('request');

$userId = $session->get('adminloggedid');

$userName = $session->get('adminloggedname')
    ?? 'Unknown User';

$userRole = $session->get('role_name') ?? 'Unknown';

        $logModel = new ActivityLogModel();

        $logModel->insert([
            'user_id'    => $userId ?: null,
            'user_name'  => $userName,
            'user_role'  => $userRole,
            'module'     => $module,
            'action'     => $action,
            'record_id'  => $recordId,
            'description'=> $description,
            'old_data'   => $oldData ? json_encode($oldData) : null,
            'new_data'   => $newData ? json_encode($newData) : null,
            'ip_address' => $request->getIPAddress()
        ]);
    }
}
