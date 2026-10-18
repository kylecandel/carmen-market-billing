<?php

namespace App\Models;

use App\Services\MonthlyBillingGenerator;
use App\Services\TenantNotifier;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Billing extends Model
{
    protected $primaryKey = 'billing_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $keyType = 'string';

    protected $fillable = [
        'billing_id',
        'tenant_id',
        'stall_id',
        'billing_period',
        'amount_due',
        'penalty_amount',
        'due_date',
        'generated_date',
        'status',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->billing_id)) {
                $model->billing_id = Str::uuid();
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'tenant_id');
    }

    public function stall()
    {
        return $this->belongsTo(Stall::class, 'stall_id', 'stall_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'billing_id', 'billing_id');
    }

    public function penalty()
    {
        return $this->hasOne(Penalty::class, 'billing_id', 'billing_id');
    }

    public function notifications()
    {
        return $this->hasMany(TenantNotification::class, 'billing_id', 'billing_id');
    }

    // Everything the system does on its own: this month's bills, the overdue check,
    // and reminders for bills due soon
    public static function runAutomation(): void
    {
        MonthlyBillingGenerator::ensureCurrentMonth();
        static::markOverdue();
        TenantNotifier::sendDueReminders();
    }

    // Marks pending billings past their due date as Overdue, applies the penalty rate
    // from Settings, records each penalty, and notifies the tenant.
    // Skips billings whose payment was submitted on or before the due date
    // and is still waiting for verification.
    public static function markOverdue(): int
    {
        $rate = max(0, min(100, (float) Setting::read('penalty_rate'))) / 100;

        $ids = static::where('status', 'Pending')
            ->whereDate('due_date', '<', Carbon::today())
            ->whereDoesntHave('payments', function ($q) {
                $q->where('status', 'Pending')
                  ->whereRaw('DATE(payments.payment_date) <= billings.due_date');
            })
            ->pluck('billing_id');

        if ($ids->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($ids, $rate) {
            static::whereIn('billing_id', $ids)->update([
                'status'         => 'Overdue',
                'penalty_amount' => DB::raw('ROUND(amount_due * ' . sprintf('%.4F', $rate) . ', 2)'),
            ]);

            $today = Carbon::today();

            static::with('stall')->whereIn('billing_id', $ids)->get()->each(function ($billing) use ($today) {
                Penalty::updateOrCreate(
                    ['billing_id' => $billing->billing_id],
                    [
                        'penalty_amount' => $billing->penalty_amount,
                        'days_late'      => static::daysLate($billing->due_date, $today),
                        'status'         => 'Unpaid',
                    ]
                );

                TenantNotifier::billOverdue($billing);
            });
        });

        return $ids->count();
    }

    // Recalculates this billing's status from its payments, then updates its penalty record.
    // Call this after any payment is created, verified, rejected, or deleted.
    public function syncStatus(): void
    {
        if ($this->payments()->where('status', 'Verified')->exists()) {
            $wasPaid = $this->status === 'Paid';
            $this->update(['status' => 'Paid']);

            if (!$wasPaid) {
                TenantNotifier::billPaid($this);
            }
        } else {
            if ($this->status === 'Paid') {
                // Its verified payment was rejected, so it's unpaid again
                $this->update(['status' => 'Pending']);
            }

            // If it's now past due, this applies Overdue and the penalty
            static::markOverdue();
            $this->refresh();
        }

        $this->syncPenalty();
    }

    // Keeps the penalty record in line with this billing
    public function syncPenalty(): void
    {
        $penalty = $this->penalty()->first();

        if (!$penalty) {
            return; // this billing was never penalized
        }

        if ((float) $this->penalty_amount <= 0) {
            // Keep the original amount on record so reports can show how much was waived
            $penalty->update(['status' => 'Waived']);
            return;
        }

        $paidOn = $this->status === 'Paid'
            ? $this->payments()->where('status', 'Verified')->max('payment_date')
            : null;

        $penalty->update([
            'penalty_amount' => $this->penalty_amount,
            'status'         => $paidOn ? 'Paid' : 'Unpaid',
            'days_late'      => static::daysLate($this->due_date, $paidOn ? Carbon::parse($paidOn) : Carbon::today()),
        ]);
    }

    // Whole days between the due date and a given date (never negative)
    public static function daysLate($dueDate, Carbon $asOf): int
    {
        $days = Carbon::parse($dueDate)->startOfDay()
            ->diffInDays($asOf->copy()->startOfDay(), false);

        return max(0, (int) $days);
    }
}