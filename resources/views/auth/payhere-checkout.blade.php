<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting to Payment Gateway...</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background-color: #f4f4f4; text-align: center; }
        .container { padding: 20px; }
        .loader { border: 4px solid #f3f3f3; border-radius: 50%; border-top: 4px solid #3498db; width: 40px; height: 40px; animation: spin 2s linear infinite; margin: 0 auto 20px; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body onload="document.getElementById('payhere-form').submit();">
    <div class="container">
        <div class="loader"></div>
        <h1>Redirecting to Secure Payment</h1>
        <p>Please wait, you are being redirected to our secure payment partner.</p>
        <p>If you are not redirected automatically, please click the button below.</p>

        {{-- This form will be submitted automatically on page load --}}
        <form method="post" action="https://sandbox.payhere.lk/pay/checkout" id="payhere-form">
            @foreach($paymentData as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <input type="submit" value="Click Here to Pay" style="display: none;">
        </form>
    </div>
</body>
</html>