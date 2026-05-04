<?php

namespace App\Controllers;

class AuthSimple extends BaseController
{
    public function login()
    {
        // If already logged in, go to audit page
        if (session()->get('logged_in')) {
            return redirect()->to('/audit');
        }
        
        return view('auth/login');
    }
    
    public function attemptLogin()
    {
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        
        // Hardcoded for testing
        if ($username === 'admin' && $password === 'password') {
            session()->set([
                'user_id' => 1,
                'username' => 'admin',
                'logged_in' => true
            ]);
            // Redirect to audit page after login
            return redirect()->to('/audit');
        }
        
        return redirect()->to('/login')->with('error', 'Invalid credentials');
    }
    
    public function audit()
    {
        // Check if logged in
        if (!session()->get('logged_in')) {
            return redirect()->to('/login');
        }
        
        // Load your audit view
        return view('audit_view');
    }
    
    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}