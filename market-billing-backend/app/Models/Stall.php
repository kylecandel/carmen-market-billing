<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stall extends Model
{
    protected $primaryKey = 'stall_id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'section_id',
        'stall_number',
        'location',
        'area_sqm',
        'rental_rate',
        'status',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function section()
    {
        return $this->belongsTo(MarketSection::class, 'section_id', 'section_id');
    }

    // Monthly rent = floor area × the section's rate per sq.m
    public static function computeRent(float $areaSqm, float $ratePerSqm): float
    {
        return round($areaSqm * $ratePerSqm, 2);
    }
}