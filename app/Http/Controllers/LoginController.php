<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Sign in and sign out. Accounts are created by staff, so there is no registration here.
class LoginController extends Controller
{
    public function show()
    {
        return view('login', [
            'articles' => \App\Models\KbArticle::published()->orderBy('title')->limit(5)->get(),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $home = $request->user()->isStaff() ? route('tickets.index') : route('my.tickets.index');

            return redirect()->intended($home);
        }

        return back()->withErrors(['email' => 'Wrong email or password.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
