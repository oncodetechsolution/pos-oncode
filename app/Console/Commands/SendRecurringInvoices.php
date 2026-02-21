<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use App\Mail\RecurringInvoiceNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SendRecurringInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:send-recurring';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sends recurring invoice notifications to tenants based on their subscription cycle.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting to process recurring invoices...');
        Log::info('Scheduler: Running SendRecurringInvoices command.');

        $today = Carbon::today();

        // Find tenants whose billing anniversary is today
        $tenantsToSend = Tenant::with('package')
            ->where('status', 'active') // Only active tenants
            ->whereNotNull('subscribed_at') // Ensure they have a subscription date
            ->where(function ($query) use ($today) {
                // Monthly plans: Check if the day of the month matches
                $query->whereHas('package', function ($q) {
                    $q->where('type', 'monthly');
                })->whereDay('subscribed_at', $today->day);
            })
            ->orWhere(function ($query) use ($today) {
                // Annual plans: Check if both month and day match
                $query->whereHas('package', function ($q) {
                    $q->where('type', 'annual');
                })->whereMonth('subscribed_at', $today->month)
                  ->whereDay('subscribed_at', $today->day);
            })
            ->get();

        if ($tenantsToSend->isEmpty()) {
            $this->info('No invoices are due to be sent today.');
            Log::info('Scheduler: No recurring invoices due today.');
            return 0; // Command successful, no work to do
        }

        $this->info("Found {$tenantsToSend->count()} tenants to notify today.");

        foreach ($tenantsToSend as $tenant) {
            try {
                // The Mailable will fetch admin contact details itself
                Mail::to($tenant->email)->send(new RecurringInvoiceNotification($tenant));
                $this->info("Successfully sent invoice to: {$tenant->name} ({$tenant->email})");
                Log::info("Scheduler: Sent recurring invoice to tenant ID: {$tenant->tenant_id}");
            } catch (\Exception $e) {
                $this->error("Failed to send invoice to: {$tenant->name}. Error: " . $e->getMessage());
                Log::error("Scheduler: Failed to send recurring invoice to tenant ID: {$tenant->tenant_id}. Error: " . $e->getMessage());
            }
        }

        $this->info('Finished processing recurring invoices.');
        return 0; // Command successful
    }
}