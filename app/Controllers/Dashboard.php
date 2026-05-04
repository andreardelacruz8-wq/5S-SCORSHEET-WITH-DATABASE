<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index()
    {
        if (!session()->get('logged_in')) {
            return redirect()->to('/login');
        }
        
        $data = [
            'username' => session()->get('username'),
            'full_name' => session()->get('full_name')
        ];
        
        return view('dashboard', $data);
    }
}