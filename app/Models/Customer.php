<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'company',
        'phone',
        'email',
        'building_no',
        'street_name',
        'district_name',
        'city',
        'country',
        'postal_code',
        'address',
        'vat_number',
        'cr_number',
        'cust_supp_id',
        'quotation_no',
    ];
}
