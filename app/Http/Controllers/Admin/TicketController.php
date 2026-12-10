<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Notifications\SiteNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $tickets = Ticket::with('reportedSeller')
            ->when($status && in_array($status, ['open', 'approved', 'rejected', 'closed'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.tickets', ['tickets' => $tickets, 'status' => $status]);
    }

    public function update(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected,closed'], 'admin_reply' => ['nullable', 'string', 'max:2000']]);
        $ticket->forceFill(['status' => $data['status'], 'admin_reply' => $data['admin_reply'] ?? null])->save();

        Notification::route('mail', $ticket->email)->notify(new SiteNotification(
            "Ticket {$ticket->token} {$ticket->status}",
            "Your ticket has been {$ticket->status}.".($ticket->admin_reply ? " Our reply: {$ticket->admin_reply}" : ''),
            route('contact'),
        ));

        return back()->with('success', 'Ticket updated.');
    }

    public function destroy(Ticket $ticket)
    {
        if ($ticket->proof_path) {
            Storage::disk('local')->delete($ticket->proof_path);
        }
        $ticket->delete();

        return back()->with('success', 'Ticket deleted.');
    }

    public function proof(Ticket $ticket)
    {
        abort_unless($ticket->proof_path && Storage::disk('local')->exists($ticket->proof_path), 404);

        return Storage::disk('local')->response($ticket->proof_path);
    }
}
