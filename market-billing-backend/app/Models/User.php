<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $primaryKey = 'user_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'role_id',
        'tenant_id',
        'username',
        'password_hash',
        'email',
        'is_approved',
        'status',
        'created_by',
    ];

    // Never include the password hash in API responses
    protected $hidden = ['password_hash'];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->user_id)) {
                $model->user_id = Str::uuid();
            }
        });
    }

    // Our password column is password_hash, not Laravel's default "password"
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }
    
    // The Admin who created this account
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }
}