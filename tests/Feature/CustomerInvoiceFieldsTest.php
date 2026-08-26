<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerInvoiceFieldsTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(Admin $admin): array
    {
        return ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken];
    }

    public function test_customer_can_be_created_and_updated_with_zatca_fields(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $headers = $this->authHeaders($admin);

        $created = $this->withHeaders($headers)
            ->postJson('/api/customers', [
                'name' => 'Bit (MD/CEO: jakir)',
                'phone' => '0552856205',
                'building_no' => '7032',
                'street_name' => 'الخالدية 844',
                'district_name' => 'الخالدية',
                'city' => 'خميس مشيط',
                'postal_code' => '17731',
                'vat_number' => '314475678500003',
                'cr_number' => '7052932485',
                'cust_supp_id' => '481',
                'quotation_no' => 'QT-100',
            ])
            ->assertCreated()
            ->assertJsonPath('customer.name', 'Bit (MD/CEO: jakir)')
            ->assertJsonPath('customer.building_no', '7032')
            ->assertJsonPath('customer.cust_supp_id', '481')
            ->assertJsonPath('customer.quotation_no', 'QT-100')
            ->json('customer');

        $this->withHeaders($headers)
            ->putJson('/api/customers/'.$created['id'], [
                'name' => 'Bit Updated',
                'phone' => '0552856205',
                'building_no' => '8000',
                'street_name' => 'الخالدية 844',
                'district_name' => 'الخالدية',
                'city' => 'خميس مشيط',
                'postal_code' => '17731',
                'vat_number' => '314475678500003',
                'cr_number' => '7052932485',
                'cust_supp_id' => '481',
                'quotation_no' => 'QT-200',
            ])
            ->assertOk()
            ->assertJsonPath('customer.name', 'Bit Updated')
            ->assertJsonPath('customer.building_no', '8000')
            ->assertJsonPath('customer.quotation_no', 'QT-200');

        $this->assertDatabaseHas('customers', [
            'id' => $created['id'],
            'name' => 'Bit Updated',
            'building_no' => '8000',
            'quotation_no' => 'QT-200',
        ]);
    }

    public function test_invoice_stores_customer_snapshot_fields(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $customer = Customer::create([
            'name' => 'Bit (MD/CEO: jakir)',
            'phone' => '0552856205',
            'building_no' => '7032',
            'street_name' => 'الخالدية 844',
            'district_name' => 'الخالدية',
            'city' => 'خميس مشيط',
            'postal_code' => '17731',
            'vat_number' => '314475678500003',
            'cr_number' => '7052932485',
            'cust_supp_id' => '481',
            'quotation_no' => 'QT-100',
        ]);

        $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/invoices', [
                'invoice_number' => 'INV-TEST-FIELDS-01',
                'customer_name' => $customer->name,
                'customer_company' => 'Bit',
                'customer_phone' => $customer->phone,
                'customer_building_no' => $customer->building_no,
                'customer_street_name' => $customer->street_name,
                'customer_district_name' => $customer->district_name,
                'customer_city' => $customer->city,
                'customer_postal_code' => $customer->postal_code,
                'customer_vat_number' => $customer->vat_number,
                'customer_cr_number' => $customer->cr_number,
                'customer_cust_supp_id' => $customer->cust_supp_id,
                'customer_quotation_no' => 'QT-OVERRIDE',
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
            ])
            ->assertCreated()
            ->assertJsonPath('invoice.customer_name', 'Bit (MD/CEO: jakir)')
            ->assertJsonPath('invoice.customer_building_no', '7032')
            ->assertJsonPath('invoice.customer_city', 'خميس مشيط')
            ->assertJsonPath('invoice.customer_cust_supp_id', '481')
            ->assertJsonPath('invoice.customer_quotation_no', 'QT-OVERRIDE');
    }
}
