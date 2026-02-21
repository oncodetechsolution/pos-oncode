<!DOCTYPE html>
<html>
<head>
    <title>Your New Temporary Password</title>
</head>
<body>
    <h2>Your Password Has Been Reset</h2>
    <p>Your password has been successfully reset. Here is your new temporary password:</p>
    <h3 style="background-color: #f0f0f0; padding: 10px; border: 1px solid #ddd; font-family: monospace;">{{ $newPassword }}</h3>
    <p>For your security, you will be required to change this password immediately after logging in.</p>
    <p>You can log in here: <a href="{{ route('login') }}">{{ route('login') }}</a></p>
    <br>
    <p>Regards,<br>{{ config('app.name') }}</p>
</body>
</html>