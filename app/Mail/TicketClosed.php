<?php

namespace App\Mail;

use App\Models\SupportTicket;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketClosed extends Mailable
{
    use Queueable, SerializesModels;

    public $ticket;
    public $tenant;

    public function __construct(SupportTicket $ticket, Tenant $tenant)
    {
        $this->ticket = $ticket;
        $this->tenant = $tenant;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Support Ticket Has Been Closed',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.support_ticket_closed',
        );
    }
}