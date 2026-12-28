<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\FormField;
use App\Models\Topic;
use Illuminate\Http\Request;

// Admin: the custom fields clients fill in when they open a ticket.
class FormFieldController extends Controller
{
    // The forms page: a dropdown picks the form and its fields are listed below it.
    public function index(Request $request)
    {
        return $this->render((string) $request->query('form', ''));
    }

    public function show(string $scope)
    {
        return $this->render($scope);
    }

    // Every form belongs to one help topic. The dropdown lists them as "IT - Bug".
    private function render(string $scope)
    {
        $topic = preg_match('/^topic-\d+$/', $scope) ? Topic::with('department')->find((int) substr($scope, 6)) : null;
        if (! $topic) {
            $topic = Topic::with('department')->orderBy('name')->first();
            $scope = $topic ? 'topic-'.$topic->id : '';
        }

        $fields = $topic ? FormField::where('topic_id', $topic->id)->orderBy('sort_order')->orderBy('id')->get() : collect();
        $topicCounts = FormField::whereNotNull('topic_id')->get()->countBy('topic_id');
        $departments = Department::with(['topics' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();

        $options = [];
        foreach ($departments as $d) {
            foreach ($d->topics as $t) {
                $options[] = ['value' => 'topic-'.$t->id, 'label' => $d->name.' - '.$t->name, 'count' => $topicCounts[$t->id] ?? 0];
            }
        }

        return view('forms.show', [
            'topic' => $topic, 'department' => $topic?->department, 'fields' => $fields,
            'departments' => $departments, 'options' => $options, 'current' => $scope, 'total' => $fields->count(),
            'plans' => \App\Models\SlaPlan::orderBy('grace_hours')->get(),
            // The plan a ticket gets when no choice sets one: the topic's, else the department's, else the default.
            'topicPlan' => $topic ? ($topic->slaPlan ?? $department?->slaPlan ?? \App\Models\SlaPlan::where('is_default', true)->first()) : null,
        ]);
    }

    // Saves which SLA plan each choice of a dropdown sets. A blank choice uses the help topic's plan.
    public function choices(Request $request, FormField $field)
    {
        abort_unless($field->type === 'list', 404);
        $request->validate([
            'plans' => ['nullable', 'array'],
            'plans.*' => ['nullable', 'integer', 'exists:sla_plans,id'],
        ]);

        $plans = (array) $request->input('plans', []);
        foreach ($field->optionList() as $option) {
            $planId = $plans[md5($option)] ?? null;
            if ($planId === null || $planId === '') {
                $field->optionPlans()->where('option', $option)->delete();
            } else {
                $field->optionPlans()->updateOrCreate(['option' => $option], ['sla_plan_id' => (int) $planId]);
            }
        }

        return back()->with('success', 'Choice SLA plans saved.');
    }

    // The "add a field" page, on its own so the form page stays short.
    public function create(Request $request)
    {
        $topic = Topic::with('department')->findOrFail((int) $request->query('topic'));

        return view('forms.create', ['topic' => $topic, 'department' => $topic->department]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:'.implode(',', array_keys(FormField::TYPES))],
            'topic_id' => ['nullable', 'exists:topics,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'options' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $field = new FormField([
            'label' => $data['label'],
            'type' => $data['type'],
            'topic_id' => $data['topic_id'] ?? null,
            'department_id' => ($data['topic_id'] ?? null) ? null : ($data['department_id'] ?? null), // a field belongs to a topic, or a department, or everything
            'options' => $data['type'] === 'list' ? $data['options'] : null,
            'required' => $request->boolean('required'),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);
        if ($data['type'] === 'list' && ! $field->optionList()) {
            return back()->withInput()->withErrors(['options' => 'A list field needs at least one choice (one per line).']);
        }
        if (! $field->topic_id) {
            return back()->withInput()->withErrors(['label' => 'Open a help topic form first.']);
        }
        $field->save();

        return redirect()->route('settings.forms.index', ['form' => 'topic-'.$field->topic_id])->with('success', 'Field added.');
    }

    public function update(Request $request, FormField $field)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'options' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $field->label = $data['label'];
        $field->required = $request->boolean('required');
        $field->sort_order = $data['sort_order'] ?? 0;
        if ($field->type === 'list') {
            $field->options = $data['options'];
            if (! $field->optionList()) {
                return back()->withErrors(['options' => 'A list field needs at least one choice (one per line).']);
            }
        }
        $field->save();
        $field->optionPlans()->whereNotIn('option', $field->optionList())->delete(); // a removed choice loses its plan

        return back()->with('success', 'Field saved.');
    }

    public function destroy(FormField $field)
    {
        $field->delete(); // answers already given stay on their tickets

        return back()->with('success', 'Field removed.');
    }
}
