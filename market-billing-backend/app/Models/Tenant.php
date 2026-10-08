<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tenant extends Model
{
    protected $primaryKey = 'tenant_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $keyType = 'string';

    protected $fillable = [
        'tenant_id',
        'full_name',
        'address',
        'contact_number',
        'email',
        'date_registered',
        'status',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->tenant_id)) {
                $model->tenant_id = Str::uuid();
            }
        });
    }

    public function stalls()
    {
        return $this->hasMany(Stall::class, 'tenant_id', 'tenant_id');
    }

    public function billings()
    {
        return $this->hasMany(Billing::class, 'tenant_id', 'tenant_id');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'tenant_id', 'tenant_id');
    }
}