<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Receipt extends Model
{
    protected $primaryKey = 'receipt_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $keyType = 'string';

    protected $fillable = [
        'receipt_id',
        'payment_id',
        'receipt_number',
        'issue_date',
        'total_amount',
    ];

    protected $casts = [
        'issue_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->receipt_id)) {
                $model->receipt_id = Str::uuid();
            }
        });
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'payment_id');
    }

    // Returns the receipt for a verified payment, creating it the first time.
    // Viewing a receipt again always returns the same receipt number.
    public static function issueFor(Payment $payment): self
    {
        $existing = static::where('payment_id', $payment->payment_id)->first();
        if ($existing) {
            return $existing;
        }

        return static::create([
            'payment_id'     => $payment->payment_id,
            'receipt_number' => static::nextNumber(),
            'issue_date'     => now(),
            'total_amount'   => $payment->amount_paid,
        ]);
    }

    // Sequential per year: RCP-2026-00001, RCP-2026-00002, ...
    private static function nextNumber(): string
    {
        $year = now()->year;
        $count = static::where('receipt_number', 'like', "RCP-{$year}-%")->count();

        return sprintf('RCP-%d-%05d', $year, $count + 1);
    }

    // Everything the receipt screen needs, in one array
    public function toDisplayArray(): array
    {
        $payment = $this->payment()
            ->with(['billing.tenant', 'billing.stall', 'processedBy'])
            ->first();

        return [
            'receipt_number'   => $this->receipt_number,
            'issue_date'       => $this->issue_date?->format('M d, Y g:i A'),
            'tenant_name'      => $payment?->billing?->tenant?->full_name,
            'stall_number'     => $payment?->billing?->stall?->stall_number,
            'billing_period'   => $payment?->billing?->billing_period,
            'payment_method'   => $payment?->payment_method,
            'reference_number' => $payment?->reference_number,
            'payment_date'     => $payment?->payment_date
                ? Carbon::parse($payment->payment_date)->format('M d, Y')
                : null,
            'received_by'      => $payment?->processedBy?->username,
            'total_amount'     => $this->total_amount,
        ];
    }
}