<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Support Ticket Closed</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f7f6; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background-color: #ffffff; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden; }
        .header { background-color: #00B388; color: #ffffff; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { padding: 30px; }
        .content h2 { color: #0F4C81; font-size: 20px; }
        .ticket-summary { background-color: #f7f9fb; border: 1px solid #e0e0e0; border-radius: 5px; padding: 20px; margin: 20px 0; }
        .ticket-summary p { margin: 0 0 10px 0; }
        .footer { background-color: #f4f7f6; color: #888; text-align: center; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header"><h1>Your Ticket is Closed</h1></div>
        <div class="content">
            <h2>Hello {{ $tenant->name }},</h2>
            <p>This is a notification to let you know that your support ticket regarding the subject below has been marked as resolved and closed by our team.</p>
            <div class="ticket-summary">
                <p><strong>Ticket ID:</strong> #{{ $ticket->id }}</p>
                <p><strong>Subject:</strong> {{ $ticket->subject }}</p>
            </div>
            <p>If you feel the issue has not been resolved, or if you have any other questions, please feel free to submit a new ticket from your dashboard.</p>
            <p>Thank you for using our service!</p>
            <p>Best regards,<br>The {{ config('app.name') }} Team</p>
        </div>
        <div class="footer">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</div>
    </div>
</body>
</html>