<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PortalController extends Controller
{
    // Landing page. Signed-in people go straight to their own area.
    public function index(Request $request)
    {
        if ($user = $request->user()) {
            return redirect()->route($user->isStaff() ? 'tickets.index' : 'my.tickets.index');
        }

        return view('portal');
    }
}
