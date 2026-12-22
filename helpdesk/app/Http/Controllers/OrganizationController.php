<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Ticket;
use Illuminate\Http\Request;

// Organizations (companies or offices). Staff keep the list; clients and staff are put into one.
class OrganizationController extends Controller
{
    public function index()
    {
        return view('organizations.index', [
            'organizations' => Organization::withCount(['clients', 'staff', 'tickets'])->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Organization $organization)
    {
        $user = $request->user();

        return view('organizations.show', [
            'organization' => $organization,
            'clients' => $organization->clients()->withCount('tickets')->orderBy('name')->get(),
            'staff' => $organization->staff()->orderBy('name')->get(),
            // Only the tickets this person is allowed to see.
            'tickets' => Ticket::visibleTo($user)->with(['client', 'department', 'assignee'])
                ->whereHas('client', fn ($q) => $q->where('organization_id', $organization->id))
                ->latest('updated_at')->limit(100)->get(),
        ]);
    }

    public function create()
    {
        return view('organizations.create');
    }

    public function store(Request $request)
    {
        $organization = Organization::create($this->validated($request));

        return redirect()->route('organizations.show', $organization)->with('success', 'Organization added.');
    }

    public function update(Request $request, Organization $organization)
    {
        $organization->update($this->validated($request, $organization));

        return back()->with('success', 'Organization saved.');
    }

    // Its clients and staff are kept; they just no longer belong to an organization.
    public function destroy(Organization $organization)
    {
        $organization->delete();

        return redirect()->route('organizations.index')->with('success', 'Organization deleted. Its people are kept and now have no organization.');
    }

    private function validated(Request $request, ?Organization $organization = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:organizations,name'.($organization ? ','.$organization->id : '')],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
