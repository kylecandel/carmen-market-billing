<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketSection extends Model
{
    protected $table = 'market_sections';
    protected $primaryKey = 'section_id';
    public $timestamps = false;

    protected $fillable = ['name', 'rate_per_sqm', 'description'];

    public function stalls()
    {
        return $this->hasMany(Stall::class, 'section_id', 'section_id');
    }
}