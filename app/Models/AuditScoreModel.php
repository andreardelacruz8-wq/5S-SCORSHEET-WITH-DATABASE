<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditScoreModel extends Model
{
    protected $table = 'audit_scores';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'audit_session_id', 'quarter', 'question_id', 'score', 'findings', 'comment'
    ];
    protected $useTimestamps = true;
}