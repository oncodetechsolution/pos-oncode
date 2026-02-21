<?php

namespace App\Traits;

use App\Models\PaymentRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait RecordsPayments
{
    /**
     * Records an income or expense payment based on form summary data.
     *
     * @param string $type 'income' or 'expense'
     * @param Request $request The incoming HTTP request containing summary data.
     * @param Model $sourceModel The Invoice or Order model that triggered this payment.
     * @param string $partyName The name of the Customer or Supplier.
     */
   
    protected function recordPayment(string $type, Request $request, Model $sourceModel, string $partyName)
    {
        $isCashTransaction = (strtolower($partyName) === 'cash');
        $subtotal = floatval($request->input('summary_subtotal', 0));
        $cashPaid = floatval($request->input('summary_cash', 0));

        if ($isCashTransaction) {
            // BUG FIX #1: For "Cash" customers, if no cash is entered, assume it's fully paid.
            if ($cashPaid <= 0) {
                $cashPaid = $subtotal;
            }
            // ✅ BUG FIX: If cash paid is more than subtotal, only record the subtotal as paid.
            // This ensures the paid amount for this transaction is capped at the subtotal.
            $amountToRecordForThisTransaction = ($cashPaid > $subtotal) ? $subtotal : $cashPaid;
            // ✅ NEW: Calculate the due amount for this specific transaction.
            $dueAmountForThisTransaction = $subtotal - $amountToRecordForThisTransaction;

            // REQUIREMENT #2: Aggregate all cash transactions into a single record per tenant/type.
            $description = ($type === 'income') ? 'Cash Sale' : 'Cash Purchase';
            $tenantId = auth()->user()->tenant_id;

            // Find the single aggregate record for this tenant and type, or create it if it's the first time.
            $cashRecord = PaymentRecord::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'type' => $type,
                    'description' => $description
                ],
                [ // These are default values used ONLY on creation (the very first time).
                    'payment_date' => now()->toDateString(),
                    'subtotal' => 0,
                    'paid_amount' => 0,
                    'due_amount' => 0, // Due is always 0 for an aggregate cash pool.
                    'reference_id' => null,
                    'source_id' => null,
                    'source_type' => null,
                ]
            );

            // Atomically increment the values to avoid race conditions.
            // This is safer than fetching, calculating in PHP, and then saving.
            $cashRecord->increment('subtotal', $subtotal);
            // $cashRecord->increment('paid_amount', $cashPaid);
            $cashRecord->increment('paid_amount', $amountToRecordForThisTransaction); 
            // ✅ NEW: Increment the aggregate due amount.
            $cashRecord->increment('due_amount', $dueAmountForThisTransaction);

            // Also update the payment date to reflect the last transaction time.
            $cashRecord->payment_date = now()->toDateString();
            $cashRecord->save();

        } else {
            // This is the ORIGINAL logic for named customers/suppliers. It remains unchanged.
            // For a named customer, if no cash is paid, we don't create a payment record.
            // REMOVED: The early exit for zero-cash payments.
            // The code will now proceed even if $cashPaid is 0.
            // if ($cashPaid <= 0) {
            //     return;
            // }

            // Determine the actual amount paid and the due amount for this specific invoice.
            $amountToRecord = $cashPaid;
            if ($cashPaid > $subtotal) {
                $amountToRecord = $subtotal;
            }
            $dueAmount = $subtotal - $amountToRecord;

            // Prepare data for the individual payment record.
            $paymentData = [
                'type' => $type,
                'payment_date' => now()->toDateString(),
                'subtotal' => $subtotal,
                'paid_amount' => $amountToRecord,
                'due_amount' => $dueAmount,
                'description' => $partyName,
                'reference_id' => $sourceModel->invoice_id ?? $sourceModel->order_id,
                'source_id' => $sourceModel->id,
                'source_type' => get_class($sourceModel),
            ];
            
            // Create a new, separate record for this transaction.
            PaymentRecord::create($paymentData);
        }
    }
}