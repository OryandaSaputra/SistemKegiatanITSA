<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (auth()->check()) return redirect()->to(auth()->user()->dashboardRoute());
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $validated = $request->validate(['username'=>['required','string','max:50'],'password'=>['required','string'],'remember'=>['nullable','boolean']]);
        $key = Str::lower($validated['username']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['username'=>'Terlalu banyak percobaan login. Coba kembali dalam satu menit.'])->onlyInput('username');
        }
        $credentials = ['username'=>$validated['username'],'password'=>$validated['password'],'status'=>'active'];
        if (Auth::attempt($credentials, $request->boolean('remember')) && in_array(auth()->user()->role, ['admin','kaprodi'], true)) {
            RateLimiter::clear($key);
            $request->session()->regenerate();
            return redirect()->intended(auth()->user()->dashboardRoute());
        }
        Auth::logout();
        RateLimiter::hit($key, 60);
        return back()->withErrors(['username'=>'Username atau password tidak sesuai, atau akun belum aktif.'])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('success', 'Anda berhasil keluar dari sistem.');
    }
}
