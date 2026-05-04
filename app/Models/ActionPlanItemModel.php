<?php

namespace App\Models;

use CodeIgniter\Model;

class ActionPlanItemModel extends Model
{
    protected $table = 'action_plan_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'audit_session_id', 'quarter', 'ref_criteria', 'description', 
        'findings', 'target_date', 'status', 'for_action'
    ];
    protected $useTimestamps = true;
}