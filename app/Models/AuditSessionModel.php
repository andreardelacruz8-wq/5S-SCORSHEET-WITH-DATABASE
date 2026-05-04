<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditSessionModel extends Model
{
    protected $table = 'audit_sessions';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id', 'site_name', 'auditor_name', 'observer_name', 
        'audit_date', 'year', 'status', 'completed_at'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}