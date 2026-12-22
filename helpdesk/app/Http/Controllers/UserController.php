<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', [
            'staff' => User::whereIn('role', ['admin', 'agent'])->with('departments')->orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'organizations' => Organization::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('users.create', [
            'departments' => Department::orderBy('name')->get(),
            'organizations' => Organization::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:200', 'unique:users,email'],
            'role' => ['required', 'in:admin,agent'],
            'password' => ['required', 'string', 'min:8'],
            'organization_id' => ['nullable', 'exists:organizations,id'],
            'departments' => ['nullable', 'array'],
            'departments.*' => ['exists:departments,id'],
        ]);

        $user = User::create(collect($data)->only(['name', 'email', 'role', 'password', 'organization_id'])->all());
        $user->departments()->sync($data['departments'] ?? []);

        return redirect()->route('users.index')->with('success', 'Staff member added.');
    }

    // Which departments an agent works in. New tickets in those departments go to them automatically.
    public function updateDepartments(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);
        $request->validate([
            'departments' => ['nullable', 'array'],
            'departments.*' => ['exists:departments,id'],
        ]);
        $user->departments()->sync($request->input('departments', []));

        return back()->with('success', "Departments saved for {$user->name}.");
    }

    // The office a staff member works in.
    public function updateOrganization(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);
        $data = $request->validate(['organization_id' => ['nullable', 'exists:organizations,id']]);
        $user->update(['organization_id' => $data['organization_id'] ?? null]);

        return back()->with('success', "Office saved for {$user->name}.");
    }

    public function destroy(Request $request, User $user)
    {
        if (! $user->isStaff()) {
            return back()->withErrors(['delete' => 'Client accounts cannot be deleted here.']);
        }
        if ($user->id == $request->user()->id) {
            return back()->withErrors(['delete' => 'You cannot delete your own account.']);
        }
        $user->delete(); // their assigned tickets become unassigned

        return back()->with('success', 'Staff member removed.');
    }
}
