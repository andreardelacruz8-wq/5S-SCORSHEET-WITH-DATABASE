<?php

namespace App\Controllers;

use App\Models\AuditSessionModel;
use App\Models\AuditScoreModel;
use App\Models\ActionPlanItemModel;
use App\Models\QuarterAuditorModel;
use App\Models\AuditRemarksModel;
use App\Models\AuditPhotoModel;

class Audit extends BaseController
{
    private $auditSessionModel;
    private $auditScoreModel;
    private $actionPlanModel;
    private $quarterAuditorModel;
    private $auditRemarksModel;
    private $auditPhotoModel;

    public function __construct()
    {
        $this->auditSessionModel = new AuditSessionModel();
        $this->auditScoreModel = new AuditScoreModel();
        $this->actionPlanModel = new ActionPlanItemModel();
        $this->quarterAuditorModel = new QuarterAuditorModel();
        $this->auditRemarksModel = new AuditRemarksModel();
        $this->auditPhotoModel = new AuditPhotoModel();
    }

    public function index()
    {
        if (!session()->get('logged_in')) {
            return redirect()->to('/login');
        }
        
        // Get or create active audit session
        $sessionId = $this->getOrCreateActiveSession();
        session()->set('active_session_id', $sessionId);
        
        // Load audit data from database
        $data = [
            'sessionId' => $sessionId,
            'auditData' => $this->loadAuditData($sessionId)
        ];
        
        return view('audit_view', $data);
    }

    private function getOrCreateActiveSession()
    {
        $userId = session()->get('user_id');
        $currentYear = date('Y');
        
        // Check for existing draft or in_progress session
        $session = $this->auditSessionModel
            ->where('user_id', $userId)
            ->where('year', $currentYear)
            ->whereIn('status', ['draft', 'in_progress'])
            ->first();
        
        if ($session) {
            return $session['id'];
        }
        
        // Create new session
        $newSessionId = $this->auditSessionModel->insert([
            'user_id' => $userId,
            'site_name' => '',
            'auditor_name' => '',
            'observer_name' => '',
            'audit_date' => date('Y-m-d'),
            'year' => $currentYear,
            'status' => 'draft'
        ]);
        
        return $newSessionId;
    }

    private function loadAuditData($sessionId)
    {
        $scores = $this->auditScoreModel
            ->where('audit_session_id', $sessionId)
            ->findAll();
        
        $quarters = [];
        foreach ($scores as $score) {
            $q = $score['quarter'];
            if (!isset($quarters[$q])) {
                $quarters[$q] = ['findings' => [], 'comments' => [], 'scores' => []];
            }
            $quarters[$q]['findings'][$score['question_id']] = $score['findings'];
            $quarters[$q]['comments'][$score['question_id']] = $score['comment'];
            $quarters[$q]['scores'][$score['question_id']] = $score['score'];
        }
        
        // Get quarter auditors
        $quarterAuditors = $this->quarterAuditorModel
            ->where('audit_session_id', $sessionId)
            ->findAll();
        
        $auditors = [];
        foreach ($quarterAuditors as $qa) {
            $auditors["Q{$qa['quarter']}"] = $qa['auditor_name'];
            $auditors["Q{$qa['quarter']}Date"] = $qa['audit_date'];
            $auditors["Q{$qa['quarter']}Observer"] = $qa['observer_name'];
        }
        
        // Get remarks
        $remarks = $this->auditRemarksModel
            ->where('audit_session_id', $sessionId)
            ->first();
        
        if ($remarks) {
            $auditors['remarks'] = $remarks['remarks'];
            $auditors['signature'] = $remarks['signature'];
            $auditors['signature_date'] = $remarks['signature_date'];
        }
        
        // Get photos
        $photos = $this->auditPhotoModel
            ->where('audit_session_id', $sessionId)
            ->findAll();
        
        $auditors['photos'] = $photos;
        
        return [
            'quarters' => $quarters,
            'auditors' => $auditors
        ];
    }

    // ========== API ENDPOINTS ==========

    // API: Save audit scores
    public function saveScores()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $data = $this->request->getJSON(true);
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            $sessionId = $this->getOrCreateActiveSession();
            session()->set('active_session_id', $sessionId);
        }
        
        foreach ($data['quarters'] as $quarter => $quartersData) {
            $findings = $quartersData['findings'] ?? [];
            $comments = $quartersData['comments'] ?? [];
            
            foreach ($findings as $questionId => $findingsValue) {
                $score = $this->calculateScore($findingsValue);
                
                // Check if record exists
                $existing = $this->auditScoreModel
                    ->where('audit_session_id', $sessionId)
                    ->where('quarter', $quarter)
                    ->where('question_id', $questionId)
                    ->first();
                
                if ($existing) {
                    $this->auditScoreModel->update($existing['id'], [
                        'findings' => $findingsValue,
                        'comment' => $comments[$questionId] ?? null,
                        'score' => $score
                    ]);
                } else {
                    $this->auditScoreModel->insert([
                        'audit_session_id' => $sessionId,
                        'quarter' => $quarter,
                        'question_id' => $questionId,
                        'findings' => $findingsValue,
                        'comment' => $comments[$questionId] ?? null,
                        'score' => $score
                    ]);
                }
            }
        }
        
        // Update session info
        $this->auditSessionModel->update($sessionId, [
            'status' => 'in_progress',
            'site_name' => $data['site'] ?? '',
            'auditor_name' => $data['auditor'] ?? '',
            'audit_date' => $data['auditDate'] ?? date('Y-m-d')
        ]);
        
        return $this->response->setJSON(['success' => true, 'session_id' => $sessionId]);
    }

    // API: Load audit scores
    public function loadScores()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            return $this->response->setJSON(['quarters' => []]);
        }
        
        $scores = $this->auditScoreModel
            ->where('audit_session_id', $sessionId)
            ->findAll();
        
        $quarters = [];
        foreach ($scores as $score) {
            $q = $score['quarter'];
            if (!isset($quarters[$q])) {
                $quarters[$q] = ['findings' => [], 'comments' => [], 'scores' => []];
            }
            $quarters[$q]['findings'][$score['question_id']] = $score['findings'];
            $quarters[$q]['comments'][$score['question_id']] = $score['comment'];
            $quarters[$q]['scores'][$score['question_id']] = $score['score'];
        }
        
        return $this->response->setJSON(['quarters' => $quarters]);
    }

    // API: Save quarter auditors
    public function saveQuarterAuditors()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $data = $this->request->getJSON(true);
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            $sessionId = $this->getOrCreateActiveSession();
            session()->set('active_session_id', $sessionId);
        }
        
        foreach ($data['quarterAuditors'] as $quarterKey => $auditorData) {
            $quarterNum = (int)str_replace('Q', '', $quarterKey);
            
            // Check if record exists
            $existing = $this->quarterAuditorModel
                ->where('audit_session_id', $sessionId)
                ->where('quarter', $quarterNum)
                ->first();
            
            if ($existing) {
                $this->quarterAuditorModel->update($existing['id'], [
                    'auditor_name' => $auditorData['auditor'] ?? '',
                    'observer_name' => $auditorData['observer'] ?? '',
                    'audit_date' => $auditorData['date'] ?? null
                ]);
            } else {
                $this->quarterAuditorModel->insert([
                    'audit_session_id' => $sessionId,
                    'quarter' => $quarterNum,
                    'auditor_name' => $auditorData['auditor'] ?? '',
                    'observer_name' => $auditorData['observer'] ?? '',
                    'audit_date' => $auditorData['date'] ?? null
                ]);
            }
        }
        
        return $this->response->setJSON(['success' => true]);
    }

    // API: Load quarter auditors
    public function loadQuarterAuditors()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            return $this->response->setJSON(['quarterAuditors' => []]);
        }
        
        $quarterAuditors = $this->quarterAuditorModel
            ->where('audit_session_id', $sessionId)
            ->findAll();
        
        $auditors = [];
        foreach ($quarterAuditors as $qa) {
            $auditors["Q{$qa['quarter']}"] = [
                'auditor' => $qa['auditor_name'],
                'observer' => $qa['observer_name'],
                'date' => $qa['audit_date']
            ];
        }
        
        return $this->response->setJSON(['quarterAuditors' => $auditors]);
    }

    // API: Save remarks
    public function saveRemarks()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $data = $this->request->getJSON(true);
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            $sessionId = $this->getOrCreateActiveSession();
            session()->set('active_session_id', $sessionId);
        }
        
        $existing = $this->auditRemarksModel
            ->where('audit_session_id', $sessionId)
            ->first();
        
        if ($existing) {
            $this->auditRemarksModel->update($existing['id'], [
                'remarks' => $data['remarks'] ?? '',
                'signature' => $data['signature'] ?? '',
                'signature_date' => $data['signatureDate'] ?? null
            ]);
        } else {
            $this->auditRemarksModel->insert([
                'audit_session_id' => $sessionId,
                'remarks' => $data['remarks'] ?? '',
                'signature' => $data['signature'] ?? '',
                'signature_date' => $data['signatureDate'] ?? null
            ]);
        }
        
        return $this->response->setJSON(['success' => true]);
    }

    // API: Load remarks
    public function loadRemarks()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            return $this->response->setJSON(['remarks' => '', 'signature' => '', 'signatureDate' => '']);
        }
        
        $remarks = $this->auditRemarksModel
            ->where('audit_session_id', $sessionId)
            ->first();
        
        if ($remarks) {
            return $this->response->setJSON([
                'remarks' => $remarks['remarks'] ?? '',
                'signature' => $remarks['signature'] ?? '',
                'signatureDate' => $remarks['signature_date'] ?? ''
            ]);
        }
        
        return $this->response->setJSON(['remarks' => '', 'signature' => '', 'signatureDate' => '']);
    }

    // API: Save action plan items
    public function saveActionPlan()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $data = $this->request->getJSON(true);
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            $sessionId = $this->getOrCreateActiveSession();
            session()->set('active_session_id', $sessionId);
        }
        
        // Delete existing items for this session and quarter(s) to avoid duplicates
        if (isset($data['quarter'])) {
            $this->actionPlanModel
                ->where('audit_session_id', $sessionId)
                ->where('quarter', $data['quarter'])
                ->delete();
        }
        
        foreach ($data['items'] as $item) {
            $this->actionPlanModel->insert([
                'audit_session_id' => $sessionId,
                'quarter' => $item['quarter'],
                'ref_criteria' => $item['ref_criteria'],
                'description' => $item['description'],
                'findings' => $item['findings'],
                'target_date' => $item['target_date'] ?? null,
                'status' => $item['status'] ?? 'open',
                'for_action' => $item['for_action'] ?? null
            ]);
        }
        
        return $this->response->setJSON(['success' => true]);
    }

    // API: Load action plan items
    public function loadActionPlan()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            return $this->response->setJSON(['items' => []]);
        }
        
        $items = $this->actionPlanModel
            ->where('audit_session_id', $sessionId)
            ->findAll();
        
        return $this->response->setJSON(['items' => $items]);
    }

    // API: Save additional auditor
    public function saveAdditionalAuditor()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $data = $this->request->getJSON(true);
        $sessionId = session()->get('active_session_id');
        
        // Store additional auditors in a JSON field or separate table
        // For now, we'll store in session or you can create an additional_auditors table
        
        $additionalAuditors = session()->get('additional_auditors') ?? [];
        $quarter = $data['quarter'];
        
        if (!isset($additionalAuditors[$quarter])) {
            $additionalAuditors[$quarter] = [];
        }
        
        $additionalAuditors[$quarter][] = [
            'name' => $data['name'],
            'date' => $data['date'],
            'added_at' => date('Y-m-d H:i:s')
        ];
        
        session()->set('additional_auditors', $additionalAuditors);
        
        return $this->response->setJSON(['success' => true]);
    }

    // API: Load additional auditors
    public function loadAdditionalAuditors()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $additionalAuditors = session()->get('additional_auditors') ?? [];
        
        return $this->response->setJSON(['additionalAuditors' => $additionalAuditors]);
    }

    // API: Upload photo
    public function uploadPhoto()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $sessionId = session()->get('active_session_id');
        $questionId = $this->request->getPost('questionId');
        $quarter = $this->request->getPost('quarter');
        $file = $this->request->getFile('photo');
        
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON(['success' => false, 'error' => 'No file uploaded']);
        }
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedTypes)) {
            return $this->response->setJSON(['success' => false, 'error' => 'Invalid file type']);
        }
        
        // Validate file size (max 5MB)
        if ($file->getSize() > 5 * 1024 * 1024) {
            return $this->response->setJSON(['success' => false, 'error' => 'File too large. Max 5MB']);
        }
        
        // Create upload directory if not exists
        $uploadPath = WRITEPATH . 'uploads/photos/' . $sessionId . '/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }
        
        // Generate unique filename
        $newFileName = $quarter . '_' . $questionId . '_' . time() . '.' . $file->getExtension();
        
        // Move file
        if ($file->move($uploadPath, $newFileName)) {
            // Save to database
            $photoId = $this->auditPhotoModel->insert([
                'audit_session_id' => $sessionId,
                'quarter' => $quarter,
                'question_id' => $questionId,
                'file_name' => $newFileName,
                'file_path' => 'uploads/photos/' . $sessionId . '/' . $newFileName,
                'file_size' => $file->getSize()
            ]);
            
            return $this->response->setJSON([
                'success' => true,
                'fileName' => $newFileName,
                'filePath' => base_url('writable/uploads/photos/' . $sessionId . '/' . $newFileName),
                'photo_id' => $photoId
            ]);
        }
        
        return $this->response->setJSON(['success' => false, 'error' => 'Failed to save file']);
    }

    // API: Get photos for session
    public function getPhotos()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            return $this->response->setJSON(['photos' => []]);
        }
        
        $photos = $this->auditPhotoModel
            ->where('audit_session_id', $sessionId)
            ->findAll();
        
        // Add full URL to each photo
        foreach ($photos as &$photo) {
            $photo['file_url'] = base_url('writable/' . $photo['file_path']);
        }
        
        return $this->response->setJSON(['photos' => $photos]);
    }

    // API: Delete photo
    public function deletePhoto()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $data = $this->request->getJSON(true);
        $photoId = $data['photo_id'];
        
        $photo = $this->auditPhotoModel->find($photoId);
        if ($photo) {
            // Delete file from disk
            $filePath = WRITEPATH . $photo['file_path'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            // Delete from database
            $this->auditPhotoModel->delete($photoId);
            
            return $this->response->setJSON(['success' => true]);
        }
        
        return $this->response->setJSON(['success' => false]);
    }

    // API: Save all photos (batch sync from frontend)
    public function savePhotos()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $data = $this->request->getJSON(true);
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            $sessionId = $this->getOrCreateActiveSession();
            session()->set('active_session_id', $sessionId);
        }
        
        // Delete existing photos for this session (optional - depends on your needs)
        // $this->auditPhotoModel->where('audit_session_id', $sessionId)->delete();
        
        foreach ($data['photos'] as $photo) {
            // Check if photo already exists
            $existing = $this->auditPhotoModel
                ->where('audit_session_id', $sessionId)
                ->where('quarter', $photo['quarter'])
                ->where('question_id', $photo['questionId'])
                ->where('file_name', $photo['fileName'])
                ->first();
            
            if (!$existing) {
                $this->auditPhotoModel->insert([
                    'audit_session_id' => $sessionId,
                    'quarter' => $photo['quarter'],
                    'question_id' => $photo['questionId'],
                    'file_name' => $photo['fileName'],
                    'file_path' => $photo['filePath'] ?? '',
                    'file_size' => $photo['fileSize'] ?? 0
                ]);
            }
        }
        
        return $this->response->setJSON(['success' => true]);
    }

    // API: Clear all session data from database (for restart)
    public function clearSessionData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $sessionId = session()->get('active_session_id');
        
        if (!$sessionId) {
            return $this->response->setJSON(['success' => false, 'error' => 'No active session']);
        }
        
        // Delete all data for this session
        $this->auditScoreModel->where('audit_session_id', $sessionId)->delete();
        $this->actionPlanModel->where('audit_session_id', $sessionId)->delete();
        $this->quarterAuditorModel->where('audit_session_id', $sessionId)->delete();
        $this->auditRemarksModel->where('audit_session_id', $sessionId)->delete();
        $this->auditPhotoModel->where('audit_session_id', $sessionId)->delete();
        
        // Reset session status to draft
        $this->auditSessionModel->update($sessionId, [
            'status' => 'draft',
            'site_name' => '',
            'auditor_name' => '',
            'observer_name' => ''
        ]);
        
        return $this->response->setJSON(['success' => true]);
    }

    private function calculateScore($findings)
    {
        $f = (int)$findings;
        if ($f >= 10) return 0;
        if ($f >= 7) return 1;
        if ($f >= 4) return 2;
        if ($f >= 1) return 3;
        return 4;
    }

    public function actionPlan()
    {
        if (!session()->get('logged_in')) {
            return redirect()->to('/login');
        }
        
        $sessionId = session()->get('active_session_id');
        $site = $this->request->getGet('site') ?? '';
        $date = $this->request->getGet('date') ?? date('Y-m-d');
        
        $data = [
            'site' => $site,
            'auditDate' => $date,
            'sessionId' => $sessionId
        ];
        
        return view('action_plan_view', $data);
    }
}