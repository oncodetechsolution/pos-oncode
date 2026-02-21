<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileViewController extends Controller
{
    /**
     * Find and stream a payment slip file from private storage.
     *
     * @param Payment $payment The payment record injected by route model binding.
     * @return StreamedResponse|\Illuminate\Http\Response
     */
    public function showPaymentSlip(Payment $payment)
    {
        // 1. Check if a slip path is actually associated with the payment record.
        if (!$payment->payment_slip_path) {
            abort(404, 'No payment slip is associated with this record.');
        }

        // 2. Check if the file exists in the 'private' disk.
        if (!Storage::disk('private')->exists($payment->payment_slip_path)) {
            abort(404, 'Payment slip file not found.');
        }

        // 3. Stream the file directly to the browser.
        // Laravel automatically handles the correct Content-Type headers (for images/PDFs)
        // and ensures the file is not publicly accessible.
        return Storage::disk('private')->response($payment->payment_slip_path);
    }
}