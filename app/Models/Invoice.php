<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'customer_name',
        'customer_company',
        'customer_phone',
        'customer_email',
        'customer_building_no',
        'customer_street_name',
        'customer_district_name',
        'customer_city',
        'customer_postal_code',
        'customer_vat_number',
        'customer_cr_number',
        'customer_cust_supp_id',
        'customer_quotation_no',
        'customer_address',
        'status',
        'invoice_date',
        'due_date',
        'subtotal',
        'tax',
        'total',
        'discount_amount',
        'paid_amount',
        'due_amount',
        'currency',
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
        'reference_invoice_number',
        'document_type',
        'payment_method',
    ];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public static function findByKey(null|int|string $id, ?string $number = null): ?self
    {
        $candidates = [];

        if ($id !== null && $id !== '') {
            $candidates[] = trim((string) $id);
        }

        if ($number !== null && trim((string) $number) !== '') {
            $candidates[] = trim((string) $number);
        }

        foreach (array_values(array_unique($candidates)) as $candidate) {
            if (preg_match('/^\d+$/', $candidate)) {
                $match = static::query()->where('id', (int) $candidate)->first();
                if ($match) {
                    return $match;
                }
            }

            $match = static::query()
                ->where(function ($query) use ($candidate) {
                    $query->where('invoice_number', $candidate)
                        ->orWhereRaw('TRIM(invoice_number) = ?', [$candidate]);
                })
                ->first();

            if ($match) {
                return $match;
            }
        }

        return null;
    }

    public function isCollectionDocument(): bool
    {
        $type = strtolower((string) ($this->document_type ?? ''));
        $number = (string) $this->invoice_number;

        return $type === 'collection' || str_starts_with($number, 'INV-PAY-');
    }
}
