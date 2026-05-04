<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditPhotoModel extends Model
{
    protected $table = 'audit_photos';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'audit_session_id', 'quarter', 'question_id', 'file_name', 'file_path', 'file_size'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'uploaded_at';
}