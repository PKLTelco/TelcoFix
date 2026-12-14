<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function show()
    {
        return view('login');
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

    public function showRegister()
    {
        return view('register');
    }

    // Clients create their own account. They get a client ID such as CL-00012.
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:200', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($data + ['role' => 'client']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('my.tickets.index')
            ->with('success', "Welcome! Your client ID is {$user->client_number}.");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal');
    }
}
