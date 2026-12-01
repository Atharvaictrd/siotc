<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table = 'activity_logs';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'user_id',
        'user_name',
        'user_role',
        'module',
        'action',
        'record_id',
        'description',
        'old_data',
        'new_data',
        'ip_address',
        'created_at'
    ];

    protected $useTimestamps = false;
}
