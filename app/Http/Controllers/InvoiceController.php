<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Services\ZatcaTaxEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::query()
            ->with('items')
            ->latest('id');

        if ($request->has('page')) {
            $perPage = min(100, max(1, (int) $request->integer('per_page', 50)));
            $page = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'invoices' => $page->items(),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'invoices' => $query->get(),
        ]);
    }

    public function show(string $invoice)
    {
        $record = Invoice::findByKey($invoice, $invoice);

        if (! $record) {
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
        $totals = $this->serverTotals($validated);
        $this->assertClientTotalsMatch($validated, $totals);

        $invoice = DB::transaction(function () use ($request, $validated, $totals) {
            $invoice = Invoice::create($this->invoiceAttributes($request, $validated, $totals, null, null));
            $invoice->items()->createMany($this->normalizedItems($validated['items']));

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

        if (! $record) {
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

        if ($this->hasPaymentState($record)) {
            return response()->json([
                'success' => false,
                'message' => 'Invoices with payments cannot be edited.',
            ], 422);
        }

        $validated = $this->validatedPayload($request, $record->id);
        $totals = $this->serverTotals($validated);
        $this->assertClientTotalsMatch($validated, $totals);

        $updated = DB::transaction(function () use ($request, $record, $validated, $totals) {
            $record->update($this->invoiceAttributes($request, $validated, $totals, $record->invoice_number, $record));
            $record->items()->delete();
            $record->items()->createMany($this->normalizedItems($validated['items']));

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
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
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

    private function serverTotals(array $validated): array
    {
        $regular = 0;
        foreach ($validated['items'] as $item) {
            $regular += ((float) $item['quantity']) * ((float) $item['unit_price']);
        }

        return ZatcaTaxEngine::calculate(
            $regular,
            $validated['discount_amount'] ?? 0,
            $validated['paid_amount'] ?? 0,
            $validated['currency'] ?? 'SAR'
        );
    }

    private function assertClientTotalsMatch(array $validated, array $totals): void
    {
        $pairs = [
            'subtotal' => $totals['subtotal_exclusive_vat'],
            'tax' => $totals['vat_amount'],
            'total' => $totals['total_payable'],
            'discount_amount' => $totals['discount_amount'],
            'paid_amount' => $totals['paid_amount'],
            'due_amount' => $totals['due_amount'],
        ];

        foreach ($pairs as $field => $expected) {
            if (abs(((float) $validated[$field]) - $expected) > 0.05) {
                throw ValidationException::withMessages([
                    $field => "The {$field} does not match the server tax calculation.",
                ]);
            }
        }
    }

    private function invoiceAttributes(
        Request $request,
        array $validated,
        array $totals,
        ?string $lockedNumber,
        ?Invoice $existing
    ): array {
        $number = $lockedNumber ?: $this->uniqueInvoiceNumber($validated['invoice_number']);

        $attributes = [
            'invoice_number' => $number,
            'customer_name' => $validated['customer_name'] ?? null,
            'customer_company' => $validated['customer_company'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'customer_email' => $validated['customer_email'] ?? null,
            'customer_vat_number' => $validated['customer_vat_number'] ?? null,
            'customer_cr_number' => $validated['customer_cr_number'] ?? null,
            'customer_address' => $validated['customer_address'] ?? null,
            'status' => ZatcaTaxEngine::statusLabel($totals['status']),
            'invoice_date' => $validated['invoice_date'],
            'due_date' => $validated['due_date'] ?? null,
            'subtotal' => $totals['subtotal_exclusive_vat'],
            'tax' => $totals['vat_amount'],
            'total' => $totals['total_payable'],
            'discount_amount' => $totals['discount_amount'],
            'paid_amount' => $totals['paid_amount'],
            'due_amount' => $totals['due_amount'],
            'currency' => $validated['currency'],
        ];

        $snapshotColumns = [
            'customer_id',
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

        if (! $existing && Schema::hasColumn('invoices', 'document_type')) {
            $attributes['document_type'] = 'sale';
        }

        if (! $existing) {
            $attributes = array_merge($attributes, $this->sellerSnapshot($request));
        }

        return $attributes;
    }

    private function sellerSnapshot(Request $request): array
    {
        $company = CompanySetting::query()->first();
        $adminName = $request->user()?->name;

        $map = [
            'seller_name' => $company?->name,
            'seller_name_ar' => $company?->name_ar,
            'seller_vat_number' => $company?->vat_number,
            'seller_cr_number' => $company?->cr_number,
            'seller_phone' => $company?->phone,
            'seller_email' => $company?->email,
            'seller_website' => $company?->website,
            'seller_address' => $company?->address,
            'seller_building_no' => $company?->building_no,
            'seller_street_name' => $company?->street_name,
            'seller_district_name' => $company?->district_name,
            'seller_city' => $company?->city,
            'seller_zip_code' => $company?->zip_code,
            'created_by_name' => $adminName,
        ];

        return array_filter(
            $map,
            fn (string $column) => Schema::hasColumn('invoices', $column),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function normalizedItems(array $items): array
    {
        return array_map(function (array $item) {
            $quantity = (float) $item['quantity'];
            $unitPrice = (float) $item['unit_price'];

            return [
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['product_name'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => ZatcaTaxEngine::roundMoney($quantity * $unitPrice),
            ];
        }, $items);
    }

    private function uniqueInvoiceNumber(string $requested): string
    {
        $requested = trim($requested);
        if ($requested !== '' && ! Invoice::query()->where('invoice_number', $requested)->exists()) {
            return $requested;
        }

        do {
            $number = 'INV-'.now()->format('YmdHis').random_int(100, 999);
        } while (Invoice::query()->where('invoice_number', $number)->exists());

        return $number;
    }

    private function hasPaymentState(Invoice $invoice): bool
    {
        if ((float) $invoice->paid_amount > 0.009) {
            return true;
        }

        if (Schema::hasTable('invoice_payments') && $invoice->payments()->exists()) {
            return true;
        }

        return false;
    }
}
