<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Show admin login form.
     */
    public function showLogin()
    {
        if (session()->has('admin_logged_in')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    /**
     * Handle admin login.
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Simple hardcoded admin credentials for demo
        // In production, you should use proper user authentication
        $adminCredentials = [
            'admin' => 'admin123',
            'gym_admin' => 'gympass2024',
            'super_admin' => 'superadmin123'
        ];

        $username = $request->input('username');
        $password = $request->input('password');

        if (isset($adminCredentials[$username]) && $adminCredentials[$username] === $password) {
            session([
                'admin_logged_in' => true,
                'admin_username' => $username,
                'admin_login_time' => now()
            ]);

            return redirect()->route('admin.dashboard')->with('success', 'Welcome to the admin panel!');
        }

        return back()->withErrors(['credentials' => 'Invalid username or password'])->withInput();
    }

    /**
     * Handle admin logout.
     */
    public function logout(Request $request)
    {
        session()->forget(['admin_logged_in', 'admin_username', 'admin_login_time']);
        session()->flush();

        return redirect('/admin/login')->with('success', 'You have been logged out successfully.');
    }
}
