<template>
  <div>
    <!-- Stats Cards -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px;">
      <div style="background: white; border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #2d6a2d;">
        <div style="background: #f0fdf4; padding: 12px; border-radius: 10px;">
          <UIcon name="i-lucide-credit-card" style="color: #2d6a2d; width: 24px; height: 24px;" />
        </div>
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0;">Total Collected</p>
          <p style="font-size: 24px; font-weight: 700; color: #2d6a2d; margin: 0;">₱{{ Number(stats.collected || 0).toLocaleString() }}</p>
        </div>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #c8a020;">
        <div style="background: #fefce8; padding: 12px; border-radius: 10px;">
          <UIcon name="i-lucide-clock" style="color: #c8a020; width: 24px; height: 24px;" />
        </div>
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0;">Pending Bills</p>
          <p style="font-size: 24px; font-weight: 700; color: #c8a020; margin: 0;">{{ stats.pending || 0 }}</p>
        </div>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #dc2626;">
        <div style="background: #fef2f2; padding: 12px; border-radius: 10px;">
          <UIcon name="i-lucide-alert-circle" style="color: #dc2626; width: 24px; height: 24px;" />
        </div>
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0;">Overdue Bills</p>
          <p style="font-size: 24px; font-weight: 700; color: #dc2626; margin: 0;">{{ stats.overdue || 0 }}</p>
        </div>
      </div>
    </div>

    <!-- Payments Pending Verification -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 24px; overflow: hidden;">
      <div style="padding: 16px 20px; border-bottom: 1px solid #f3f4f6; background: #fefce8;">
        <h4 style="font-size: 14px; font-weight: 600; color: #854d0e; margin: 0;">⏳ Payments Pending Verification</h4>
      </div>
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb;">
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Tenant</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Amount</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Method</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Reference No.</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Submitted</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!pendingPayments.length">
            <td colspan="7" style="padding: 24px; text-align: center; color: #9ca3af;">No payments pending verification.</td>
          </tr>
          <tr v-for="p in pendingPayments" :key="p.payment_id" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 10px 16px; color: #1f2937; font-weight: 500;">{{ p.tenant_name || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ p.billing_period || '—' }}</td>
            <td style="padding: 10px 16px; color: #1f2937; font-weight: 600;">₱{{ Number(p.amount_paid).toLocaleString() }}</td>
            <td style="padding: 10px 16px;">
              <span style="background: #eff6ff; color: #1d4ed8; padding: 3px 10px; border-radius: 20px; font-size: 12px;">{{ p.payment_method }}</span>
            </td>
            <td style="padding: 10px 16px; color: #6b7280; font-family: monospace;">{{ p.reference_number || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ p.payment_date ? String(p.payment_date).slice(0, 10) : '—' }}</td>
            <td style="padding: 10px 16px; display: flex; gap: 8px;">
              <button @click="verifyPayment(p.payment_id)" style="background: #2d6a2d; color: white; border: none; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500;">✓ Verify</button>
              <button @click="rejectPayment(p.payment_id)" style="background: #dc2626; color: white; border: none; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 12px;">✗ Reject</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Recent Verified Payments -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 24px; overflow: hidden;">
      <div style="padding: 16px 20px; border-bottom: 1px solid #f3f4f6; display: flex; justify-content: space-between; align-items: center;">
        <h4 style="font-size: 14px; font-weight: 600; color: #1f2937; margin: 0;">Recent Verified Payments</h4>
        <NuxtLink to="/payments" style="font-size: 12px; color: #2d6a2d; text-decoration: none;">View All →</NuxtLink>
      </div>
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb;">
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Tenant</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Amount</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Method</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!recentPayments.length">
            <td colspan="5" style="padding: 24px; text-align: center; color: #9ca3af;">No verified payments yet.</td>
          </tr>
          <tr v-for="(p, i) in recentPayments" :key="i" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 10px 16px; color: #1f2937;">{{ p.tenant_name || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ p.billing_period || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">₱{{ Number(p.amount_paid).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ p.payment_method }}</td>
            <td style="padding: 10px 16px;">
              <span style="background:#dcfce7;color:#166534;padding:3px 10px;border-radius:20px;font-size:12px;">Verified</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Overdue Billings -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <div style="padding: 16px 20px; border-bottom: 1px solid #f3f4f6;">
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
          <tr v-if="!overdueList.length">
            <td colspan="6" style="padding: 24px; text-align: center; color: #9ca3af;">No overdue billings. 🎉</td>
          </tr>
          <tr v-for="(b, i) in overdueList" :key="i" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 10px 16px; color: #1f2937;">{{ b.tenant_name || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ b.stall_number || '—' }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ b.billing_period }}</td>
            <td style="padding: 10px 16px; color: #dc2626; font-weight: 600;">₱{{ Number(b.amount_due).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #dc2626;">₱{{ Number(b.penalty_amount || 0).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ b.due_date }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
const stats = ref({})
const pendingPayments = ref([])
const recentPayments = ref([])
const overdueList = ref([])
const API = '/api-proxy'

const fetchData = async () => {
  // Summary cards, recent payments, and overdue list
  const res = await apiFetch(`${API}/reports/summary`)
  const data = await res.json()
  stats.value = {
    collected: data.financials?.total_collected || 0,
    pending:   data.billings?.pending || 0,
    overdue:   data.billings?.overdue || 0,
  }
  recentPayments.value = (data.recent_payments || []).filter(p => p.status === 'Verified')
  overdueList.value = data.overdue_billings || []

  // Payments waiting for the Treasurer to verify
  const pRes = await apiFetch(`${API}/payments`)
  const pData = await pRes.json()
  pendingPayments.value = (pData.data || []).filter(p => p.status === 'Pending')
}

const verifyPayment = async (paymentId) => {
  if (!confirm('Verify this payment? The billing will be marked as Paid.')) return
  const res = await apiFetch(`${API}/payments/${paymentId}`, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ status: 'Verified' })
  })
  const data = await res.json()
  if (!res.ok) return alert(data.message || 'Could not verify payment.')
  alert('Payment verified. The billing is now marked as Paid.')
  fetchData()
}

const rejectPayment = async (paymentId) => {
  if (!confirm('Reject this payment? The tenant will need to pay again.')) return
  const res = await apiFetch(`${API}/payments/${paymentId}`, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ status: 'Failed' })
  })
  const data = await res.json()
  if (!res.ok) return alert(data.message || 'Could not reject payment.')
  alert('Payment rejected. The tenant can submit a new payment.')
  fetchData()
}

onMounted(fetchData)
</script>