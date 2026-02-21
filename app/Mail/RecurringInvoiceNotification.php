<?php

namespace App\Mail;

use App\Models\Tenant;
use App\Models\SuperAdminSetting; // ✅ 1. Import the model
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RecurringInvoiceNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $tenant;
    public $package;

    public function __construct(Tenant $tenant)
    {
        $this->tenant = $tenant;
        $this->package = $tenant->package;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Subscription Invoice for ' . config('app.name'),
        );
    }

    public function content(): Content
    {
        // return new Content(
        //     view: 'emails.recurring_invoice',
        // );
        // ✅ 2. Fetch admin settings and prepare contact details
        $adminSettings = SuperAdminSetting::first();
        $adminContact = [
            'email' => $adminSettings->app_email ?? 'support@yourapp.com',
            'phone' => $adminSettings->app_phone ?? null,
        ];

        return new Content(
            view: 'emails.recurring_invoice',
            // ✅ 3. Pass the contact details to the view
            with: [
                'adminContact' => $adminContact,
            ]
        );
    }
}
