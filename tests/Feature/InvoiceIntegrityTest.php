<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(Admin $admin): array
    {
        return ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken];
    }

    private function salePayload(array $overrides = []): array
    {
        return array_merge([
            'invoice_number' => 'INV-TEST-TAX-01',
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
        ], $overrides);
    }

    public function test_store_recalculates_and_snapshots_seller(): void
    {
        CompanySetting::create([
            'name' => 'Noor Sign',
            'name_ar' => 'نور ساين',
            'vat_number' => '314475678500003',
            'phone' => '0552856205',
        ]);
        $admin = Admin::factory()->staffManager()->create(['name' => 'Amina']);

        $invoice = $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/invoices', $this->salePayload())
            ->assertCreated()
            ->assertJsonPath('invoice.seller_name', 'Noor Sign')
            ->assertJsonPath('invoice.seller_vat_number', '314475678500003')
            ->assertJsonPath('invoice.created_by_name', 'Amina')
            ->json('invoice');

        $this->assertEquals(100, (float) $invoice['total']);
        $this->assertEquals(13.04, (float) $invoice['tax']);
    }

    public function test_store_rejects_tampered_totals(): void
    {
        $admin = Admin::factory()->staffManager()->create();

        $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/invoices', $this->salePayload([
                'total' => 1,
                'tax' => 0,
                'subtotal' => 1,
                'due_amount' => 1,
            ]))
            ->assertStatus(422);
    }

    public function test_paid_invoice_cannot_be_updated(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $headers = $this->authHeaders($admin);

        $created = $this->withHeaders($headers)
            ->postJson('/api/invoices', $this->salePayload([
                'invoice_number' => 'INV-TEST-PAID-01',
                'paid_amount' => 100,
                'due_amount' => 0,
                'status' => 'Paid',
            ]))
            ->assertCreated()
            ->json('invoice');

        $this->withHeaders($headers)
            ->putJson('/api/invoices/'.$created['id'], $this->salePayload([
                'invoice_number' => 'INV-TEST-PAID-01',
                'paid_amount' => 0,
                'due_amount' => 100,
                'status' => 'Pending',
            ]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Invoices with payments cannot be edited.');
    }

    public function test_customer_id_is_stored_on_invoice(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $customer = Customer::create(['name' => 'Bit', 'company' => 'Bit Co']);

        $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/invoices', $this->salePayload([
                'customer_id' => $customer->id,
            ]))
            ->assertCreated()
            ->assertJsonPath('invoice.customer_id', $customer->id);
    }

    public function test_invoice_index_paginates_when_page_is_requested(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)
            ->postJson('/api/invoices', $this->salePayload(['invoice_number' => 'INV-PAGE-01']))
            ->assertCreated();

        $this->withHeaders($headers)
            ->getJson('/api/invoices?page=1&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 1);
    }
}
