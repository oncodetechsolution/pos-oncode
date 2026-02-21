<?php

namespace App\Mail;

use App\Models\Package;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantPlanChanged extends Mailable
{
   use Queueable, SerializesModels;

    public $tenant;
    public $newPackage;
    public $oldPackageName;
    public $adminContact;

    /**
     * Create a new message instance.
     *
     * @param \App\Models\Tenant $tenant
     * @param \App\Models\Package $newPackage
     * @param string|null $oldPackageName
     * @param array $adminContact
     */
    public function __construct(Tenant $tenant, Package $newPackage, $oldPackageName, array $adminContact)
    {
        $this->tenant = $tenant;
        $this->newPackage = $newPackage;
        $this->oldPackageName = $oldPackageName ?? 'No Previous Plan';
        $this->adminContact = $adminContact;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Subscription Plan Has Been Updated',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant_plan_changed',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
