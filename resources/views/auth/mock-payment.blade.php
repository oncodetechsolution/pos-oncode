<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mock Payment Gateway</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background-color: #f7f9fb; margin: 0; }
        .container { background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); text-align: center; max-width: 400px; }
        h1 { color: #2E2E2E; }
        p { color: #6c757d; }
        .price { font-size: 2rem; font-weight: 700; color: #0056D2; margin: 20px 0; }
        .actions { display: flex; flex-direction: column; gap: 15px; margin-top: 30px; }
        .btn { padding: 12px 25px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-decoration: none; display: block; }
        .btn-success { background-color: #28a745; color: #fff; }
        .btn-danger { background-color: #dc3545; color: #fff; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Mock Payment Gateway</h1>
        <p>You are paying for the <strong>{{ $plan->name }}</strong> plan.</p>
        <div class="price">{{ $plan->currency }} {{ number_format($plan->price, 2) }}</div>
        <p>Please simulate the payment outcome:</p>
        <div class="actions">
            <a href="{{ route('register.payment.success') }}" class="btn btn-success">Simulate Successful Payment</a>
            <a href="{{ route('register.payment.cancel') }}" class="btn btn-danger">Simulate Failed/Cancelled Payment</a>
        </div>
    </div>
</body>
</html>