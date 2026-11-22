<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SimulatedPayment extends Model
{
    public const METHODS = [
        'QRIS' => 'QRIS',
        'VIRTUAL_ACCOUNT' => 'Virtual account',
        'CARD' => 'Card',
        'CRYPTO' => 'Crypto',
    ];

    protected $guarded = ['id'];
}
