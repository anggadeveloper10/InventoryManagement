<?php

namespace App\Http\Controllers;

use App\Support\Api;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function form()
    {
        return session()->has('token') ? redirect()->route('dashboard') : view('auth.login');
    }

    public function login(Request $request)
    {
        $res = Api::post('login', $request->only('email', 'password'));
        $request->session()->regenerate();
        session(['token' => $res['token'], 'user' => $res['user']]);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function account()
    {
        return view('auth.account');
    }

    public function password(Request $request)
    {
        $request->validate(['new' => 'required|min:8|confirmed'], [
            'new.min' => 'Kata sandi baru minimal 8 karakter.',
            'new.confirmed' => 'Ulangan kata sandi baru tidak sama.',
        ]);
        Api::put('me/password', $request->only('current', 'new'));

        return back()->with('ok', 'Kata sandi diganti.');
    }
}
