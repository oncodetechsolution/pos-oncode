<!DOCTYPE html>
<html>
<head>
    <title>Your Password Reset OTP</title>
</head>
<body>
    <h2>Password Reset Request</h2>
    <p>You are receiving this email because we received a password reset request for your account.</p>
    <p>Your One-Time Password (OTP) is:</p>
    <h1 style="font-size: 24px; letter-spacing: 2px; color: #333;">{{ $otp }}</h1>
    <p>This OTP will expire in a few minutes. If you did not request a password reset, no further action is required.</p>
    <br>
    <p>Regards,<br>{{ config('app.name') }}</p>
</body>
</html>