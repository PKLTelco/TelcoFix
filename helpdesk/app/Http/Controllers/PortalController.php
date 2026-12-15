<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// The "/" address: sends each person to their own area. Guests go to sign in.
class PortalController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        return redirect()->route($user->isStaff() ? 'tickets.index' : 'my.tickets.index');
    }
}
