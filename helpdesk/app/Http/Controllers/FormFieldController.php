<?php

namespace App\Http\Controllers;

use App\Models\FormField;
use App\Models\Topic;
use Illuminate\Http\Request;

// Admin: the custom fields clients fill in when they open a ticket.
class FormFieldController extends Controller
{
    public function index()
    {
        return view('forms', [
            'fields' => FormField::orderBy('sort_order')->orderBy('id')->get(),
            'topics' => Topic::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:'.implode(',', array_keys(FormField::TYPES))],
            'topic_id' => ['nullable', 'exists:topics,id'],
            'options' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $field = new FormField([
            'label' => $data['label'],
            'type' => $data['type'],
            'topic_id' => $data['topic_id'] ?? null,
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
