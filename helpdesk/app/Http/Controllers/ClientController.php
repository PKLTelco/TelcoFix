<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;

// Staff (admins and agents) create and manage client accounts. Clients cannot register themselves.
class ClientController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $organizationId = (int) $request->query('organization', 0);

        $clients = User::where('role', 'client')
            ->with('organization')
            ->withCount('tickets')
            ->when($organizationId > 0, fn ($query) => $query->where('organization_id', $organizationId))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('client_number', 'like', $like));
            })
            ->orderBy('client_number')
            ->get();

        return view('clients.index', [
            'clients' => $clients,
            'term' => $term,
            'organizationId' => $organizationId,
            'organizations' => Organization::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('clients.create', ['organizations' => \App\Models\Organization::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:200', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'organization_id' => ['nullable', 'exists:organizations,id'],
        ]);

        $user = User::create($data + ['role' => 'client']); // the client ID (CL-00012) is added automatically

        return redirect()->route('clients.index')->with('success', "Client created. Client ID: {$user->client_number}. Give them their email and the temporary password.");
    }

    // Move a client to another organization (or none).
    public function updateOrganization(Request $request, User $user)
    {
        abort_unless($user->isClient(), 404);
        $data = $request->validate(['organization_id' => ['nullable', 'exists:organizations,id']]);
        $user->update(['organization_id' => $data['organization_id'] ?? null]);

        return back()->with('success', "Organization saved for {$user->name}.");
    }

    public function updatePassword(Request $request, User $user)
    {
        abort_unless($user->isClient(), 404);
        $request->validate(['password' => ['required', 'string', 'min:8']]);
        $user->update(['password' => $request->password]);

        return back()->with('success', "New password saved for {$user->name}.");
    }
}
