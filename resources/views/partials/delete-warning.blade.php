{{-- Warning shown before removing a department or help topic. --}}
{{-- Variables: id, kind, name, action, ticketCount, childCount, targets (id + label), extra --}}
@php
    $hasTickets = $ticketCount > 0;
    $hasChildren = $childCount > 0;
    $deleteWhat = trim(($hasTickets ? 'the tickets' : '').($hasTickets && $hasChildren ? ' and ' : '').($hasChildren ? 'the help topics' : ''));
@endphp
<div class="modal fade" id="del-{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ $action }}">
            @csrf @method('DELETE')
            <div class="modal-header">
                <h2 class="modal-title h6 text-danger">Remove {{ $kind }} "{{ $name }}"?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($hasTickets || $hasChildren)
                    <div class="alert alert-warning small">
                        @if ($hasTickets)This {{ $kind }} has <strong>{{ $ticketCount }} {{ $ticketCount === 1 ? 'ticket' : 'tickets' }}</strong>. @endif
                        @if ($hasChildren)It has <strong>{{ $childCount }} help {{ $childCount === 1 ? 'topic' : 'topics' }}</strong>. @endif
                        Choose what happens to {{ $hasTickets && $hasChildren ? 'them' : ($hasTickets ? 'them' : 'it') }} below.
                    </div>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="mode" id="m-move-{{ $id }}" value="move" checked
                            onchange="var s = document.getElementById('move-{{ $id }}'); s.disabled = false; s.required = true;">
                        <label class="form-check-label" for="m-move-{{ $id }}">Move {{ $hasTickets ? 'the tickets' : 'them' }} to another {{ $kind }}</label>
                    </div>
                    <select id="move-{{ $id }}" name="move_to" class="form-select mb-3" required>
                        <option value="">Choose...</option>
                        @foreach ($targets as $target)<option value="{{ $target['id'] }}">{{ $target['label'] }}</option>@endforeach
                    </select>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="mode" id="m-delete-{{ $id }}" value="delete"
                            onchange="var s = document.getElementById('move-{{ $id }}'); s.disabled = true; s.required = false;">
                        <label class="form-check-label text-danger" for="m-delete-{{ $id }}">Delete {{ $deleteWhat }} too, permanently</label>
                    </div>
                    @if (empty($targets))<div class="alert alert-danger small mt-2">There is no other {{ $kind }} to move to. Choose delete, or add one first.</div>@endif
                @else
                    <p>This {{ $kind }} is empty, so nothing else is affected.</p>
                @endif

                <div class="alert alert-danger small mt-3 mb-3">
                    This cannot be undone.
                    @if ($hasTickets && ! $hasChildren && $hasTickets)Deleted tickets lose their messages and files. @endif
                    {{ $extra }}
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="c-{{ $id }}" name="confirm" value="1" required>
                    <label class="form-check-label" for="c-{{ $id }}">I understand and want to remove it</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Remove {{ $kind }}</button>
            </div>
        </form>
    </div>
</div>
