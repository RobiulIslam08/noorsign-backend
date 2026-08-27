<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(Admin $admin): array
    {
        return ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken];
    }

    private function createDueInvoice(array $headers, array $overrides = []): array
    {
        return $this->withHeaders($headers)
            ->postJson('/api/invoices', array_merge([
                'invoice_number' => 'INV-DUE-01',
                'customer_name' => 'Bit',
                'customer_company' => 'Bit Co',
                'status' => 'Pending',
                'invoice_date' => '2026-08-26',
                'subtotal' => 86.96,
                'tax' => 13.04,
                'total' => 100,
                'discount_amount' => 0,
                'paid_amount' => 0,
                'due_amount' => 100,
                'currency' => 'SAR',
                'items' => [
                    [
                        'product_name' => 'LED Smart',
                        'quantity' => 1,
                        'unit_price' => 100,
                        'line_total' => 100,
                    ],
                ],
            ], $overrides))
            ->assertCreated()
            ->json('invoice');
    }

    public function test_payment_creates_matching_collection_line_and_receipt(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $headers = $this->authHeaders($admin);
        $invoice = $this->createDueInvoice($headers);

        $response = $this->withHeaders($headers)
            ->postJson('/api/invoice-payments', [
                'invoice_id' => $invoice['id'],
                'amount' => 80,
                'discount_amount' => 20,
                'method' => 'cash',
            ])
            ->assertCreated();

        $paymentInvoice = $response->json('payment_invoice');
        $this->assertEquals((float) $paymentInvoice['total'], (float) $paymentInvoice['items'][0]['line_total']);
        $this->assertEquals(80, (float) $paymentInvoice['total']);

        $receiptNumber = $response->json('receipt.receipt_number');
        $receipt = $this->withHeaders($headers)
            ->getJson('/api/payments/'.$receiptNumber)
            ->assertOk()
            ->assertJsonPath('receipt.customer_name', 'Bit')
            ->assertJsonPath('receipt.invoice_number', 'INV-DUE-01')
            ->json('receipt');

        $this->assertEquals(0, (float) $receipt['remaining_due']);
        $this->assertEquals(20, (float) $receipt['discount_amount']);
    }

    public function test_overpay_is_rejected(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $headers = $this->authHeaders($admin);
        $invoice = $this->createDueInvoice($headers, ['invoice_number' => 'INV-DUE-02']);

        $this->withHeaders($headers)
            ->postJson('/api/invoice-payments', [
                'invoice_id' => $invoice['id'],
                'amount' => 120,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_customer_due_matches_by_customer_id(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $headers = $this->authHeaders($admin);
        $customer = Customer::create(['name' => 'Bit', 'company' => 'Bit Co']);
        $this->createDueInvoice($headers, [
            'invoice_number' => 'INV-DUE-03',
            'customer_id' => $customer->id,
        ]);

        $this->withHeaders($headers)
            ->postJson('/api/customers/due-payments', [
                'customer_id' => $customer->id,
                'amount' => 100,
                'method' => 'cash',
            ])
            ->assertCreated();

        $this->assertEquals(0, (float) Invoice::query()->where('invoice_number', 'INV-DUE-03')->value('due_amount'));
    }
}
