<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Subscription Invoice</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol'; line-height: 1.6; color: #333; background-color: #f4f7f6; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background-color: #ffffff; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden; }
        .header { background-color: #0F4C81; color: #ffffff; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { padding: 30px; }
        .content h2 { color: #0F4C81; font-size: 20px; }
        .content p { margin-bottom: 15px; }
        .invoice-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .invoice-table th, .invoice-table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .invoice-table th { background-color: #f7f9fb; font-weight: 600; }
        .invoice-total { text-align: right; font-size: 18px; font-weight: bold; color: #00B388; }
        .contact-info { background-color: #e8f1fa; padding: 20px; border-radius: 5px; margin-top: 20px; }
        .contact-info h3 { margin-top: 0; color: #0F4C81; }
        .footer { background-color: #f4f7f6; color: #888; text-align: center; padding: 20px; font-size: 12px; }
    </style>
    
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Subscription Renewal Invoice</h1>
        </div>
        <div class="content">
            <h2>Hello, {{ $tenant->name }}!</h2>
            <p>This is your invoice for the upcoming renewal of your subscription with {{ config('app.name') }}.</p>
            
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>{{ $package->name }} Plan</strong> ({{ ucfirst($package->type) }})</td>
                        <td>{{ $package->currency }} {{ number_format($package->price, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="invoice-total" colspan="2">Total Due: <strong>{{ $package->currency }} {{ number_format($package->price, 2) }}</strong></td>
                    </tr>
                    
            </table>

            <div class="contact-info">
                <h3>Payment Information</h3>
                <p>To ensure uninterrupted service, please contact us to process your payment before your subscription expires on {{ $tenant->subscription_expires_at->format('F j, Y') }}.</p>
                {{-- (Admin contact details) --}}
                <ul>
                    <li><strong>Email:</strong> {{ $adminContact['email'] }}</li>
                    @if(!empty($adminContact['phone']))
                        <li><strong>Phone:</strong> {{ $adminContact['phone'] }}</li>
                    @endif
                </ul>
                <p>If the due is not cleared within the period your account will be suspended.</p>

            </div>
            <p>We look forward to having you on board!</p>
            <p>Best regards,<br>The {{ config('app.name') }} Team</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </div>
    </div>
</body>
</html>