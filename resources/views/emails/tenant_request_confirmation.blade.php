<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Request Confirmation</title>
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
        .contact-info { background-color: #e8f1fa; padding: 20px; border-radius: 5px; margin-top: 20px; }
        .contact-info h3 { margin-top: 0; color: #0F4C81; }
        .footer { background-color: #f4f7f6; color: #888; text-align: center; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header"><h1>Your Request is Received!</h1></div>
        <div class="content">
            <h2>Hello, {{ $tenantRequest->name }}!</h2>
            <p>We have successfully received your request. Your details are summarized below.</p>
            <table class="invoice-table">
                <tbody>
                    <tr>
                        <td><strong>Plan:</strong> {{ $package->name }}</td>
                        <td>{{ $package->currency }} {{ number_format($package->price, 2) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Payment Status:</strong></td>
                        <td>
                            @if($tenantRequest->payment_status === 'paid')
                                <strong style="color: #28a745;">Paid Successfully</strong>
                            @elseif($tenantRequest->payment_status === 'verification_pending')
                                <strong style="color: #ffc107;">Pending Verification</strong>
                            @else
                                <strong style="color: #6c757d;">Not Required</strong>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="contact-info">
                <h3>What's Next?</h3>
                @if($tenantRequest->payment_status === 'paid')
                    <p>Your payment has been confirmed! We are now processing your account. You will receive another email with your login credentials shortly once it's approved by our team.</p>
                @elseif($tenantRequest->payment_status === 'verification_pending')
                    <p>We have received your payment slip and will verify it within the next 24 hours. Once verified and approved, we will send your login credentials.</p>
                @else
                    <p>Your request has been sent to our team for approval. You will receive another email with your login credentials shortly once your account is created.</p>
                @endif
            </div>
            <p>Thank you for choosing us!</p>
        </div>
        <div class="footer">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</div>
    </div>
</body>
</html>