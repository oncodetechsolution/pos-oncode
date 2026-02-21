<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Tenant Request</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f7f6; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background-color: #ffffff; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden; }
        .header { background-color: #0F4C81; color: #ffffff; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { padding: 30px; }
        .content h2 { color: #0F4C81; font-size: 20px; }
        .request-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .request-table th, .request-table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .request-table th { background-color: #f7f9fb; font-weight: 600; width: 120px; }
        .footer { background-color: #f4f7f6; color: #888; text-align: center; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header"><h1>New Tenant Request</h1></div>
        <div class="content">
            <h2>Hello Admin,</h2>
            <p>A new user has submitted a request for a tenant account. Please review the details below.</p>
            <table class="request-table">
                <tbody>
                    <tr><th>Name</th><td>{{ $tenantRequest->name }}</td></tr>
                    <tr><th>Email</th><td>{{ $tenantRequest->email }}</td></tr>
                    <tr><th>Phone</th><td>{{ $tenantRequest->phone }}</td></tr>
                    <tr><th>Package</th><td>{{ $tenantRequest->package->name }} ({{ $tenantRequest->package->currency }} {{ number_format($tenantRequest->package->price, 2) }})</td></tr>
                    <tr><th>Payment Status</th><td><strong>{{ ucfirst(str_replace('_', ' ', $tenantRequest->payment_status)) }}</strong></td></tr>
                </tbody>
            </table>
            <div class="contact-info">
                <h3>Action Required</h3>
                @if($tenantRequest->payment_status === 'paid')
                    <p>The payment was made by card and is automatically confirmed. Please proceed to the admin panel to approve the account.</p>
                @elseif($tenantRequest->payment_status === 'verification_pending')
                    <p>A bank transfer slip has been uploaded. Please log in to the admin panel to verify the payment before approving this request.</p>
                @else
                     <p>This request did not require upfront payment. Please proceed to the admin panel to approve or reject the account.</p>
                @endif
            </div>
        </div>
        <div class="footer">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</div>
    </div>
</body>
</html>