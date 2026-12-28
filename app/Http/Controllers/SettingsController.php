<?php

namespace App\Http\Controllers;

use App\Models\BusinessHour;
use App\Models\Department;
use App\Models\FormField;
use App\Models\Holiday;
use App\Models\SlaPlan;
use App\Models\Ticket;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        $deptCounts = $fields->whereNotNull('department_id')->countBy('department_id');
        $topicCounts = $fields->whereNotNull('topic_id')->countBy('topic_id');
        $departments = Department::with(['topics' => fn ($q) => $q->orderBy('name'), 'users'])->withCount('tickets')->orderBy('name')->get();

        // Total fields each form shows: all-topic fields + its department's + its own.
        $formTotals = [];
        foreach ($departments as $d) {
            foreach ($d->topics as $t) {
                $formTotals['topic-'.$t->id] = $topicCounts[$t->id] ?? 0;
            }
        }

        // The dropdown picks which department is shown (the first one when none is chosen).
        $selected = $departments->firstWhere('id', (int) request('dept', 0)) ?? $departments->first();

        return view('settings.departments', [
            'selected' => $selected,
            'plans' => SlaPlan::orderBy('grace_hours')->get(),
            'departments' => $departments,
            'formTotals' => $formTotals,
        ]);
    }

    public function topicsIndex(Request $request)
    {
        $deptId = (int) $request->query('department', 0);
        $fields = FormField::all();

        // Dropdown of every topic, grouped by department. The chosen one (or the first) is shown.
        $allTopics = Topic::with('department')->orderBy('name')->get();
        $selectedTopic = $allTopics->firstWhere('id', (int) request('topic', 0)) ?? $allTopics->first();

        return view('settings.topics', [
            'allTopics' => $allTopics,
            'selectedTopic' => $selectedTopic,
            'deptId' => $deptId,
            'plans' => SlaPlan::orderBy('grace_hours')->get(),
            'departments' => Department::orderBy('name')->get(),
            'topics' => Topic::with('department')->withCount('tickets')
                ->when($deptId > 0, fn ($q) => $q->where('department_id', $deptId))
                ->orderBy('name')->get(),
            // A topic's form = fields for everything + its department's fields + its own fields.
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

    public function slaCreate()
    {
        return view('settings.sla-create');
    }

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

        return redirect()->route('settings.sla.index')->with('success', 'SLA plan added.');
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

    // Removing a department: its tickets and help topics either move to another department, or are deleted.
    public function destroyDepartment(Request $request, Department $department)
    {
        $data = $request->validate([
            'mode' => ['nullable', 'in:move,delete'],
            'move_to' => ['nullable', 'integer', 'exists:departments,id'],
            'confirm' => ['accepted'],
        ]);
        $deleting = ($data['mode'] ?? 'move') === 'delete';
        $tickets = $department->tickets()->get();
        $target = null;
        if (! $deleting && ($tickets->isNotEmpty() || $department->topics()->exists())) {
            $target = isset($data['move_to']) ? Department::find($data['move_to']) : null;
            if (! $target || $target->id === $department->id) {
                return back()->withErrors(['delete' => "Choose another department to move the tickets and help topics of {$department->name} to."]);
            }
        }

        DB::transaction(function () use ($request, $department, $target, $tickets, $deleting) {
            if ($deleting) {
                foreach ($tickets as $ticket) {
                    $this->purgeTicket($ticket);
                }
                foreach ($department->topics()->get() as $topic) {
                    $topic->delete();
                }
            } elseif ($target) {
                $department->topics()->update(['department_id' => $target->id]);
                foreach ($tickets as $ticket) {
                    $ticket->department_id = $target->id;
                    $this->keepAssigneeIfEligible($ticket, $target);
                    $ticket->save();
                    $ticket->logEvent('transferred', "Moved from {$department->name} to {$target->name} (department removed)", $request->user());
                }
            }
            $department->delete();
        });

        $note = $deleting ? ' Its tickets and help topics were deleted.' : ($target ? " Its tickets and help topics moved to {$target->name}." : '');

        return redirect()->route('settings.departments.index')->with('success', "{$department->name} was removed.{$note}");
    }

    /* ---- Help topics ---- */

    public function storeTopic(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:topics,name'],
            'department_id' => ['required', 'exists:departments,id'],
            'sla_plan_id' => ['nullable', 'exists:sla_plans,id'],
        ]);
        $data['priority'] = $request->validate(['priority' => ['required', 'in:'.implode(',', array_keys(Ticket::PRIORITIES))]])['priority'];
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
        $data['priority'] = $request->validate(['priority' => ['required', 'in:'.implode(',', array_keys(Ticket::PRIORITIES))]])['priority'];
        $data['show_subject'] = $request->boolean('show_subject');
        $data['show_message'] = $request->boolean('show_message');
        $topic->update($data); // new tickets for this topic go to the chosen department; existing tickets stay where they are

        return back()->with('success', 'Help topic saved.');
    }

    // Removing a help topic: its tickets either move to another topic, or are deleted. Its form questions go too.
    public function destroyTopic(Request $request, Topic $topic)
    {
        $data = $request->validate([
            'mode' => ['nullable', 'in:move,delete'],
            'move_to' => ['nullable', 'integer', 'exists:topics,id'],
            'confirm' => ['accepted'],
        ]);
        $deleting = ($data['mode'] ?? 'move') === 'delete';
        $tickets = $topic->tickets()->get();
        $target = null;
        if (! $deleting && $tickets->isNotEmpty()) {
            $target = isset($data['move_to']) ? Topic::with('department')->find($data['move_to']) : null;
            if (! $target || $target->id === $topic->id) {
                return back()->withErrors(['delete' => "Choose another help topic to move the tickets of {$topic->name} to."]);
            }
        }

        DB::transaction(function () use ($request, $topic, $target, $tickets, $deleting) {
            if ($deleting) {
                foreach ($tickets as $ticket) {
                    $this->purgeTicket($ticket);
                }
            } elseif ($target) {
                foreach ($tickets as $ticket) {
                    $ticket->topic_id = $target->id;
                    $ticket->department_id = $target->department_id;
                    $this->keepAssigneeIfEligible($ticket, $target->department);
                    $ticket->save();
                    $ticket->logEvent('transferred', "Moved from help topic {$topic->name} to {$target->name} (topic removed)", $request->user());
                }
            }
            $topic->delete();
        });

        $note = $deleting ? ' Its tickets were deleted.' : ($target ? " Its tickets moved to {$target->name}." : '');

        return redirect()->route('settings.topics.index')->with('success', "{$topic->name} was removed.{$note}");
    }

    // Deletes a ticket with its messages, values and history (database rows go with it) and its stored files.
    private function purgeTicket(Ticket $ticket): void
    {
        foreach ($ticket->attachments as $file) {
            Storage::disk('local')->delete($file->path);
        }
        $ticket->mergedTickets()->update(['merged_into_id' => null]);
        $ticket->delete();
    }

    // A ticket keeps its agent only if that agent works in the new department (admins can always see it).
    private function keepAssigneeIfEligible(Ticket $ticket, Department $department): void
    {
        if (! $ticket->assignee_id) {
            return;
        }
        $allowed = array_merge(
            $department->users()->pluck('users.id')->all(),
            User::where('role', 'admin')->pluck('id')->all()
        );
        if (! in_array($ticket->assignee_id, $allowed, true)) {
            $ticket->assignee_id = null;
            $ticket->logEvent('assigned', "Unassigned: the agent does not work in {$department->name}", null);
        }
    }
}
