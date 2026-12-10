<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\SiteNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function create(Request $request)
    {
        return view('contact', ['sellers' => $this->sellers()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Ticket::TYPES))],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:150'],
            'details' => ['required', 'string', 'max:3000'],
            'reported_seller_id' => ['nullable', 'required_if:type,seller_report', Rule::in($this->sellers()->pluck('id'))],
            'proof' => ['nullable', 'required_if:type,seller_report', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'reported_seller_id.required_if' => 'Please choose the seller you are reporting.',
            'proof.required_if' => 'Please attach a screenshot or photo as proof.',
        ]);
        unset($data['proof']);

        $ticket = new Ticket($data);
        $ticket->token = 'TKT-'.Str::upper(Str::random(8));
        $ticket->user_id = $request->user()?->id;
        // The "local" disk is private, so proof files cannot be opened by the public.
        $ticket->proof_path = $request->file('proof')?->store('ticket-proofs', 'local');
        $ticket->save();

        Notification::send(User::where('role', 'admin')->get(), new SiteNotification(
            'New ticket '.$ticket->token, Ticket::TYPES[$ticket->type].": {$ticket->subject}", route('admin.tickets'),
        ));
        Notification::route('mail', $ticket->email)->notify(new SiteNotification(
            'Ticket '.$ticket->token, "We received your message. Your token number is {$ticket->token}.", route('contact'),
        ));

        return redirect()->route('contact')->with('success', "Message sent. Your token number is {$ticket->token}.");
    }

    private function sellers()
    {
        return User::where(fn ($q) => $q->where('role', 'seller')->whereRelation('sellerProfile', 'status', 'approved'))
            ->orWhere(fn ($q) => $q->where('role', 'customer')->whereHas('products'))
            ->with('sellerProfile')
            ->orderBy('name')
            ->get();
    }
}
