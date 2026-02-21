<?php
namespace App\Mail;
use App\Models\TenantRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Address;

class TenantRequestReceived extends Mailable
{
    use Queueable, SerializesModels;
    public $tenantRequest;
    public function __construct(TenantRequest $tenantRequest) {
         $this->tenantRequest = $tenantRequest; 
        
    }
    // public function envelope(): Envelope { 
    //     return new Envelope(subject: 'New Tenant Account Request'); 
    // }

    public function envelope(): Envelope
    {
        // ✅ 2. Update the Envelope to include the replyTo address
        return new Envelope(
            subject: 'New Tenant Account Request',
            replyTo: [
                new Address($this->tenantRequest->email, $this->tenantRequest->name),
            ]
        );
    }
    
    public function content(): Content { 
        return new Content(view: 'emails.tenant_request_received'); 
    }
}