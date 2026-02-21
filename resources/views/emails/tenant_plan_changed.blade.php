<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Plan Updated</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f7f6; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e0e0e0; }
        .header { background-color: #0056D2; color: #ffffff; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { padding: 30px; }
        .content h2 { color: #0056D2; font-size: 20px; }
        .invoice-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .invoice-table th, .invoice-table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .invoice-table th { background-color: #f7f9fb; font-weight: 600; }
        .invoice-total { text-align: right; font-size: 18px; font-weight: bold; color: #00B388; }
        .change-summary { background-color: #e8f1fa; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .change-summary p { margin: 5px 0; }
        .contact-info { margin-top: 20px; }
        .footer { background-color: #f4f7f6; color: #888; text-align: center; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Subscription Update</h1>
        </div>
        <div class="content">
            <h2>Hello, {{ $tenant->name }}!</h2>
            <p>This email confirms that your subscription plan for {{ config('app.name') }} has been updated by the administrator.</p>

            <div class="change-summary">
                <p><strong>Previous Plan:</strong> {{ $oldPackageName }}</p>
                <p><strong>New Plan:</strong> {{ $newPackage->name }}</p>
            </div>

            <h3>Invoice for New Plan</h3>
            <p>Please find the invoice for your new plan below. Contact our administration to arrange payment and confirm your plan activation.</p>

            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>{{ $newPackage->name }} Plan</strong>
                            <br>
                            <small>({{ ucfirst($newPackage->type) }} Billing)</small>
                        </td>
                        <td>{{ $newPackage->currency }} {{ number_format($newPackage->price, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="invoice-total" colspan="2">Total Due: {{ $newPackage->currency }} {{ number_format($newPackage->price, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="contact-info">
                <h4>Payment & Support</h4>
                <p>To process your payment or for any questions, please contact us at:</p>
                <ul>
                    <li><strong>Email:</strong> {{ $adminContact['email'] }}</li>
                    @if(!empty($adminContact['phone']))
                        <li><strong>Phone:</strong> {{ $adminContact['phone'] }}</li>
                    @endif
                </ul>
            </div>
            
            <p>Thank you for being a valued customer!</p>
            <p>Best regards,<br>The {{ config('app.name') }} Team</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </div>
    </div>
</body>
</html>