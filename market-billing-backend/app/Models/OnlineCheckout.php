<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A PayMongo checkout page opened for a billing. Becomes Paid once PayMongo confirms it.
class OnlineCheckout extends Model
{
    protected $primaryKey = 'checkout_session_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $keyType = 'string';

    protected $fillable = [
        'checkout_session_id',
        'billing_id',
        'tenant_id',
        'amount',
        'status',
        'payment_id',
    ];

    public function billing()
    {
        return $this->belongsTo(Billing::class, 'billing_id', 'billing_id');
    }
}