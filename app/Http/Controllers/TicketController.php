<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Controllers\Concerns\ResolvesPublicTenant;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\Request;

/** Admin: manage support tickets. */
class TicketController extends Controller
{
    use ResolvesPublicTenant;

    public function index(Request $request)
    {
        $status = $request->query('status', 'open');
        $tickets = Ticket::when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->withCount('replies')
            ->latest()
            ->paginate(25);

        return view('tickets.index', compact('tickets', 'status'));
    }

    public function show(Ticket $ticket)
    {
        $ticket->load('replies');

        return view('tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['message' => 'required|string|max:5000']);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'author_type' => 'admin',
            'author_name' => auth()->user()->name ?? 'Admin',
            'message' => $data['message'],
        ]);

        if ($ticket->status === TicketStatus::Open) {
            $ticket->status = TicketStatus::InProgress;
            $ticket->save();
        }

        return back()->with('ok', 'Balasan dikirim.');
    }

    public function updateStatus(Request $request, Ticket $ticket)
    {
        $status = $request->input('status');
        if (in_array($status, TicketStatus::values(), true)) {
            $ticket->status = $status;
            $ticket->closed_at = $status === 'closed' ? now() : null;
            $ticket->save();
        }

        return back()->with('ok', 'Status tiket diperbarui.');
    }

    public function destroy(Ticket $ticket)
    {
        $ticket->delete();

        return redirect()->route('tickets.index')->with('ok', 'Tiket dihapus.');
    }

    // ─── Public: customer opens a ticket ─────────────────────────────────────

    /** GET /tiket/buka — public form to open a new ticket. */
    public function create(Request $request)
    {
        return view('tickets.create', ['t' => trim((string) $request->query('t', ''))]);
    }

    /** POST /tiket — save new ticket from public form. */
    public function store(Request $request)
    {
        // Multi-tenant: attach the ticket to the ISP from ?t=<slug> (falls back to first ISP)
        // so it isn't created with a null tenant_id (which would be invisible to every ISP).
        $this->resolvePublicTenant($request);

        $data = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'ppp_username' => 'nullable|string|max:100',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
            'priority' => 'nullable|in:low,normal,high',
        ]);

        $ticket = Ticket::create([
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? '',
            'ppp_username' => $data['ppp_username'] ?? '',
            'subject' => $data['subject'],
            'message' => $data['message'],
            'priority' => $data['priority'] ?? 'normal',
            'status' => TicketStatus::Open,
        ]);

        return view('tickets.submitted', compact('ticket'));
    }
}
