<?php

namespace App\Http\Controllers;

use App\Models\CannedResponse;
use Illuminate\Http\Request;

// Staff keep a shared library of saved replies. On a ticket they pick one to fill the reply box.
class CannedResponseController extends Controller
{
    public function index()
    {
        return view('canned.index', ['responses' => CannedResponse::orderBy('title')->get()]);
    }

    public function create()
    {
        return view('canned.create');
    }

    public function store(Request $request)
    {
        CannedResponse::create($this->validated($request));

        return redirect()->route('canned.index')->with('success', 'Canned reply added.');
    }

    public function update(Request $request, CannedResponse $canned)
    {
        $canned->update($this->validated($request));

        return back()->with('success', 'Canned reply saved.');
    }

    public function destroy(CannedResponse $canned)
    {
        $canned->delete();

        return back()->with('success', 'Canned reply deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:5000'],
        ]);
    }
}
