<?php

namespace App\Http\Controllers;

use App\Models\BusinessHour;
use App\Models\Department;
use App\Models\FormField;
use App\Models\Holiday;
use App\Models\SlaPlan;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Admin: SLA plans, departments and help topics.
class SettingsController extends Controller
{
    // Settings is split into pages (tabs). The first tab opens by default.
    public function index()
    {
        return redirect()->route('settings.departments.index');
    }

    public function departmentsIndex()
    {
        $fields = FormField::all();

        return view('settings.departments', [
            'plans' => SlaPlan::orderBy('grace_hours')->get(),
            'departments' => Department::with(['topics' => fn ($q) => $q->orderBy('name'), 'users'])->withCount('tickets')->orderBy('name')->get(),
            'deptCounts' => $fields->whereNotNull('department_id')->countBy('department_id'),
            'topicCounts' => $fields->whereNotNull('topic_id')->countBy('topic_id'),
        ]);
    }

    public function topicsIndex(Request $request)
    {
        $deptId = (int) $request->query('department', 0);
        $fields = FormField::all();

        return view('settings.topics', [
            'deptId' => $deptId,
            'plans' => SlaPlan::orderBy('grace_hours')->get(),
            'departments' => Department::orderBy('name')->get(),
            'topics' => Topic::with('department')->withCount('tickets')
                ->when($deptId > 0, fn ($q) => $q->where('department_id', $deptId))
                ->orderBy('name')->get(),
            // A topic's form = fields for everything + its department's fields + its own fields.
            'allCount' => $fields->whereNull('topic_id')->whereNull('department_id')->count(),
            'deptCounts' => $fields->whereNotNull('department_id')->countBy('department_id'),
            'topicCounts' => $fields->whereNotNull('topic_id')->countBy('topic_id'),
        ]);
    }

    public function slaIndex()
    {
        return view('settings.sla', ['plans' => SlaPlan::orderBy('grace_hours')->get()]);
    }

    public function hoursIndex()
    {
        return view('settings.hours', [
            'hours' => BusinessHour::orderBy('day_of_week')->get()->keyBy('day_of_week'),
            'holidays' => Holiday::orderBy('date')->get(),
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
        SlaPlan::create($data + ['is_default' => $isDefault, 'use_business_hours' => $request->boolean('use_business_hours')]);

        return back()->with('success', 'SLA plan added.');
    }

    // Switch a plan between calendar hours and business hours. Existing tickets keep their due time.
    public function toggleSlaHours(SlaPlan $plan)
    {
        $plan->update(['use_business_hours' => ! $plan->use_business_hours]);

        return back()->with('success', $plan->use_business_hours
            ? "{$plan->name} now counts business hours only."
            : "{$plan->name} now counts every hour of the day.");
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

    /* ---- Business hours and holidays ---- */

    public function updateHours(Request $request)
    {
        $request->validate([
            'days' => ['required', 'array'],
            'days.*.opens_at' => ['nullable', 'date_format:H:i'],
            'days.*.closes_at' => ['nullable', 'date_format:H:i'],
        ]);

        $rows = [];
        foreach (array_keys(BusinessHour::DAYS) as $day) {
            $in = $request->input("days.$day", []);
            $open = ! empty($in['is_open']);
            $opens = $in['opens_at'] ?? null;
            $closes = $in['closes_at'] ?? null;

            if ($open && (! $opens || ! $closes || $closes <= $opens)) {
                return back()->withInput()->withErrors([
                    'hours' => BusinessHour::DAYS[$day].': the opening time must be earlier than the closing time.',
                ]);
            }
            $rows[$day] = ['is_open' => $open, 'opens_at' => $opens ?: null, 'closes_at' => $closes ?: null];
        }
        foreach ($rows as $day => $row) {
            BusinessHour::updateOrCreate(['day_of_week' => $day], $row);
        }

        return back()->with('success', 'Business hours saved.');
    }

    public function storeHoliday(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:100'],
        ]);
        Holiday::create($data);

        return back()->with('success', 'Holiday added.');
    }

    public function destroyHoliday(Holiday $holiday)
    {
        $holiday->delete();

        return back()->with('success', 'Holiday removed.');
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('departments', 'name')->ignore($department->id)],
            'sla_plan_id' => ['nullable', 'exists:sla_plans,id'],
        ]);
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('topics', 'name')->ignore($topic->id)],
            'department_id' => ['required', 'exists:departments,id'],
            'sla_plan_id' => ['nullable', 'exists:sla_plans,id'],
        ]);
        $topic->update($data); // new tickets for this topic go to the chosen department; existing tickets stay where they are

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
