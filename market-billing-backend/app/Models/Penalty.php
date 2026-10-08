<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penalty extends Model
{
    protected $primaryKey = 'penalty_id';
    public $timestamps = false;

    protected $fillable = ['billing_id', 'days_late', 'penalty_amount', 'status'];

    public function billing()
    {
        return $this->belongsTo(Billing::class, 'billing_id', 'billing_id');
    }
}