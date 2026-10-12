<template>
  <div>
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0;">Payment Management</h3>
          <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <button @click="syncOnline" :disabled="syncing" style="background: #3b82f6; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
          {{ syncing ? 'Checking...' : '🔄 Check Online Payments' }}
        </button>
        <button @click="openAddModal" style="background: #2d6a2d; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">+ Record Payment</button>
      </div>
    </div>

    <!-- Search and Filters -->
    <div style="display: flex; gap: 10px; margin-bottom: 12px; flex-wrap: wrap;">
      <input v-model="search" type="text" placeholder="Search by tenant, stall, period, reference, or OR number..." style="flex: 1; min-width: 220px; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
      <select v-model="methodFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All methods</option>
        <option value="Cash">Cash</option>
        <option value="GCash">GCash</option>
        <option value="Maya">Maya</option>
        <option value="Bank Transfer">Bank Transfer</option>
      </select>
      <select v-model="statusFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All statuses</option>
        <option value="Pending">Pending</option>
        <option value="Verified">Verified</option>
        <option value="Failed">Failed</option>
      </select>
    </div>

    <p style="font-size: 12px; color: #6b7280; margin: 0 0 12px 0;">
      Showing {{ filteredPayments.length }} of {{ payments.length }} payments ·
      Verified total: <strong style="color: #2d6a2d;">₱{{ verifiedTotal.toLocaleString() }}</strong>
    </p>

    <!-- Table -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Date</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Tenant</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stall</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Amount</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Method</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Ref / OR No.</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filteredPayments.length === 0">
            <td colspan="9" style="padding: 40px; text-align: center; color: #9ca3af;">
              {{ payments.length === 0 ? 'No payments yet. Click "Record Payment" to get started.' : 'No payments match your search.' }}
            </td>
          </tr>
          <tr v-for="p in filteredPayments" :key="p.payment_id" style="border-bottom: 1px solid #f3f4f6;">
            <td style="padding: 12px 16px; color: #6b7280;">{{ p.payment_date ? String(p.payment_date).slice(0, 10) : '—' }}</td>
            <td style="padding: 12px 16px; color: #1f2937; font-weight: 500;">{{ p.tenant_name || '—' }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ p.stall_number || '—' }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ p.billing_period || '—' }}</td>
            <td style="padding: 12px 16px; color: #1f2937; font-weight: 600;">₱{{ Number(p.amount_paid).toLocaleString() }}</td>
            <td style="padding: 12px 16px;"><span :style="methodStyle(p.payment_method)">{{ p.payment_method }}</span></td>
            <td style="padding: 12px 16px; color: #6b7280; font-family: monospace;">
              <template v-if="p.payment_method === 'Cash'">{{ p.receipt_number ? 'OR ' + p.receipt_number : '—' }}</template>
              <template v-else>{{ p.reference_number || '—' }}</template>
            </td>
            <td style="padding: 12px 16px;">
              <span :style="statusStyle(p.status)">{{ p.status }}</span>
              <div v-if="p.processed_by_name" style="font-size: 11px; color: #9ca3af; margin-top: 2px;">by {{ p.processed_by_name }}</div>
              <div v-else-if="String(p.reference_number || '').startsWith('pay_')" style="font-size: 11px; color: #9ca3af; margin-top: 2px;">via PayMongo</div>
            </td>
            <td style="padding: 12px 16px;">
              <div style="display: flex; gap: 8px;">
                <button v-if="p.status === 'Verified'" @click="viewReceipt(p)" style="background: #3b82f6; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">🧾 Receipt</button>
                <button @click="openEditModal(p)" style="background: #c8a020; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Edit</button>
                <button v-if="p.status !== 'Verified'" @click="deletePayment(p)" style="background: #dc2626; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Delete</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Record / Edit Modal -->
    <div v-if="showModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000;">
      <div style="background: white; border-radius: 12px; padding: 28px; width: 500px; box-shadow: 0 8px 32px rgba(0,0,0,0.15); max-height: 90vh; overflow-y: auto;">
        <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 20px 0;">{{ isEditing ? 'Edit Payment' : 'Record Payment' }}</h4>

        <div style="display: flex; flex-direction: column; gap: 14px;">

          <!-- Billing -->
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Billing *</label>
            <select v-model="form.billing_id" :disabled="isEditing" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="">— Select Billing —</option>
              <option v-for="b in billingOptions" :key="b.billing_id" :value="b.billing_id">
                {{ b.tenant_name }} — Stall {{ b.stall_number }} — {{ b.billing_period }} (₱{{ totalDue(b).toLocaleString() }})
              </option>
            </select>
          </div>

          <!-- Selected billing details (when recording) -->
          <div v-if="!isEditing && selectedBilling" style="background: #f9fafb; border-radius: 8px; padding: 12px; font-size: 12px; color: #374151;">
            <div style="display: flex; justify-content: space-between;"><span>Due date</span><strong>{{ selectedBilling.due_date }}</strong></div>
            <div style="display: flex; justify-content: space-between;"><span>Rent</span><strong>₱{{ Number(selectedBilling.amount_due).toLocaleString() }}</strong></div>
            <div v-if="Number(selectedBilling.penalty_amount) > 0" style="display: flex; justify-content: space-between; color: #dc2626;">
              <span>Penalty</span><strong>₱{{ Number(selectedBilling.penalty_amount).toLocaleString() }}</strong>
            </div>
          </div>

          <!-- Payment method -->
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Payment Method *</label>
            <select v-model="form.payment_method" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="Cash">Cash</option>
              <option value="GCash">GCash</option>
              <option value="Maya">Maya</option>
              <option value="Bank Transfer">Bank Transfer</option>
            </select>
          </div>

          <!-- Payment date (when recording) -->
          <div v-if="!isEditing">
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Payment Date *</label>
            <input v-model="form.payment_date" type="date" :max="today()" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
            <p style="font-size: 11px; color: #9ca3af; margin: 4px 0 0 0;">The date the money was actually received.</p>
          </div>

          <!-- OR number (cash, when recording) -->
          <div v-if="!isEditing && form.payment_method === 'Cash'">
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">OR Number *</label>
            <input v-model="form.or_number" type="text" placeholder="Number on the paper official receipt" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>

          <!-- Reference number (non-cash) -->
          <div v-if="form.payment_method !== 'Cash'">
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Reference Number *</label>
            <input v-model="form.reference_number" type="text" placeholder="GCash / Maya / bank reference number" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>

          <!-- Amount -->
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Amount Paid (₱) *</label>
            <input v-model="form.amount_paid" type="number" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>

          <p v-if="!isEditing && penaltyWaived" style="font-size: 12px; color: #166534; background: #f0fdf4; padding: 10px; border-radius: 8px; margin: 0;">
            Paid on or before the due date, so the ₱{{ Number(selectedBilling.penalty_amount).toLocaleString() }} penalty will be waived.
          </p>

          <!-- Status (when editing) -->
          <div v-if="isEditing">
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Status</label>
            <select v-model="form.status" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="Pending">Pending</option>
              <option value="Verified">Verified</option>
              <option value="Failed">Failed</option>
            </select>
          </div>

          <p v-if="!isEditing" style="font-size: 11px; color: #9ca3af; margin: 0;">Payments recorded here are marked as Verified, since the office received them.</p>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 24px; justify-content: flex-end;">
          <button @click="closeModal" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Cancel</button>
          <button @click="savePayment" :disabled="saving" style="background: #2d6a2d; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
            {{ saving ? 'Saving...' : (isEditing ? 'Update' : 'Save Payment') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Receipt -->
    <ReceiptModal v-if="receipt" :receipt="receipt" @close="receipt = null" />
  </div>
</template>

<script setup>
const API = '/api-proxy'

const pad = (n) => String(n).padStart(2, '0')
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const totalDue = (b) => Number(b.amount_due) + Number(b.penalty_amount || 0)

// ---------- State ----------
const payments = ref([])
const billings = ref([])
const showModal = ref(false)
const isEditing = ref(false)
const editingId = ref(null)
const saving = ref(false)
const receipt = ref(null)
const search = ref('')
const methodFilter = ref('')
const statusFilter = ref('')

const emptyForm = () => ({
  billing_id: '',
  payment_method: 'Cash',
  payment_date: today(),
  or_number: '',
  reference_number: '',
  amount_paid: '',
  status: 'Verified',
})
const form = ref(emptyForm())

// ---------- Filters ----------
const filteredPayments = computed(() => {
  const q = search.value.trim().toLowerCase()
  return payments.value.filter(p => {
    if (methodFilter.value && p.payment_method !== methodFilter.value) return false
    if (statusFilter.value && p.status !== statusFilter.value) return false
    if (!q) return true
    return [p.tenant_name, p.stall_number, p.billing_period, p.reference_number, p.receipt_number]
      .some(v => String(v || '').toLowerCase().includes(q))
  })
})

const verifiedTotal = computed(() =>
  filteredPayments.value
    .filter(p => p.status === 'Verified')
    .reduce((sum, p) => sum + Number(p.amount_paid), 0)
)

// ---------- Recording logic ----------
// When recording, only unpaid billings can be chosen
const billingOptions = computed(() =>
  isEditing.value ? billings.value : billings.value.filter(b => b.status !== 'Paid')
)

const selectedBilling = computed(() => billings.value.find(b => b.billing_id === form.value.billing_id))

// Paid on or before the due date → penalty is waived (same rule as the backend)
const paidOnTime = computed(() =>
  Boolean(selectedBilling.value && form.value.payment_date && form.value.payment_date <= selectedBilling.value.due_date)
)

const penaltyWaived = computed(() => paidOnTime.value && Number(selectedBilling.value.penalty_amount) > 0)

const requiredAmount = computed(() => {
  const b = selectedBilling.value
  if (!b) return 0
  return Number(b.amount_due) + (paidOnTime.value ? 0 : Number(b.penalty_amount || 0))
})

// Auto-fill the amount whenever the billing or payment date changes
watch(requiredAmount, (amount) => {
  if (!isEditing.value && amount) form.value.amount_paid = amount
})

// ---------- Styles ----------
const statusStyle = (status) => ({
  Pending:  'background: #fef9c3; color: #854d0e; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  Verified: 'background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  Failed:   'background: #fee2e2; color: #991b1b; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
}[status] || '')

const methodStyle = (method) => ({
  Cash:            'background: #f0fdf4; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  GCash:           'background: #eff6ff; color: #1d4ed8; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  Maya:            'background: #fdf4ff; color: #7e22ce; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  'Bank Transfer': 'background: #fff7ed; color: #c2410c; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
}[method] || '')

// ---------- Data loading ----------
const fetchPayments = async () => {
  const res = await apiFetch(`${API}/payments`)
  const data = await res.json()
  payments.value = data.data || []
}

const fetchBillings = async () => {
  const res = await apiFetch(`${API}/billings`)
  const data = await res.json()
  billings.value = data.data || []
}

const refresh = () => Promise.all([fetchPayments(), fetchBillings()])

// ---------- Modal ----------
const openAddModal = () => {
  isEditing.value = false
  form.value = emptyForm()
  showModal.value = true
}

const openEditModal = (p) => {
  isEditing.value = true
  editingId.value = p.payment_id
  form.value = {
    billing_id: p.billing_id,
    payment_method: p.payment_method,
    payment_date: p.payment_date ? String(p.payment_date).slice(0, 10) : today(),
    or_number: '',
    reference_number: p.reference_number || '',
    amount_paid: p.amount_paid,
    status: p.status,
  }
  showModal.value = true
}

const closeModal = () => showModal.value = false

const savePayment = async () => {
  const f = form.value
  if (!f.billing_id) return alert('Please select a billing!')
  if (!f.amount_paid) return alert('Amount paid is required!')

  if (!isEditing.value) {
    if (!f.payment_date) return alert('Payment date is required!')
    if (f.payment_method === 'Cash' && !f.or_number.trim()) return alert('Enter the OR number from the official receipt.')
  }
  if (f.payment_method !== 'Cash' && !f.reference_number.trim()) return alert('Reference number is required!')

  const payload = isEditing.value
    ? {
        amount_paid: f.amount_paid,
        payment_method: f.payment_method,
        reference_number: f.payment_method === 'Cash' ? null : f.reference_number.trim(),
        status: f.status,
      }
    : {
        billing_id: f.billing_id,
        amount_paid: f.amount_paid,
        payment_method: f.payment_method,
        payment_date: f.payment_date,
        or_number: f.payment_method === 'Cash' ? f.or_number.trim() : null,
        reference_number: f.payment_method === 'Cash' ? null : f.reference_number.trim(),
      }

  saving.value = true
  const data = isEditing.value
    ? await apiSend(`${API}/payments/${editingId.value}`, 'PUT', payload)
    : await apiSend(`${API}/payments`, 'POST', payload)
  saving.value = false

  if (!data) return
  closeModal()
  refresh()
}

const deletePayment = async (p) => {
  if (!confirm(`Delete this ₱${Number(p.amount_paid).toLocaleString()} payment from ${p.tenant_name}?`)) return
  const data = await apiSend(`${API}/payments/${p.payment_id}`, 'DELETE')
  if (!data) return
  refresh()
}

// Asks PayMongo about checkouts that were started but never confirmed
const syncing = ref(false)
const syncOnline = async () => {
  syncing.value = true
  const data = await apiSend(`${API}/payments/sync-online`, 'POST')
  syncing.value = false
  if (!data) return
  alert(data.message)
  refresh()
}

const viewReceipt = async (p) => {
  const data = await apiSend(`${API}/receipts/${p.payment_id}`)
  if (data) receipt.value = data
}

onMounted(refresh)
</script>