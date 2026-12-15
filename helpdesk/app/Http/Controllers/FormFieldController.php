<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\FormField;
use App\Models\Topic;
use Illuminate\Http\Request;

// Admin: the custom fields clients fill in when they open a ticket.
class FormFieldController extends Controller
{
    // Step 1: choose which form to edit.
    public function index()
    {
        $fields = FormField::all();

        return view('forms.index', [
            'allCount' => $fields->whereNull('topic_id')->whereNull('department_id')->count(),
            'departments' => Department::with(['topics' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'deptCounts' => $fields->whereNotNull('department_id')->countBy('department_id'),
            'topicCounts' => $fields->whereNotNull('topic_id')->countBy('topic_id'),
        ]);
    }

    // Step 2: edit one form. $scope is "all", "dept-ID" (a whole department) or "topic-ID" (one help topic).
    public function show(string $scope)
    {
        $topic = $department = null;
        if ($scope !== 'all') {
            [$kind, $id] = explode('-', $scope, 2);
            if ($kind === 'topic') {
                $topic = Topic::with('department')->findOrFail((int) $id);
                $department = $topic->department;
            } else {
                $department = Department::findOrFail((int) $id);
            }
        }

        $ordered = fn () => FormField::orderBy('sort_order')->orderBy('id');
        $everywhere = fn ($q) => $q->whereNull('topic_id')->whereNull('department_id');

        if ($topic) {
            $own = $ordered()->where('topic_id', $topic->id)->get();
            // Fields this topic also gets from its department and from "all help topics".
            $shared = $ordered()->where(fn ($w) => $w->where($everywhere)->orWhere('department_id', $department->id))->get();
        } elseif ($department) {
            $own = $ordered()->where('department_id', $department->id)->get();
            $shared = $ordered()->where($everywhere)->get();
        } else {
            $own = $ordered()->where($everywhere)->get();
            $shared = collect();
        }

        return view('forms.show', [
            'topic' => $topic,
            'department' => $department,
            'fields' => $own,
            'shared' => $shared,
            'departments' => Department::with(['topics' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
        ]);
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
        $field->save();

        return back()->with('success', 'Field added.');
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

        return back()->with('success', 'Field saved.');
    }

    public function destroy(FormField $field)
    {
        $field->delete(); // answers already given stay on their tickets

        return back()->with('success', 'Field removed.');
    }
}
