<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SupportTicket;
use App\Models\Notification;
use App\Models\SuperAdminSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\SupportTicketSubmitted;

class SupportController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $tenant = Auth::user()->tenant;

        // ✅ THE DEFINITIVE FIX IS HERE:
        // We must check if the tenant object was successfully retrieved.
        // If not, we cannot proceed. We return a JSON error response that the frontend can display.
        if (!$tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Could not identify the current tenant. Please try logging out and back in.'
            ], 422); // 422 Unprocessable Entity is a good status code for this.
        }

        // Create the support ticket. The HasTenantScope trait will handle the tenant_id.
        // ✅ THE DEFINITIVE FIX IS HERE:
        // Instead of using SupportTicket::create(), which allows the trait to inject the wrong ID,
        // we create the new ticket THROUGH the tenant's relationship.
        // This automatically and correctly sets the 'tenant_id' to the tenant's integer primary key.
        $ticket = $tenant->supportTickets()->create([
            'subject' => $request->subject,
            'message' => $request->message,
        ]);

        // Create Notification for Super Admin (now safe because we know $tenant exists)
        Notification::create([
            'type' => 'support_ticket',
            'message' => "New support ticket from <strong>{$tenant->name}</strong>: '{$ticket->subject}'",
        ]);

        // Send Email to Super Admin (now safe because we know $tenant exists)
        $adminSettings = SuperAdminSetting::first();
        if ($adminSettings && $adminSettings->app_email) {
            Mail::to($adminSettings->app_email)->send(new SupportTicketSubmitted($ticket, $tenant));
        }

        return response()->json(['success' => 'Your message has been sent successfully!']);
    }
}