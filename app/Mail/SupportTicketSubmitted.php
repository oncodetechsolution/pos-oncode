<?php

namespace App\Mail;

use App\Models\SupportTicket;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Address;

class SupportTicketSubmitted extends Mailable 
{
    use Queueable, SerializesModels;

    public $ticket;
    public $tenant;

    // ✅ FIX: Rename the constructor from __init__ to __construct
    public function __construct(SupportTicket $ticket, Tenant $tenant)
    {
        $this->ticket = $ticket;
        $this->tenant = $tenant;
    }

    // public function envelope(): Envelope
    // {
    //     return new Envelope(
    //         subject: 'New Support Ticket: ' . $this->ticket->subject,
    //     );
    // }

    public function envelope(): Envelope
    {
        // ✅ 2. Update the Envelope to include the replyTo address
        return new Envelope(
            subject: 'New Support Ticket: ' . $this->ticket->subject,
            replyTo: [
                new Address($this->tenant->email, $this->tenant->name),
            ]
        );
    }

    public function content(): Content
    {
        // ✅ FIX: Change from 'markdown' to 'view' to use a custom HTML blade file.
        return new Content(
            view: 'emails.ticket_submitted',
        );
    }
}