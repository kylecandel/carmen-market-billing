<?php

namespace App\Services;

use App\Mail\TenantNotice;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\TenantNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

// Tells tenants about their bills: in the tenant portal, and by email if they have one
class TenantNotifier
{
    private const REMINDER_DAYS = 3;

    public static function billIssued(Billing $billing): void
    {
        static::once($billing, 'bill_issued',
            "New bill for {$billing->billing_period}",
            "Your rent for Stall " . static::stall($billing) . " ({$billing->billing_period}) is "
                . static::peso(static::total($billing)) . ", due on " . static::date($billing->due_date) . '.'
        );
    }

    public static function billDueSoon(Billing $billing): void
    {
        static::once($billing, 'due_soon',
            'Reminder: rent due on ' . static::date($billing->due_date),
            "Your {$billing->billing_period} rent for Stall " . static::stall($billing) . ' ('
                . static::peso(static::total($billing)) . ') is due on ' . static::date($billing->due_date)
                . '. Pay on time to avoid the late payment penalty.'
        );
    }

    public static function billOverdue(Billing $billing): void
    {
        static::once($billing, 'bill_overdue',
            "Overdue: {$billing->billing_period} rent",
            "Your {$billing->billing_period} rent for Stall " . static::stall($billing) . ' was due on '
                . static::date($billing->due_date) . '. A late penalty of ' . static::peso($billing->penalty_amount)
                . ' was added, so your balance is now ' . static::peso(static::total($billing))
                . '. Please pay as soon as possible.'
        );
    }

    public static function billPaid(Billing $billing): void
    {
        static::send($billing->tenant_id, 'payment_confirmed',
            "Payment received for {$billing->billing_period}",
            'We received your payment for Stall ' . static::stall($billing) . " ({$billing->billing_period}). "
                . 'Your official receipt is available in the tenant portal under My Payments.',
            $billing->billing_id
        );
    }

    public static function paymentRejected(Payment $payment): void
    {
        $billing = $payment->billing;
        if (!$billing) {
            return;
        }

        $ref = $payment->reference_number ? " (reference {$payment->reference_number})" : '';

        static::send($billing->tenant_id, 'payment_rejected',
            "Payment not verified for {$billing->billing_period}",
            "Your {$payment->payment_method} payment{$ref} for {$billing->billing_period} could not be verified "
                . "by the Treasurer's Office. Please check the details and pay again, or visit the office.",
            $billing->billing_id
        );
    }

    // Reminds tenants about unpaid bills due within the next few days, once per bill
    public static function sendDueReminders(): void
    {
        $today = Carbon::today();

        Billing::with('stall')
            ->where('status', 'Pending')
            ->whereBetween('due_date', [$today->toDateString(), $today->copy()->addDays(self::REMINDER_DAYS)->toDateString()])
            ->whereDoesntHave('notifications', fn ($q) => $q->where('type', 'due_soon'))
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'Pending'))
            ->get()
            ->each(fn ($billing) => static::billDueSoon($billing));
    }

    // Sends a bill notice only if this bill hasn't had this kind of notice before
    private static function once(Billing $billing, string $type, string $title, string $message): void
    {
        $alreadySent = TenantNotification::where('billing_id', $billing->billing_id)
            ->where('type', $type)
            ->exists();

        if (!$alreadySent) {
            static::send($billing->tenant_id, $type, $title, $message, $billing->billing_id);
        }
    }

    private static function send(?string $tenantId, string $type, string $title, string $message, ?string $billingId = null): void
    {
        if (!$tenantId) {
            return;
        }

        TenantNotification::create([
            'tenant_id'  => $tenantId,
            'billing_id' => $billingId,
            'type'       => $type,
            'title'      => $title,
            'message'    => $message,
        ]);

        $tenant = Tenant::find($tenantId);

        if ($tenant?->email && $tenant->status === 'Active') {
            try {
                // Queued: the background worker sends it, so pages never wait for email
                Mail::to($tenant->email)->queue(new TenantNotice($tenant->full_name, $title, $message));
            } catch (\Throwable $e) {
                report($e); // the portal notice above is still saved
            }
        }
    }

    private static function total(Billing $billing): float
    {
        return round((float) $billing->amount_due + (float) $billing->penalty_amount, 2);
    }

    private static function stall(Billing $billing): string
    {
        return (string) ($billing->stall?->stall_number ?? '—');
    }

    private static function peso($amount): string
    {
        return '₱' . number_format((float) $amount, 2);
    }

    private static function date($date): string
    {
        return Carbon::parse($date)->format('M j, Y');
    }
}