<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\ZatcaTaxEngine;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvoicePaymentController extends Controller
{
    public function store(Request $request, ?string $invoice = null)
    {
        $validated = $request->validate([
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'invoice_number' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', 'string', 'in:cash,mada,transfer'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoiceNumber = $invoice ?: ($validated['invoice_number'] ?? null);
        $record = Invoice::findByKey($validated['invoice_id'] ?? null, $invoiceNumber);

        if (! $record) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice not found. Open a saved invoice, then collect due.',
            ], 404);
        }

        if ($record->isCollectionDocument()) {
            return response()->json([
                'success' => false,
                'message' => 'Collection invoices cannot be paid again.',
            ], 422);
        }

        $cash = round((float) $validated['amount'], 2);
        $discount = round((float) ($validated['discount_amount'] ?? 0), 2);
        if ($cash <= 0 && $discount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Enter a pay amount or a discount.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($record, $cash, $discount, $validated) {
                $locked = Invoice::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

                return $this->applyPayment(
                    $locked,
                    $cash,
                    $discount,
                    $validated['method'] ?? 'cash',
                    $validated['note'] ?? null
                );
            });
        } catch (HttpResponseException $exception) {
            throw $exception;
        }

        return $this->paymentResponse($result);
    }

    public function storeCustomerDue(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', 'string', 'in:cash,mada,transfer'],
            'note' => ['nullable', 'string', 'max:1000'],
            'customer' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_key' => ['nullable', 'string', 'max:255'],
            'customer_company' => ['nullable', 'string', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:255'],
        ]);

        $cashRemaining = round((float) $validated['amount'], 2);
        $discountRemaining = round((float) ($validated['discount_amount'] ?? 0), 2);
        $method = $validated['method'] ?? 'cash';
        $note = $validated['note'] ?? null;

        if ($cashRemaining <= 0 && $discountRemaining <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Enter a pay amount or a discount.',
            ], 422);
        }

        $identifiers = array_filter([
            $validated['customer_id'] ?? null,
            $validated['customer_company'] ?? null,
            $validated['customer_name'] ?? null,
            $validated['customer'] ?? null,
            $validated['customer_key'] ?? null,
        ]);

        if (empty($identifiers)) {
            return response()->json([
                'success' => false,
                'message' => 'Customer is required.',
            ], 422);
        }

        $result = DB::transaction(function () use ($validated, $cashRemaining, $discountRemaining, $method, $note) {
            $invoices = $this->dueInvoicesForCustomer($validated);
            $receipts = [];
            $updated = [];
            $paymentInvoices = [];

            foreach ($invoices as $invoice) {
                if ($cashRemaining <= 0 && $discountRemaining <= 0) {
                    break;
                }

                $due = round((float) $invoice->due_amount, 2);
                if ($due <= 0) {
                    continue;
                }

                $discount = min($due, $discountRemaining);
                $cash = min(round($due - $discount, 2), $cashRemaining);
                if ($cash <= 0 && $discount <= 0) {
                    continue;
                }

                $payment = $this->applyPayment($invoice, $cash, $discount, $method, $note);
                $receipts[] = $payment['receipt'];
                $updated[] = $payment['source_invoice'];
                if (! empty($payment['payment_invoice'])) {
                    $paymentInvoices[] = $payment['payment_invoice'];
                    $updated[] = $payment['payment_invoice'];
                }
                $discountRemaining = round($discountRemaining - $discount, 2);
                $cashRemaining = round($cashRemaining - $cash, 2);
            }

            if (empty($receipts)) {
                $this->reject('No due invoices found for this customer.');
            }

            if ($cashRemaining > 0.009 || $discountRemaining > 0.009) {
                $this->reject('Payment or discount exceeds customer due.');
            }

            return [
                'receipts' => $receipts,
                'invoices' => $updated,
                'payment_invoices' => $paymentInvoices,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Payment collected successfully.',
            'receipt' => $result['receipts'][0],
            'receipts' => $result['receipts'],
            'payment_invoice' => $result['payment_invoices'][0] ?? null,
            'invoices' => $result['invoices'],
        ], 201);
    }

    public function show(string $receiptNumber)
    {
        if (! Schema::hasTable('invoice_payments')) {
            $invoice = Invoice::query()->where('invoice_number', $receiptNumber)->first();
            if ($invoice) {
                return response()->json([
                    'success' => true,
                    'invoice' => $invoice->load('items'),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Receipt store is not available.',
            ], 404);
        }

        $payment = InvoicePayment::query()
            ->with('invoice')
            ->where('receipt_number', $receiptNumber)
            ->firstOrFail();

        $source = $payment->invoice;

        return response()->json([
            'success' => true,
            'receipt' => [
                'id' => $payment->id,
                'receipt_number' => $payment->receipt_number,
                'invoice_number' => $source?->invoice_number,
                'payment_invoice_number' => $payment->receipt_number,
                'customer_name' => $source?->customer_name,
                'customer_company' => $source?->customer_company,
                'amount' => (float) $payment->amount,
                'discount_amount' => (float) ($payment->discount_amount ?? 0),
                'method' => $payment->method,
                'note' => $payment->note,
                'paid_at' => optional($payment->paid_at)->toIso8601String(),
                'remaining_due' => (float) ($source?->due_amount ?? 0),
                'invoice_status' => $source?->status,
                'currency' => $source?->currency,
            ],
        ]);
    }

    private function paymentResponse(array $result)
    {
        return response()->json([
            'success' => true,
            'message' => 'Payment collected successfully.',
            'receipt' => $result['receipt'],
            'receipts' => [$result['receipt']],
            'invoice' => $result['source_invoice'],
            'payment_invoice' => $result['payment_invoice'],
            'invoices' => array_values(array_filter([
                $result['source_invoice'],
                $result['payment_invoice'],
            ])),
        ], 201);
    }

    private function dueInvoicesForCustomer(array $validated)
    {
        $query = Invoice::query()
            ->where('due_amount', '>', 0)
            ->where('invoice_number', 'not like', 'INV-PAY-%');

        if (Schema::hasColumn('invoices', 'document_type')) {
            $query->where(function ($inner) {
                $inner->whereNull('document_type')
                    ->orWhere('document_type', '!=', 'collection');
            });
        }

        $customerId = $validated['customer_id'] ?? null;
        if ($customerId && Schema::hasColumn('invoices', 'customer_id')) {
            return $query
                ->where('customer_id', $customerId)
                ->orderBy('invoice_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
        }

        $company = strtolower(trim((string) ($validated['customer_company'] ?? '')));
        $name = strtolower(trim((string) ($validated['customer_name'] ?? '')));
        $customer = strtolower(trim((string) ($validated['customer'] ?? $validated['customer_key'] ?? '')));

        return $query
            ->where(function ($inner) use ($company, $name, $customer) {
                if ($company !== '' && $name !== '') {
                    $inner->whereRaw('LOWER(TRIM(customer_company)) = ?', [$company])
                        ->whereRaw('LOWER(TRIM(customer_name)) = ?', [$name]);

                    return;
                }

                if ($company !== '') {
                    $inner->whereRaw('LOWER(TRIM(customer_company)) = ?', [$company]);

                    return;
                }

                if ($name !== '') {
                    $inner->whereRaw('LOWER(TRIM(customer_name)) = ?', [$name]);

                    return;
                }

                if ($customer !== '') {
                    $inner->whereRaw('LOWER(TRIM(customer_company)) = ?', [$customer])
                        ->orWhereRaw('LOWER(TRIM(customer_name)) = ?', [$customer]);
                }
            })
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function applyPayment(Invoice $invoice, float $cash, float $discount, string $method, ?string $note): array
    {
        if ($invoice->isCollectionDocument()) {
            $this->reject('Collection invoices cannot be paid again.');
        }
        $due = round((float) $invoice->due_amount, 2);
        $cash = round(max(0, $cash), 2);
        $discount = round(max(0, $discount), 2);
        $settled = round($cash + $discount, 2);

        if ($settled <= 0) {
            $this->reject('Enter a pay amount or a discount.');
        }

        if ($settled > $due + 0.009) {
            $this->reject('Pay amount plus discount cannot exceed due.');
        }

        $paid = round((float) $invoice->paid_amount + $cash, 2);
        $remaining = round(max(0, $due - $settled), 2);
        $status = $remaining <= 0 ? 'Paid' : ($paid <= 0 ? 'Pending' : 'Due');

        $invoice->update([
            'paid_amount' => $paid,
            'due_amount' => $remaining,
            'status' => $status,
        ]);

        $sourceInvoice = $invoice->fresh('items');
        $paymentInvoice = $this->createPaymentInvoice($sourceInvoice, $cash, $discount, $due, $remaining, $method, $note);

        $receiptPayload = [
            'receipt_number' => $paymentInvoice->invoice_number,
            'invoice_number' => $sourceInvoice->invoice_number,
            'payment_invoice_number' => $paymentInvoice->invoice_number,
            'customer_name' => $sourceInvoice->customer_name,
            'customer_company' => $sourceInvoice->customer_company,
            'amount' => $cash,
            'discount_amount' => $discount,
            'method' => $method,
            'note' => $note,
            'paid_at' => now()->toIso8601String(),
            'remaining_due' => $remaining,
            'invoice_status' => $sourceInvoice->status,
            'currency' => $sourceInvoice->currency,
        ];

        if (Schema::hasTable('invoice_payments')) {
            $payload = [
                'invoice_id' => $invoice->id,
                'receipt_number' => $paymentInvoice->invoice_number,
                'amount' => $cash,
                'method' => $method,
                'note' => $note,
                'paid_at' => now(),
            ];
            if (Schema::hasColumn('invoice_payments', 'discount_amount')) {
                $payload['discount_amount'] = $discount;
            }
            InvoicePayment::create($payload);
        }

        return [
            'receipt' => $receiptPayload,
            'source_invoice' => $sourceInvoice,
            'payment_invoice' => $paymentInvoice->load('items'),
        ];
    }

    private function createPaymentInvoice(
        Invoice $source,
        float $cash,
        float $discount,
        float $originalDue,
        float $remainingDue,
        string $method,
        ?string $note
    ): Invoice {
        $regular = round($cash + $discount, 2);
        $breakdown = ZatcaTaxEngine::calculate($regular, $discount, $cash, $source->currency ?: 'SAR');
        $status = $breakdown['due_amount'] <= 0 ? 'Paid' : ZatcaTaxEngine::statusLabel($breakdown['status']);

        $attributes = [
            'invoice_number' => $this->nextPaymentInvoiceNumber(),
            'customer_id' => $source->customer_id,
            'customer_name' => $source->customer_name,
            'customer_company' => $source->customer_company,
            'customer_phone' => $source->customer_phone,
            'customer_email' => $source->customer_email,
            'customer_vat_number' => $source->customer_vat_number,
            'customer_cr_number' => $source->customer_cr_number,
            'customer_address' => $source->customer_address,
            'status' => $status,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'subtotal' => $breakdown['subtotal_exclusive_vat'],
            'tax' => $breakdown['vat_amount'],
            'total' => $breakdown['total_payable'],
            'discount_amount' => $breakdown['discount_amount'],
            'paid_amount' => $breakdown['paid_amount'],
            'due_amount' => $breakdown['due_amount'],
            'currency' => $source->currency ?: 'SAR',
        ];

        $snapshotColumns = [
            'customer_building_no',
            'customer_street_name',
            'customer_district_name',
            'customer_city',
            'customer_postal_code',
            'customer_cust_supp_id',
            'customer_quotation_no',
            'seller_name',
            'seller_name_ar',
            'seller_vat_number',
            'seller_cr_number',
            'seller_phone',
            'seller_email',
            'seller_website',
            'seller_address',
            'seller_building_no',
            'seller_street_name',
            'seller_district_name',
            'seller_city',
            'seller_zip_code',
            'created_by_name',
        ];

        foreach ($snapshotColumns as $column) {
            if (Schema::hasColumn('invoices', $column)) {
                $attributes[$column] = $source->{$column};
            }
        }

        if (Schema::hasColumn('invoices', 'reference_invoice_number')) {
            $attributes['reference_invoice_number'] = $source->invoice_number;
        }
        if (Schema::hasColumn('invoices', 'document_type')) {
            $attributes['document_type'] = 'collection';
        }
        if (Schema::hasColumn('invoices', 'payment_method')) {
            $attributes['payment_method'] = $method;
        }

        $paymentInvoice = Invoice::create($attributes);
        $methodLabel = strtoupper($method);
        $detail = "Original invoice {$source->invoice_number} | Original due {$originalDue} | Pay {$cash} | Discount {$discount} | Remaining {$remainingDue} | {$methodLabel}";
        if ($note) {
            $detail .= ' | '.$note;
        }
        if (strlen($detail) > 250) {
            $detail = substr($detail, 0, 247).'...';
        }

        $lineAmount = $breakdown['total_payable'];
        $paymentInvoice->items()->createMany([
            [
                'product_name' => "Due settlement for invoice {$source->invoice_number}",
                'quantity' => 1,
                'unit_price' => $lineAmount,
                'line_total' => $lineAmount,
            ],
            [
                'product_name' => $detail,
                'quantity' => 1,
                'unit_price' => 0,
                'line_total' => 0,
            ],
        ]);

        return $paymentInvoice;
    }

    private function nextPaymentInvoiceNumber(): string
    {
        do {
            $number = 'INV-PAY-'.now()->format('YmdHis').random_int(10, 99);
        } while (Invoice::where('invoice_number', $number)->exists());

        return $number;
    }

    private function reject(string $message, int $status = 422): never
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => $message,
        ], $status));
    }
}
