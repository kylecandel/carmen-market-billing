<template>
  <div>
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 10px; flex-wrap: wrap;">
      <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0;">Billing Management</h3>
      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <button @click="generateMonthly" :disabled="busy" style="background: #3b82f6; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">🗓 Generate Monthly</button>
        <button @click="checkOverdue" :disabled="busy" style="background: #dc2626; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">⚠ Check Overdue</button>
        <button @click="openAddModal" style="background: #2d6a2d; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">+ Add Billing</button>
      </div>
    </div>

    <!-- Search and Filters -->
    <div style="display: flex; gap: 10px; margin-bottom: 12px; flex-wrap: wrap;">
      <input v-model="search" type="text" placeholder="Search by tenant, stall, or period..." style="flex: 1; min-width: 200px; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
      <select v-model="periodFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All periods</option>
        <option v-for="p in periods" :key="p" :value="p">{{ p }}</option>
      </select>
      <select v-model="statusFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All statuses</option>
        <option value="Pending">Pending</option>
        <option value="Overdue">Overdue</option>
        <option value="Paid">Paid</option>
      </select>
    </div>

    <!-- Summary of filtered results -->
    <p style="font-size: 12px; color: #6b7280; margin: 0 0 12px 0;">
      Showing {{ filteredBillings.length }} of {{ billings.length }} billings ·
      Unpaid total: <strong style="color: #dc2626;">₱{{ unpaidTotal.toLocaleString() }}</strong>
    </p>

    <!-- Table -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Tenant</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stall</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Amount Due</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Penalty</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Total Due</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Due Date</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filteredBillings.length === 0">
            <td colspan="9" style="padding: 40px; text-align: center; color: #9ca3af;">
              {{ billings.length === 0 ? 'No billings yet. Click "Generate Monthly" or "Add Billing" to get started.' : 'No billings match your search.' }}
            </td>
          </tr>
          <tr v-for="b in filteredBillings" :key="b.billing_id" style="border-bottom: 1px solid #f3f4f6;">
            <td style="padding: 12px 16px; color: #1f2937; font-weight: 500;">{{ b.tenant_name || '—' }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ b.stall_number || '—' }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ b.billing_period }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">₱{{ Number(b.amount_due).toLocaleString() }}</td>
            <td style="padding: 12px 16px;" :style="Number(b.penalty_amount) > 0 ? 'color: #dc2626;' : 'color: #9ca3af;'">
              {{ Number(b.penalty_amount) > 0 ? '₱' + Number(b.penalty_amount).toLocaleString() : '—' }}
            </td>
            <td style="padding: 12px 16px; color: #1f2937; font-weight: 600;">₱{{ totalDue(b).toLocaleString() }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ b.due_date }}</td>
            <td style="padding: 12px 16px;"><span :style="statusStyle(b.status)">{{ b.status }}</span></td>
            <td style="padding: 12px 16px;">
              <div v-if="b.status !== 'Paid'" style="display: flex; gap: 8px;">
                <button @click="openEditModal(b)" style="background: #c8a020; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Edit</button>
                <button @click="deleteBilling(b)" style="background: #dc2626; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Delete</button>
              </div>
              <span v-else style="color: #9ca3af; font-size: 12px;">—</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add/Edit Modal -->
    <div v-if="showModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000;">
      <div style="background: white; border-radius: 12px; padding: 28px; width: 500px; box-shadow: 0 8px 32px rgba(0,0,0,0.15); max-height: 90vh; overflow-y: auto;">
        <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 20px 0;">{{ isEditing ? 'Edit Billing' : 'Add New Billing' }}</h4>

        <div style="display: flex; flex-direction: column; gap: 14px;">
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Stall *</label>
            <select v-model="form.stall_id" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="">— Select Stall —</option>
              <option v-for="s in stalls" :key="s.stall_id" :value="s.stall_id">
                Stall {{ s.stall_number }}{{ s.tenant_name ? ' — ' + s.tenant_name : ' (Vacant)' }}
              </option>
            </select>
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Tenant *</label>
            <select v-model="form.tenant_id" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="">— Select Tenant —</option>
              <option v-for="t in tenants" :key="t.tenant_id" :value="t.tenant_id">
                {{ t.full_name }}{{ t.status === 'Inactive' ? ' (Inactive)' : '' }}
              </option>
            </select>
            <p v-if="!isEditing" style="font-size: 11px; color: #9ca3af; margin: 4px 0 0 0;">Filled in automatically from the stall's current tenant.</p>
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Billing Period *</label>
            <input v-model="form.period_month" type="month" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Amount Due (₱) *</label>
            <input v-model="form.amount_due" type="number" min="0" placeholder="e.g. 500" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Penalty Amount (₱)</label>
            <input v-model="form.penalty_amount" type="number" min="0" placeholder="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
            <p style="font-size: 11px; color: #9ca3af; margin: 4px 0 0 0;">Applied automatically when overdue. Set to 0 to waive.</p>
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Due Date *</label>
            <input v-model="form.due_date" type="date" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 24px; justify-content: flex-end;">
          <button @click="closeModal" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Cancel</button>
          <button @click="saveBilling" :disabled="saving" style="background: #2d6a2d; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
            {{ saving ? 'Saving...' : (isEditing ? 'Update' : 'Save') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const API = '/api-proxy'

// ---------- Month helpers ----------
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
const pad = (n) => String(n).padStart(2, '0')

// "2026-10" for the current month
const currentMonth = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}`
}

// "2026-10" → "October 2026"
const toPeriodLabel = (ym) => {
  const [y, m] = ym.split('-')
  return `${MONTHS[Number(m) - 1]} ${y}`
}

// "October 2026" → "2026-10" (empty if the label isn't in that format)
const toMonthValue = (label) => {
  const [name, year] = String(label || '').split(' ')
  const i = MONTHS.indexOf(name)
  return i >= 0 && year ? `${year}-${pad(i + 1)}` : ''
}

// Due day from Settings: 0 = last day of the month, otherwise 1–28
const dueDay = ref(0)

// "2026-10" → due date in that month, based on the Settings due day
const dueDateFor = (ym) => {
  const [y, m] = ym.split('-').map(Number)
  const lastDay = new Date(y, m, 0).getDate()
  const day = dueDay.value === 0 ? lastDay : Math.min(dueDay.value, lastDay)
  return `${y}-${pad(m)}-${pad(day)}`
}

const fetchSettings = async () => {
  const res = await apiFetch(`${API}/settings`)
  const data = await res.json()
  dueDay.value = Number(data.data?.due_day || 0)
}

const totalDue = (b) => Number(b.amount_due) + Number(b.penalty_amount || 0)

// ---------- State ----------
const billings = ref([])
const tenants = ref([])
const stalls = ref([])
const showModal = ref(false)
const isEditing = ref(false)
const editingId = ref(null)
const saving = ref(false)
const busy = ref(false)
const search = ref('')
const statusFilter = ref('')
const periodFilter = ref('')

const emptyForm = () => ({
  stall_id: '',
  tenant_id: '',
  period_month: currentMonth(),
  amount_due: '',
  penalty_amount: 0,
  due_date: dueDateFor(currentMonth()),
})
const form = ref(emptyForm())

// Billing periods that exist, newest first (billings come sorted by due date)
const periods = computed(() => [...new Set(billings.value.map(b => b.billing_period))])

const filteredBillings = computed(() => {
  const q = search.value.trim().toLowerCase()
  return billings.value.filter(b => {
    if (statusFilter.value && b.status !== statusFilter.value) return false
    if (periodFilter.value && b.billing_period !== periodFilter.value) return false
    if (!q) return true
    return [b.tenant_name, b.stall_number, b.billing_period]
      .some(v => String(v || '').toLowerCase().includes(q))
  })
})

const unpaidTotal = computed(() =>
  filteredBillings.value
    .filter(b => b.status !== 'Paid')
    .reduce((sum, b) => sum + totalDue(b), 0)
)

// When adding: picking a stall fills in its tenant and rental rate
watch(() => form.value.stall_id, (id) => {
  if (isEditing.value) return
  const s = stalls.value.find(x => x.stall_id === id)
  if (s) {
    form.value.tenant_id = s.tenant_id || ''
    form.value.amount_due = Number(s.rental_rate)
  }
})

// When adding: picking a month sets the due date to the last day of that month
watch(() => form.value.period_month, (ym) => {
  if (isEditing.value || !ym) return
  form.value.due_date = dueDateFor(ym)
})

const statusStyle = (status) => {
  const styles = {
    Pending: 'background: #fef9c3; color: #854d0e; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
    Paid:    'background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
    Overdue: 'background: #fee2e2; color: #991b1b; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  }
  return styles[status] || ''
}

// ---------- Data loading ----------
const fetchBillings = async () => {
  const res = await apiFetch(`${API}/billings`)
  const data = await res.json()
  billings.value = data.data || []
}

const fetchTenants = async () => {
  const res = await apiFetch(`${API}/tenants`)
  const data = await res.json()
  tenants.value = data.data || []
}

const fetchStalls = async () => {
  const res = await apiFetch(`${API}/stalls`)
  const data = await res.json()
  stalls.value = data.data || []
}

// ---------- Modal ----------
const openAddModal = () => {
  isEditing.value = false
  form.value = emptyForm()
  showModal.value = true
}

const openEditModal = (b) => {
  isEditing.value = true
  editingId.value = b.billing_id
  form.value = {
    stall_id: b.stall_id,
    tenant_id: b.tenant_id,
    period_month: toMonthValue(b.billing_period),
    amount_due: b.amount_due,
    penalty_amount: b.penalty_amount || 0,
    due_date: b.due_date,
  }
  showModal.value = true
}

const closeModal = () => showModal.value = false

const saveBilling = async () => {
  if (!form.value.stall_id) return alert('Please select a stall!')
  if (!form.value.tenant_id) return alert('Please select a tenant!')
  if (!form.value.period_month) return alert('Please select a billing period!')
  if (form.value.amount_due === '' || form.value.amount_due === null) return alert('Amount due is required!')
  if (!form.value.due_date) return alert('Due date is required!')

  const payload = {
    stall_id: form.value.stall_id,
    tenant_id: form.value.tenant_id,
    billing_period: toPeriodLabel(form.value.period_month),
    amount_due: form.value.amount_due,
    penalty_amount: form.value.penalty_amount || 0,
    due_date: form.value.due_date,
  }

  saving.value = true
  const data = isEditing.value
    ? await apiSend(`${API}/billings/${editingId.value}`, 'PUT', payload)
    : await apiSend(`${API}/billings`, 'POST', payload)
  saving.value = false

  if (!data) return
  closeModal()
  fetchBillings()
}

const deleteBilling = async (b) => {
  if (!confirm(`Delete the ${b.billing_period} billing for ${b.tenant_name}?`)) return
  const data = await apiSend(`${API}/billings/${b.billing_id}`, 'DELETE')
  if (!data) return
  fetchBillings()
}

// ---------- Automation ----------
const generateMonthly = async () => {
  if (!confirm('Generate this month\'s billings for all occupied stalls?')) return
  busy.value = true
  const data = await apiSend(`${API}/billings/generate-monthly`, 'POST')
  busy.value = false
  if (!data) return
  alert(data.message)
  fetchBillings()
}

const checkOverdue = async () => {
  busy.value = true
  const data = await apiSend(`${API}/billings/check-overdue`, 'POST')
  busy.value = false
  if (!data) return
  alert(data.message)
  fetchBillings()
}

onMounted(() => {
  fetchSettings()
  fetchBillings()
  fetchTenants()
  fetchStalls()
})
</script>