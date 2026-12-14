<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\SlaPlan;
use App\Models\Topic;
use Illuminate\Http\Request;

// Admin: SLA plans, departments and help topics.
class SettingsController extends Controller
{
    public function index()
    {
        return view('settings', [
            'plans' => SlaPlan::orderBy('grace_hours')->get(),
            'departments' => Department::with(['topics', 'users'])->withCount('tickets')->orderBy('name')->get(),
        ]);
    }

    /* ---- SLA plans ---- */

    public function storeSla(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:sla_plans,name'],
            'grace_hours' => ['required', 'integer', 'min:1', 'max:8760'],
        ]);
        $isDefault = $request->boolean('is_default') || ! SlaPlan::exists();
        if ($isDefault) {
            SlaPlan::query()->update(['is_default' => false]);
        }
        SlaPlan::create($data + ['is_default' => $isDefault]);

        return back()->with('success', 'SLA plan added.');
    }

    public function defaultSla(SlaPlan $plan)
    {
        SlaPlan::query()->update(['is_default' => false]);
        $plan->update(['is_default' => true]);

        return back()->with('success', "{$plan->name} is now the default SLA plan.");
    }

    public function destroySla(SlaPlan $plan)
    {
        if ($plan->is_default) {
            return back()->withErrors(['delete' => 'Choose another default plan before removing this one.']);
        }
        $plan->delete(); // departments and topics that used it fall back to the default

        return back()->with('success', 'SLA plan removed.');
    }

    /* ---- Departments ---- */

    public function storeDepartment(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:departments,name'],
            'sla_plan_id' => ['nullable', 'exists:sla_plans,id'],
        ]);
        Department::create($data);

        return back()->with('success', 'Department added.');
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $data = $request->validate(['sla_plan_id' => ['nullable', 'exists:sla_plans,id']]);
        $department->update($data);

        return back()->with('success', 'Department saved.');
    }

    public function destroyDepartment(Department $department)
    {
        if ($department->tickets()->exists() || $department->topics()->exists()) {
            return back()->withErrors(['delete' => 'Remove its help topics first. A department that has tickets cannot be deleted.']);
        }
        $department->delete();

        return back()->with('success', 'Department removed.');
    }

    /* ---- Help topics ---- */

    public function storeTopic(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:topics,name'],
            'department_id' => ['required', 'exists:departments,id'],
            'sla_plan_id' => ['nullable', 'exists:sla_plans,id'],
        ]);
        Topic::create($data);

        return back()->with('success', 'Help topic added.');
    }

    public function updateTopic(Request $request, Topic $topic)
    {
        $data = $request->validate(['sla_plan_id' => ['nullable', 'exists:sla_plans,id']]);
        $topic->update($data);

        return back()->with('success', 'Help topic saved.');
    }

    public function destroyTopic(Topic $topic)
    {
        if ($topic->tickets()->exists()) {
            return back()->withErrors(['delete' => 'This help topic has tickets, so it cannot be deleted.']);
        }
        $topic->delete();

        return back()->with('success', 'Help topic removed.');
    }
}
