<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        return view('account.tickets.index', ['tickets' => $request->user()->tickets()->latest('updated_at')->paginate(15)]);
    }

    public function create(Request $request)
    {
        return view('account.tickets.create', ['services' => $request->user()->services()->with('product')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high'])],
            'service_id' => ['nullable', Rule::exists('services', 'id')->where('user_id', $request->user()->id)],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $ticket = $request->user()->tickets()->create($data + ['status' => 'open']);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Tiket dibuat. Tim kami akan membalas secepatnya.');
    }

    public function show(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);

        return view('account.tickets.show', ['ticket' => $ticket->load('messages.user', 'service.product')]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);
        abort_if($ticket->status === 'closed', 422, 'Tiket sudah ditutup.');
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $ticket->update(['status' => 'customer_reply']);

        return back()->with('status', 'Balasan terkirim.');
    }
}
