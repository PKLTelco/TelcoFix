<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// Files are stored privately, so every download is checked here.
class AttachmentController extends Controller
{
    public function download(Request $request, Attachment $attachment)
    {
        $user = $request->user();
        $ticket = $attachment->ticket;

        if ($user->isStaff()) {
            abort_unless(Ticket::visibleTo($user)->whereKey($ticket->id)->exists(), 403);
        } else {
            abort_unless($ticket->client_id == $user->id, 404);
            abort_if($attachment->entry && $attachment->entry->type === 'note', 404);
        }
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
