<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('logged_in')) {
            return redirect()->to('/audit');
        }
        return view('login_view');  // Loads the simple login page
    }
    
    public function attemptLogin()
    {
        $session = session();
        $model = new UserModel();
        
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        
        $user = $model->where('username', $username)->first();
        
        if ($user && password_verify($password, $user['password'])) {
            $session->set([
                'user_id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'] ?? $user['username'],
                'email' => $user['email'] ?? '',
                'role' => $user['role'] ?? 'auditor',
                'logged_in' => true
            ]);
            return redirect()->to('/audit');
        }
        
        return redirect()->to('/login')->with('error', 'Invalid credentials');
    }
    
    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }

    // ========== API ENDPOINTS FOR PROFILE ==========

    // API: Check login status
    public function checkLogin()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        if (session()->get('logged_in')) {
            return $this->response->setJSON([
                'logged_in' => true,
                'username' => session()->get('username'),
                'full_name' => session()->get('full_name'),
                'user_id' => session()->get('user_id')
            ]);
        }
        
        return $this->response->setJSON(['logged_in' => false]);
    }

    // API: Get user profile
    public function getProfile()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        if (!session()->get('logged_in')) {
            return $this->response->setJSON(['success' => false, 'error' => 'Not logged in']);
        }
        
        $userId = session()->get('user_id');
        $userModel = new UserModel();
        $user = $userModel->find($userId);
        
        if ($user) {
            return $this->response->setJSON([
                'success' => true,
                'username' => $user['username'],
                'full_name' => $user['full_name'] ?? '',
                'email' => $user['email'] ?? '',
                'role' => $user['role'] ?? 'auditor',
                'created_at' => $user['created_at'] ?? null
            ]);
        }
        
        return $this->response->setJSON(['success' => false, 'error' => 'User not found']);
    }

    // API: Change password
    public function changePassword()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        $data = $this->request->getJSON(true);
        $userId = session()->get('user_id');
        
        if (!$userId) {
            return $this->response->setJSON(['success' => false, 'error' => 'Not logged in']);
        }
        
        $userModel = new UserModel();
        $user = $userModel->find($userId);
        
        if (!$user) {
            return $this->response->setJSON(['success' => false, 'error' => 'User not found']);
        }
        
        // Verify current password
        if (!isset($data['current_password']) || !password_verify($data['current_password'], $user['password'])) {
            return $this->response->setJSON(['success' => false, 'error' => 'Current password is incorrect']);
        }
        
        // Validate new password
        $newPassword = $data['new_password'] ?? '';
        if (strlen($newPassword) < 6) {
            return $this->response->setJSON(['success' => false, 'error' => 'Password must be at least 6 characters']);
        }
        
        // Update password
        $userModel->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
        
        return $this->response->setJSON(['success' => true]);
    }

    // API: Update profile (full name, email)
    public function updateProfile()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }
        
        if (!session()->get('logged_in')) {
            return $this->response->setJSON(['success' => false, 'error' => 'Not logged in']);
        }
        
        $data = $this->request->getJSON(true);
        $userId = session()->get('user_id');
        $userModel = new UserModel();
        
        $updateData = [];
        if (isset($data['full_name'])) {
            $updateData['full_name'] = $data['full_name'];
        }
        if (isset($data['email'])) {
            $updateData['email'] = $data['email'];
        }
        
        if (!empty($updateData)) {
            $userModel->update($userId, $updateData);
            
            // Update session data
            if (isset($updateData['full_name'])) {
                session()->set('full_name', $updateData['full_name']);
            }
            if (isset($updateData['email'])) {
                session()->set('email', $updateData['email']);
            }
        }
        
        return $this->response->setJSON(['success' => true]);
    }
}