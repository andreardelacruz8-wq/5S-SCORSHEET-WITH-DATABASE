<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function login()
    {
        if (session()->get('logged_in')) {
            return redirect()->to('/audit');
        }
        return view('login_view');
    }
    
    public function doLogin()
    {
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        
        // Hardcoded for testing (you can add database later)
        if ($username === 'admin' && $password === 'password') {
            session()->set([
                'user_id' => 1,
                'username' => 'admin',
                'logged_in' => true
            ]);
            return redirect()->to('/audit');
        }
        
        return redirect()->to('/login')->with('error', 'Invalid credentials');
    }
    
    public function audit()
    {
        if (!session()->get('logged_in')) {
            return redirect()->to('/login');
        }
        return view('audit_view');
    }
    
    public function actionPlan()
    {
        if (!session()->get('logged_in')) {
            return redirect()->to('/login');
        }
        return view('action_plan_view');
    }
    
    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}