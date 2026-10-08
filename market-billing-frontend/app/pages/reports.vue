<template>
  <div>
    <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0 0 24px 0;">Reports & Summary</h3>

    <!-- Financial Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px;">
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #2d6a2d;">
        <p style="font-size: 12px; color: #6b7280; margin: 0 0 4px 0;">Total Collected</p>
        <p style="font-size: 24px; font-weight: 700; color: #2d6a2d; margin: 0;">₱{{ Number(report.financials?.total_collected || 0).toLocaleString() }}</p>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #c8a020;">
        <p style="font-size: 12px; color: #6b7280; margin: 0 0 4px 0;">Total Pending</p>
        <p style="font-size: 24px; font-weight: 700; color: #c8a020; margin: 0;">₱{{ Number(report.financials?.total_pending || 0).toLocaleString() }}</p>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #dc2626;">
        <p style="font-size: 12px; color: #6b7280; margin: 0 0 4px 0;">Total Overdue</p>
        <p style="font-size: 24px; font-weight: 700; color: #dc2626; margin: 0;">₱{{ Number(report.financials?.total_overdue || 0).toLocaleString() }}</p>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #7c3aed;">
        <p style="font-size: 12px; color: #6b7280; margin: 0 0 4px 0;">Total Penalties</p>
        <p style="font-size: 24px; font-weight: 700; color: #7c3aed; margin: 0;">₱{{ Number(report.financials?.total_penalties || 0).toLocaleString() }}</p>
      </div>
    </div>

    <!-- Stats Row -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px;">
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08);">
        <p style="font-size: 13px; font-weight: 600; color: #1f2937; margin: 0 0 12px 0;">Tenants</p>
        <p style="font-size: 32px; font-weight: 700; color: #2d6a2d; margin: 0;">{{ report.tenants?.total || 0 }}</p>
        <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Total Registered</p>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08);">
        <p style="font-size: 13px; font-weight: 600; color: #1f2937; margin: 0 0 12px 0;">Stalls</p>
        <div style="display: flex; gap: 16px;">
          <div>
            <p style="font-size: 24px; font-weight: 700; color: #2d6a2d; margin: 0;">{{ report.stalls?.occupied || 0 }}</p>
            <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Occupied</p>
          </div>
          <div>
            <p style="font-size: 24px; font-weight: 700; color: #c8a020; margin: 0;">{{ report.stalls?.vacant || 0 }}</p>
            <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Vacant</p>
          </div>
        </div>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08);">
        <p style="font-size: 13px; font-weight: 600; color: #1f2937; margin: 0 0 12px 0;">Billings</p>
        <div style="display: flex; gap: 16px;">
          <div>
            <p style="font-size: 20px; font-weight: 700; color: #c8a020; margin: 0;">{{ report.billings?.pending || 0 }}</p>
            <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Pending</p>
          </div>
          <div>
            <p style="font-size: 20px; font-weight: 700; color: #2d6a2d; margin: 0;">{{ report.billings?.paid || 0 }}</p>
            <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Paid</p>
          </div>
          <div>
            <p style="font-size: 20px; font-weight: 700; color: #dc2626; margin: 0;">{{ report.billings?.overdue || 0 }}</p>
            <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Overdue</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Payments -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 24px; overflow: hidden;">
      <div style="padding: 16px 20px; border-bottom: 1px solid #f3f4f6;">
        <h4 style="font-size: 14px; font-weight: 600; color: #1f2937; margin: 0;">Recent Payments</h4>
      </div>
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb;">
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Tenant</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stall</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Amount</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Method</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!report.recent_payments?.length">
            <td colspan="6" style="padding: 24px; text-align: center; color: #9ca3af;">No recent payments.</td>
          </tr>
          <tr v-for="(payment, i) in report.recent_payments" :key="i" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 10px 16px; color: #1f2937;">{{ payment.tenant_name || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ payment.stall_number || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ payment.billing_period || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">₱{{ Number(payment.amount_paid).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ payment.payment_method }}</td>
            <td style="padding: 10px 16px;">
              <span :style="payment.status === 'Verified' ? 'background:#dcfce7;color:#166534;padding:3px 10px;border-radius:20px;font-size:12px;' : 'background:#fef9c3;color:#854d0e;padding:3px 10px;border-radius:20px;font-size:12px;'">
                {{ payment.status }}
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Overdue Billings -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <div style="padding: 16px 20px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: center; gap: 8px;">
        <h4 style="font-size: 14px; font-weight: 600; color: #dc2626; margin: 0;">⚠ Overdue Billings</h4>
      </div>
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #fef2f2;">
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Tenant</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stall</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Amount Due</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Penalty</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Due Date</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!report.overdue_billings?.length">
            <td colspan="6" style="padding: 24px; text-align: center; color: #9ca3af;">No overdue billings. 🎉</td>
          </tr>
          <tr v-for="(billing, i) in report.overdue_billings" :key="i" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 10px 16px; color: #1f2937;">{{ billing.tenant_name || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ billing.stall_number || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ billing.billing_period }}</td>
            <td style="padding: 10px 16px; color: #dc2626; font-weight: 600;">₱{{ Number(billing.amount_due).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #dc2626;">₱{{ Number(billing.penalty_amount || 0).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ billing.due_date }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
const report = ref({})
const API = '/api-proxy'

const fetchReport = async () => {
  const res = await apiFetch(`${API}/reports/summary`)
  const data = await res.json()
  report.value = data
}

onMounted(fetchReport)
</script>