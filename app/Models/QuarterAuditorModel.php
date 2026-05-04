<?php

namespace App\Models;

use CodeIgniter\Model;

class QuarterAuditorModel extends Model
{
    protected $table = 'quarter_auditors';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'audit_session_id', 'quarter', 'auditor_name', 'observer_name', 'audit_date'
    ];
    protected $useTimestamps = true;
}