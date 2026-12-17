@php
    $isFile = $field->type === 'file';
    $name = ($isFile ? 'files' : 'fields').'['.$field->id.']';
    $dot = ($isFile ? 'files.' : 'fields.').$field->id;
    $id = 'f'.$field->id;
    $scope = $field->topic_id ? 'topic:'.$field->topic_id : ($field->department_id ? 'dept:'.$field->department_id : 'all');
@endphp
<div class="mb-3" data-scope="{{ $scope }}">
    <label for="{{ $id }}" class="form-label">{{ $field->label }}@unless ($field->required) <span class="text-secondary fw-normal">(optional)</span>@endunless</label>
    @if ($field->type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="3" class="form-control" @required($field->required)>{{ old($dot) }}</textarea>
    @elseif ($field->type === 'list')
        <select id="{{ $id }}" name="{{ $name }}" class="form-select" @required($field->required)>
            <option value="">Select...</option>
            @foreach ($field->optionList() as $option)
                <option value="{{ $option }}" @selected(old($dot) === $option)>{{ $option }}</option>
            @endforeach
        </select>
    @elseif ($isFile)
        <input id="{{ $id }}" type="file" name="{{ $name }}" class="form-control" @required($field->required)>
        <div class="form-text">Max {{ round(config('helpdesk.max_upload_kb') / 1024, 1) }} MB. Allowed: {{ config('helpdesk.allowed_files') }}</div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" value="{{ old($dot) }}" class="form-control" @required($field->required)>
    @endif
    @error($dot)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>
