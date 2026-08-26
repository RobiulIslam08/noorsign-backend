<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function index()
    {
        $invoices = Invoice::query()
            ->with('items')
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'invoices' => $invoices,
        ]);
    }

    public function show(string $invoice)
    {
        $record = Invoice::findByKey($invoice, $invoice);

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'invoice' => $record->load('items'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedPayload($request);

        $invoice = DB::transaction(function () use ($validated) {
            $invoice = Invoice::create($this->invoiceAttributes($validated, null, null));
            $invoice->items()->createMany($validated['items']);

            return $invoice->load('items');
        });

        return response()->json([
            'success' => true,
            'message' => 'Invoice saved successfully.',
            'invoice' => $invoice,
        ], 201);
    }

    public function update(Request $request, string $invoice)
    {
        $record = Invoice::findByKey($invoice, $request->input('invoice_number', $invoice));

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice not found.',
            ], 404);
        }

        if ($record->isCollectionDocument()) {
            return response()->json([
                'success' => false,
                'message' => 'Collection invoices cannot be edited.',
            ], 422);
        }

        $validated = $this->validatedPayload($request, $record->id);

        $updated = DB::transaction(function () use ($record, $validated) {
            $record->update($this->invoiceAttributes($validated, $record->invoice_number, $record));
            $record->items()->delete();
            $record->items()->createMany($validated['items']);

            return $record->fresh('items');
        });

        return response()->json([
            'success' => true,
            'message' => 'Invoice updated successfully.',
            'invoice' => $updated,
        ]);
    }

    private function validatedPayload(Request $request, ?int $ignoreId = null): array
    {
        $unique = Rule::unique('invoices', 'invoice_number');
        if ($ignoreId) {
            $unique = $unique->ignore($ignoreId);
        }

        return $request->validate([
            'invoice_number' => ['required', 'string', 'max:120', $unique],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_company' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:120'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_building_no' => ['nullable', 'string', 'max:80'],
            'customer_street_name' => ['nullable', 'string', 'max:255'],
            'customer_district_name' => ['nullable', 'string', 'max:255'],
            'customer_city' => ['nullable', 'string', 'max:120'],
            'customer_postal_code' => ['nullable', 'string', 'max:40'],
            'customer_vat_number' => ['nullable', 'string', 'max:120'],
            'customer_cr_number' => ['nullable', 'string', 'max:120'],
            'customer_cust_supp_id' => ['nullable', 'string', 'max:80'],
            'customer_quotation_no' => ['nullable', 'string', 'max:120'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', 'max:60'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'tax' => ['required', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['required', 'numeric', 'min:0'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'due_amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:20'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.product_name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.line_total' => ['required', 'numeric', 'min:0'],
        ]);
    }

    private function invoiceAttributes(array $validated, ?string $lockedNumber = null, ?Invoice $existing = null): array
    {
        $attributes = [
            'invoice_number' => $lockedNumber ?: $validated['invoice_number'],
            'customer_name' => $validated['customer_name'] ?? null,
            'customer_company' => $validated['customer_company'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'customer_email' => $validated['customer_email'] ?? null,
            'customer_vat_number' => $validated['customer_vat_number'] ?? null,
            'customer_cr_number' => $validated['customer_cr_number'] ?? null,
            'customer_address' => $validated['customer_address'] ?? null,
            'status' => $validated['status'],
            'invoice_date' => $validated['invoice_date'],
            'due_date' => $validated['due_date'] ?? null,
            'subtotal' => $validated['subtotal'],
            'tax' => $validated['tax'],
            'total' => $validated['total'],
            'discount_amount' => $validated['discount_amount'],
            'paid_amount' => $validated['paid_amount'],
            'due_amount' => $validated['due_amount'],
            'currency' => $validated['currency'],
        ];

        $snapshotColumns = [
            'customer_building_no',
            'customer_street_name',
            'customer_district_name',
            'customer_city',
            'customer_postal_code',
            'customer_cust_supp_id',
            'customer_quotation_no',
        ];

        foreach ($snapshotColumns as $column) {
            if (Schema::hasColumn('invoices', $column)) {
                $attributes[$column] = $validated[$column] ?? null;
            }
        }

        if (!$existing && Schema::hasColumn('invoices', 'document_type')) {
            $attributes['document_type'] = 'sale';
        }

        return $attributes;
    }
}
