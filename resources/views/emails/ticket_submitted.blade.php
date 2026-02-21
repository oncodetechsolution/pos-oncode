<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Support Ticket</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol'; line-height: 1.6; color: #333; background-color: #f4f7f6; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background-color: #ffffff; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden; }
        .header { background-color: #0F4C81; color: #ffffff; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { padding: 30px; }
        .content h2 { color: #0F4C81; font-size: 20px; }
        .content p { margin-bottom: 15px; }
        .ticket-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .ticket-table th, .ticket-table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .ticket-table th { background-color: #f7f9fb; font-weight: 600; width: 120px; }
        .message-content { white-space: pre-wrap; font-family: inherit; }
        .footer { background-color: #f4f7f6; color: #888; text-align: center; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>New Support Ticket Received</h1>
        </div>
        <div class="content">
            <h2>Hello Admin,</h2>
            <p>A new support ticket has been submitted. Please find the details below.</p>

            <table class="ticket-table">
                <tbody>
                    <tr>
                        <th>From Tenant</th>
                        <td>{{ $tenant->name }} (ID: {{ $tenant->id }})</td>
                    </tr>
                    <tr>
                        <th>Subject</th>
                        <td>{{ $ticket->subject }}</td>
                    </tr>
                    <tr>
                        <th>Message</th>
                        <td class="message-content">{{ $ticket->message }}</td>
                    </tr>
                </tbody>
            </table>

            <p>Please log in to the Super Admin panel to view all support tickets and manage them accordingly.</p>
            
            <p>Best regards,<br>The {{ config('app.name') }} System</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </div>
    </div>
</body>
</html>