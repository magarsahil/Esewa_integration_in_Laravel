<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'product_name',
    'subtotal',
    'total',
    'transaction_uuid',
    'transaction_code',
    'payment_method',
    'payment_status',
])]
class Order extends Model
{
    //
}
