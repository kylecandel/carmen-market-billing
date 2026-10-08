<template>
  <div>
    <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0 0 4px 0;">Late Payment Tracker</h3>
    <p style="font-size: 13px; color: #6b7280; margin: 0 0 20px 0;">
      Every penalty applied to an overdue bill. Unpaid penalties keep counting days until the bill is paid.
    </p>

    <!-- Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 20px;">
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #dc2626;">
        <p style="font-size: 12px; color: #6b7280; margin: 0;">Unpaid Penalties</p>
        <p style="font-size: 24px; font-weight: 700; color: #dc2626; margin: 0;">₱{{ totals.Unpaid.amount.toLocaleString() }}</p>
        <p style="font-size: 12px; color: #9ca3af; margin: 2px 0 0 0;">{{ totals.Unpaid.count }} bill(s)</p>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #2d6a2d;">
        <p style="font-size: 12px; color: #6b7280; margin: 0;">Penalties Collected</p>
        <p style="font-size: 24px; font-weight: 700; color: #2d6a2d; margin: 0;">₱{{ totals.Paid.amount.toLocaleString() }}</p>
        <p style="font-size: 12px; color: #9ca3af; margin: 2px 0 0 0;">{{ totals.Paid.count }} bill(s)</p>
      </div>
      <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #9ca3af;">
        <p style="font-size: 12px; color: #6b7280; margin: 0;">Penalties Waived</p>
        <p style="font-size: 24px; font-weight: 700; color: #6b7280; margin: 0;">₱{{ totals.Waived.amount.toLocaleString() }}</p>
        <p style="font-size: 12px; color: #9ca3af; margin: 2px 0 0 0;">{{ totals.Waived.count }} bill(s)</p>
      </div>
    </div>

    <!-- Search and Filter -->
    <div style="display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap;">
      <input v-model="search" type="text" placeholder="Search by tenant, stall, or period..." style="flex: 1; min-width: 200px; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
      <select v-model="statusFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All statuses</option>
        <option value="Unpaid">Unpaid</option>
        <option value="Paid">Paid</option>
        <option value="Waived">Waived</option>
      </select>
    </div>

    <!-- Table -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Tenant</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stall</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Due Date</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Days Late</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Rent</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Penalty</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filtered.length === 0">
            <td colspan="8" style="padding: 40px; text-align: center; color: #9ca3af;">
              {{ penalties.length === 0 ? 'No late payments recorded. 🎉' : 'No penalties match your search.' }}
            </td>
          </tr>
          <tr v-for="p in filtered" :key="p.penalty_id" style="border-bottom: 1px solid #f3f4f6;">
            <td style="padding: 12px 16px; color: #1f2937; font-weight: 500;">{{ p.tenant_name || '—' }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ p.stall_number || '—' }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ p.billing_period || '—' }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ p.due_date || '—' }}</td>
            <td style="padding: 12px 16px;"><span :style="daysLateStyle(p)">{{ p.days_late }} day{{ p.days_late === 1 ? '' : 's' }}</span></td>
            <td style="padding: 12px 16px; color: #6b7280;">₱{{ Number(p.amount_due || 0).toLocaleString() }}</td>
            <td style="padding: 12px 16px; font-weight: 600;" :style="p.status === 'Waived' ? 'color: #9ca3af; text-decoration: line-through;' : 'color: #dc2626;'">
              ₱{{ Number(p.penalty_amount).toLocaleString() }}
            </td>
            <td style="padding: 12px 16px;"><span :style="statusStyle(p.status)">{{ p.status }}</span></td>
          </tr>
        </tbody>
      </table>
    </div>

    <p v-if="isAdmin" style="font-size: 12px; color: #9ca3af; margin: 12px 0 0 0;">
      To waive a penalty, go to Billings → Edit and set the penalty amount to ₱0.
    </p>
  </div>
</template>

<script setup>
const API = '/api-proxy'

const penalties = ref([])
const search = ref('')
const statusFilter = ref('')
const isAdmin = ref(false)

const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  return penalties.value.filter(p => {
    if (statusFilter.value && p.status !== statusFilter.value) return false
    if (!q) return true
    return [p.tenant_name, p.stall_number, p.billing_period]
      .some(v => String(v || '').toLowerCase().includes(q))
  })
})

// Totals by status, across all penalties (not just the filtered ones)
const totals = computed(() => {
  const result = {
    Unpaid: { count: 0, amount: 0 },
    Paid:   { count: 0, amount: 0 },
    Waived: { count: 0, amount: 0 },
  }
  for (const p of penalties.value) {
    if (!result[p.status]) continue
    result[p.status].count++
    result[p.status].amount += Number(p.penalty_amount)
  }
  return result
})

const statusStyle = (status) => ({
  Unpaid: 'background: #fee2e2; color: #991b1b; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  Paid:   'background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  Waived: 'background: #f3f4f6; color: #6b7280; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
}[status] || '')

// Darker red the longer an unpaid bill has been late
const daysLateStyle = (p) => {
  const base = 'padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 600;'
  if (p.status !== 'Unpaid') return base + 'background: #f3f4f6; color: #6b7280;'
  if (p.days_late >= 30) return base + 'background: #991b1b; color: white;'
  if (p.days_late >= 8)  return base + 'background: #fee2e2; color: #991b1b;'
  return base + 'background: #fff7ed; color: #c2410c;'
}

const fetchPenalties = async () => {
  const res = await apiFetch(`${API}/penalties`)
  const data = await res.json()
  penalties.value = data.data || []
}

onMounted(() => {
  const user = JSON.parse(localStorage.getItem('user') || '{}')
  isAdmin.value = user.role_name === 'Admin'
  fetchPenalties()
})
</script>