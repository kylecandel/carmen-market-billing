<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantNotification extends Model
{
    protected $table = 'tenant_notifications';
    protected $primaryKey = 'notification_id';
    public $timestamps = false;

    protected $fillable = ['tenant_id', 'billing_id', 'type', 'title', 'message', 'read_at'];

    public function billing()
    {
        return $this->belongsTo(Billing::class, 'billing_id', 'billing_id');
    }
}