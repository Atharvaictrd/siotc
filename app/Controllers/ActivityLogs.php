<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;

class ActivityLogs extends BaseController
{
    public function index()
    {
        $logs = (new ActivityLogModel())
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('administrator/activity_logs', ['logs' => $logs]);
    }
}
