<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditRemarksModel extends Model
{
    protected $table = 'audit_remarks';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'audit_session_id', 'remarks', 'signature', 'signature_date'
    ];
    protected $useTimestamps = true;
}