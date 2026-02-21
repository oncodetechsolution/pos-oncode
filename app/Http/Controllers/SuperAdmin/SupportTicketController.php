<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\TicketClosed;
use Illuminate\Support\Facades\Log;

class SupportTicketController extends Controller
{
    /**
     * Display a listing of the support tickets.
     */
    public function index()
    {
        $tickets = SupportTicket::with('tenant')->latest()->get();
        return view('admin.support-tickets', compact('tickets'));
    }

    /**
     * Fetch a single ticket's data as JSON for the view modal.
     */
    public function show(SupportTicket $ticket)
    {
        // Eager load the tenant relationship to ensure tenant name is available
        $ticket->load('tenant');
        return response()->json($ticket);
    }

    /**
     * Mark a support ticket as closed.
     */
    public function close(SupportTicket $ticket)
    {
        if ($ticket->status === 'closed') {
            return response()->json(['message' => 'This ticket is already closed.'], 409); // 409 Conflict
        }

        $ticket->update(['status' => 'closed']);

        // Send notification email to the tenant
        try {
            // Eager load tenant if not already loaded
            $ticket->loadMissing('tenant');
            if ($ticket->tenant) {
                Mail::to($ticket->tenant->email)->send(new TicketClosed($ticket, $ticket->tenant));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send ticket closed email for ticket ID ' . $ticket->id . ': ' . $e->getMessage());
            // We still return success to the frontend, but log the email error.
        }

        return response()->json(['success' => 'Ticket has been closed successfully.']);
    }
}