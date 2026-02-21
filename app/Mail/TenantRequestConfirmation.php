<?php

namespace App\Mail;

use App\Models\Package;
use App\Models\TenantRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantRequestConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public $tenantRequest;
    public $package;
    public $adminContact;

    /**
     * Create a new message instance.
     */
    public function __construct(TenantRequest $tenantRequest, Package $package, array $adminContact)
    {
        $this->tenantRequest = $tenantRequest;
        $this->package = $package;
        $this->adminContact = $adminContact;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Account Request Confirmation & Invoice',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant_request_confirmation',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
