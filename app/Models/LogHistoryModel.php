<?php

namespace App\Models;

use CodeIgniter\Model;

class LogHistoryModel extends Model
{
    protected $table = 'log_histories';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'user_id',
        'action',
        'table',
        'created_at',
        'updated_at'
    ];

    protected $useTimestamps = false;
}
