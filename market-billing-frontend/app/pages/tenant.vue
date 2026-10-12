<template>
  <div>
    <!-- Welcome Card -->
    <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 16px;">
      <div style="display: flex; align-items: center; gap: 14px;">
        <img src="/carmen_logo.jpg" style="width: 52px; height: 52px; border-radius: 50%; object-fit: cover; flex-shrink: 0;" />
        <div>
          <h3 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0;">Welcome, {{ username }}!</h3>
          <p style="font-size: 13px; color: #6b7280; margin: 4px 0 0 0;">Carmen Public Market — Tenant Portal</p>
        </div>
      </div>
    </div>

    <!-- Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 16px;">
      <div style="background: white; border-radius: 12px; padding: 16px 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #2d6a2d;">
        <p style="font-size: 12px; color: #6b7280; margin: 0;">Total Balance Due</p>
        <p style="font-size: 26px; font-weight: 700; color: #2d6a2d; margin: 0;">₱{{ Number(totalDue).toLocaleString() }}</p>
      </div>
      <div style="background: white; border-radius: 12px; padding: 16px 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #c8a020;">
        <p style="font-size: 12px; color: #6b7280; margin: 0;">Pending Bills</p>
        <p style="font-size: 26px; font-weight: 700; color: #c8a020; margin: 0;">{{ pendingCount }}</p>
      </div>
      <div style="background: white; border-radius: 12px; padding: 16px 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #dc2626;">
        <p style="font-size: 12px; color: #6b7280; margin: 0;">Overdue Bills</p>
        <p style="font-size: 26px; font-weight: 700; color: #dc2626; margin: 0;">{{ overdueCount }}</p>
      </div>
    </div>

    <!-- My Billings -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden; margin-bottom: 16px;">
      <div style="padding: 16px 20px; border-bottom: 1px solid #f3f4f6;">
        <h4 style="font-size: 14px; font-weight: 600; color: #1f2937; margin: 0;">My Billings</h4>
      </div>

      <!-- Desktop: table -->
      <table class="desktop-only" style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb;">
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stall</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Amount Due</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Penalty</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Total Due</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Due Date</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!billings.length">
            <td colspan="8" style="padding: 40px; text-align: center; color: #9ca3af;">No billing records found.</td>
          </tr>
          <tr v-for="b in billings" :key="b.billing_id" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 10px 16px; color: #1f2937; font-weight: 500;">{{ b.billing_period }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ b.stall_number || '—' }}</td>
            <td style="padding: 10px 16px; color: #1f2937;">₱{{ Number(b.amount_due).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #dc2626;">{{ b.penalty_amount > 0 ? '₱' + Number(b.penalty_amount).toLocaleString() : '—' }}</td>
            <td style="padding: 10px 16px; color: #1f2937; font-weight: 600;">₱{{ Number(b.total_due).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ b.due_date }}</td>
            <td style="padding: 10px 16px;"><span :style="billingStatusStyle(b.status)">{{ b.status }}</span></td>
            <td style="padding: 10px 16px;">
              <span v-if="b.status === 'Paid'" style="color: #6b7280; font-size: 12px;">Paid</span>
              <span v-else-if="b.has_pending_payment" :style="awaitingStyle">Awaiting Verification</span>
              <button v-else @click="openPayModal(b)" style="background: #2d6a2d; color: white; border: none; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500;">💳 Pay Now</button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Phone: cards -->
      <div class="mobile-only" style="padding: 12px;">
        <p v-if="!billings.length" style="text-align: center; color: #9ca3af; font-size: 13px; padding: 24px 0; margin: 0;">No billing records found.</p>
        <div v-for="b in billings" :key="b.billing_id" style="border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px; margin-bottom: 10px;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
            <strong style="font-size: 15px; color: #1f2937;">{{ b.billing_period }}</strong>
            <span :style="billingStatusStyle(b.status)">{{ b.status }}</span>
          </div>
          <p style="font-size: 12px; color: #6b7280; margin: 0 0 10px 0;">Stall {{ b.stall_number || '—' }} · Due {{ b.due_date }}</p>
          <div style="display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
              <p style="font-size: 22px; font-weight: 700; color: #1f2937; margin: 0;">₱{{ Number(b.total_due).toLocaleString() }}</p>
              <p v-if="b.penalty_amount > 0" style="font-size: 11px; color: #dc2626; margin: 0;">Includes ₱{{ Number(b.penalty_amount).toLocaleString() }} penalty</p>
            </div>
            <span v-if="b.status === 'Paid'" style="color: #166534; font-size: 13px; font-weight: 600;">✓ Paid</span>
            <span v-else-if="b.has_pending_payment" :style="awaitingStyle">Awaiting Verification</span>
            <button v-else @click="openPayModal(b)" style="background: #2d6a2d; color: white; border: none; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600;">💳 Pay Now</button>
          </div>
        </div>
      </div>
    </div>

    <!-- My Payments -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <div style="padding: 16px 20px; border-bottom: 1px solid #f3f4f6;">
        <h4 style="font-size: 14px; font-weight: 600; color: #1f2937; margin: 0;">My Payments</h4>
      </div>

      <!-- Desktop: table -->
      <table class="desktop-only" style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb;">
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Date</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Period</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Amount</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Method</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Reference No.</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
            <th style="padding: 10px 16px; text-align: left; color: #6b7280; font-weight: 600;">Receipt</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!payments.length">
            <td colspan="7" style="padding: 40px; text-align: center; color: #9ca3af;">No payments yet.</td>
          </tr>
          <tr v-for="p in payments" :key="p.payment_id" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 10px 16px; color: #6b7280;">{{ shortDate(p.payment_date) }}</td>
            <td style="padding: 10px 16px; color: #1f2937; font-weight: 500;">{{ p.billing_period || '—' }}</td>
            <td style="padding: 10px 16px; color: #1f2937;">₱{{ Number(p.amount_paid).toLocaleString() }}</td>
            <td style="padding: 10px 16px; color: #6b7280;">{{ p.payment_method }}</td>
            <td style="padding: 10px 16px; color: #6b7280; font-family: monospace;">{{ p.reference_number || '—' }}</td>
            <td style="padding: 10px 16px;"><span :style="paymentStatus(p.status).style">{{ paymentStatus(p.status).label }}</span></td>
            <td style="padding: 10px 16px;">
              <button v-if="p.status === 'Verified'" @click="viewReceipt(p)" style="background: #3b82f6; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">🧾 View</button>
              <span v-else style="color: #9ca3af; font-size: 12px;">—</span>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Phone: cards -->
      <div class="mobile-only" style="padding: 12px;">
        <p v-if="!payments.length" style="text-align: center; color: #9ca3af; font-size: 13px; padding: 24px 0; margin: 0;">No payments yet.</p>
        <div v-for="p in payments" :key="p.payment_id" style="border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px; margin-bottom: 10px;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
            <strong style="font-size: 14px; color: #1f2937;">{{ p.billing_period || '—' }}</strong>
            <span :style="paymentStatus(p.status).style">{{ paymentStatus(p.status).label }}</span>
          </div>
          <p style="font-size: 12px; color: #6b7280; margin: 0 0 10px 0;">
            {{ shortDate(p.payment_date) }} · {{ p.payment_method }}<template v-if="p.reference_number"> · Ref {{ p.reference_number }}</template>
          </p>
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <p style="font-size: 18px; font-weight: 700; color: #1f2937; margin: 0;">₱{{ Number(p.amount_paid).toLocaleString() }}</p>
            <button v-if="p.status === 'Verified'" @click="viewReceipt(p)" style="background: #3b82f6; color: white; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-size: 13px;">🧾 Receipt</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Modal -->
    <div v-if="showPayModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000;">
      <div style="background: white; border-radius: 12px; width: 420px; box-shadow: 0 8px 32px rgba(0,0,0,0.2); max-height: 90vh; overflow-y: auto;">

        <!-- Step 1: Select Method -->
        <div v-if="!paymentMethod" style="padding: 24px;">
          <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 8px 0; text-align: center;">Select Payment Method</h4>
          <p style="font-size: 13px; color: #6b7280; text-align: center; margin: 0 0 20px 0;">{{ selectedBilling?.billing_period }}</p>
          <div style="background: #f0fdf4; border-radius: 10px; padding: 16px; text-align: center; margin-bottom: 20px;">
            <p style="font-size: 12px; color: #6b7280; margin: 0 0 4px 0;">Total Amount to Pay</p>
            <p style="font-size: 34px; font-weight: 700; color: #2d6a2d; margin: 0;">₱{{ Number(selectedBilling?.total_due).toLocaleString() }}</p>
            <p v-if="selectedBilling?.penalty_amount > 0" style="font-size: 11px; color: #dc2626; margin: 4px 0 0 0;">Includes ₱{{ Number(selectedBilling?.penalty_amount).toLocaleString() }} penalty</p>
          </div>
          <!-- Online payment through PayMongo: confirmed automatically -->
          <button @click="startOnlineCheckout" :disabled="redirecting" style="width: 100%; padding: 16px; border-radius: 10px; border: none; background: #2d6a2d; color: white; font-weight: 700; cursor: pointer; font-size: 15px;">
            {{ redirecting ? 'Opening secure checkout...' : '💳 Pay Online with GCash or Maya' }}
          </button>
          <p style="font-size: 11px; color: #6b7280; text-align: center; margin: 6px 0 18px 0;">Confirmed instantly. Your receipt is ready right after paying.</p>

          <!-- Manual backup: send money yourself, then submit the reference number -->
          <p style="font-size: 12px; color: #9ca3af; text-align: center; margin: 0 0 10px 0;">Or send money yourself and submit the reference number:</p>
          <div style="display: flex; gap: 10px;">
            <button @click="selectMethod('GCash')" style="flex: 1; padding: 12px; border-radius: 10px; border: 2px solid #1d4ed8; background: #eff6ff; color: #1d4ed8; font-weight: 600; cursor: pointer; font-size: 13px;">📱 GCash</button>
            <button @click="selectMethod('Maya')" style="flex: 1; padding: 12px; border-radius: 10px; border: 2px solid #7e22ce; background: #fdf4ff; color: #7e22ce; font-weight: 600; cursor: pointer; font-size: 13px;">💜 Maya</button>
          </div>
          <button @click="closePayModal" style="width: 100%; margin-top: 16px; background: #f3f4f6; color: #374151; border: none; padding: 12px; border-radius: 8px; cursor: pointer; font-size: 14px;">Cancel</button>
        </div>

        <!-- Step 2: Payment Details -->
        <div v-if="paymentMethod">
          <div :style="paymentMethod === 'GCash' ? 'background:#0070e0;padding:20px;text-align:center;border-radius:12px 12px 0 0;' : 'background:#5e2d91;padding:20px;text-align:center;border-radius:12px 12px 0 0;'">
            <p style="color:white;font-size:18px;font-weight:700;margin:0;">{{ paymentMethod === 'GCash' ? '📱 GCash Payment' : '💜 Maya Payment' }}</p>
            <p style="color:rgba(255,255,255,0.8);font-size:13px;margin:4px 0 0 0;">Send the payment, then enter your reference number</p>
          </div>
          <div style="padding:16px 24px;background:#f9fafb;text-align:center;border-bottom:1px solid #e5e7eb;">
            <p style="font-size:12px;color:#6b7280;margin:0;">Amount to Pay</p>
            <p style="font-size:28px;font-weight:700;color:#1f2937;margin:0;">₱{{ Number(selectedBilling?.total_due).toLocaleString() }}</p>
          </div>
          <div style="padding:20px 24px;">
            <div style="background:#f9fafb;border-radius:10px;padding:14px;margin-bottom:16px;">
              <p style="font-size:12px;font-weight:700;color:#374151;margin:0 0 10px 0;">Send payment to:</p>
              <template v-if="account.number">
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                  <span style="font-size:13px;color:#6b7280;">Number</span>
                  <span style="font-size:15px;font-weight:700;color:#1f2937;letter-spacing:1px;">{{ formatNumber(account.number) }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                  <span style="font-size:13px;color:#6b7280;">Name</span>
                  <span style="font-size:13px;font-weight:600;color:#1f2937;">{{ account.name || '—' }}</span>
                </div>
              </template>
              <p v-else style="font-size:13px;color:#dc2626;margin:0 0 8px 0;">No {{ paymentMethod }} account has been set up yet. Please pay at the Treasurer's Office.</p>
              <div style="display:flex;justify-content:space-between;">
                <span style="font-size:13px;color:#6b7280;">Amount</span>
                <span style="font-size:15px;font-weight:700;color:#2d6a2d;">₱{{ Number(selectedBilling?.total_due).toLocaleString() }}</span>
              </div>
            </div>
            <div style="margin-bottom:16px;">
              <label style="font-size:12px;font-weight:600;color:#374151;display:block;margin-bottom:6px;">Enter Reference Number after payment *</label>
              <input v-model="referenceNumber" type="text" inputmode="numeric" placeholder="e.g. 1234567890123" style="width:100%;padding:12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;" />
              <p style="font-size:11px;color:#9ca3af;margin:4px 0 0 0;">Copy the reference number from your {{ paymentMethod }} transaction</p>
            </div>
            <div style="display:flex;gap:10px;">
              <button @click="paymentMethod = ''" style="flex:1;background:#f3f4f6;color:#374151;border:none;padding:13px;border-radius:8px;cursor:pointer;font-size:14px;">← Back</button>
              <button @click="submitPayment" :disabled="submitting" style="flex:2;background:#2d6a2d;color:white;border:none;padding:13px;border-radius:8px;cursor:pointer;font-size:14px;font-weight:700;">
                {{ submitting ? 'Submitting...' : 'Submit Payment' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Receipt Modal -->
    <ReceiptModal v-if="receipt" :receipt="receipt" @close="receipt = null" />
  </div>
</template>

<script setup>
definePageMeta({ layout: 'tenant' })

const API = '/api-proxy'

const billings = ref([])
const payments = ref([])
const username = ref('')
const showPayModal = ref(false)
const selectedBilling = ref(null)
const paymentMethod = ref('')
const referenceNumber = ref('')
const submitting = ref(false)
const receipt = ref(null)

// ---------- Online payment (PayMongo) ----------
const route = useRoute()
const router = useRouter()
const redirecting = ref(false)

// Sends the tenant to PayMongo's secure checkout page
const startOnlineCheckout = async () => {
  redirecting.value = true
  const data = await apiSend(`${API}/my/checkout`, 'POST', { billing_id: selectedBilling.value.billing_id })
  if (!data) {
    redirecting.value = false
    refresh() // the bill may have been paid already
    return
  }
  window.location.href = data.checkout_url
}

// Runs when PayMongo sends the tenant back to this page
const handleCheckoutReturn = async () => {
  const result = route.query.checkout
  if (!result) return

  // Clean the address bar so refreshing the page doesn't repeat this
  router.replace('/tenant')

  if (result === 'cancelled') {
    alert('Payment cancelled. You were not charged.')
    return
  }

  const data = await apiSend(`${API}/my/checkout/confirm`, 'POST')
  await refresh()

  if (data?.recorded > 0) {
    alert('Payment received! Your receipt is now available under My Payments.')
  } else if (data) {
    alert("We haven't received confirmation from PayMongo yet. Please check again in a few minutes.")
  }
}

// GCash/Maya account details from Settings
const paymentInfo = ref({})

const account = computed(() => paymentMethod.value === 'Maya'
  ? { number: paymentInfo.value.maya_number, name: paymentInfo.value.maya_name }
  : { number: paymentInfo.value.gcash_number, name: paymentInfo.value.gcash_name }
)

// "09923935563" → "0992-393-5563"
const formatNumber = (n) => String(n || '').replace(/^(\d{4})(\d{3})(\d{4})$/, '$1-$2-$3')

const shortDate = (d) => d ? String(d).slice(0, 10) : '—'

const pendingCount = computed(() => billings.value.filter(b => b.status === 'Pending').length)
const overdueCount = computed(() => billings.value.filter(b => b.status === 'Overdue').length)
const totalDue = computed(() => billings.value
  .filter(b => b.status !== 'Paid')
  .reduce((sum, b) => sum + Number(b.total_due), 0)
)

const awaitingStyle = 'background:#eff6ff;color:#1d4ed8;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:500;'

const billingStatusStyle = (status) => ({
  Pending: 'background:#fef9c3;color:#854d0e;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;',
  Paid:    'background:#dcfce7;color:#166534;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;',
  Overdue: 'background:#fee2e2;color:#991b1b;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;',
}[status] || '')

// Friendlier labels for tenants
const paymentStatus = (status) => ({
  Pending:  { label: 'Awaiting Verification', style: 'background:#eff6ff;color:#1d4ed8;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;' },
  Verified: { label: 'Verified',              style: 'background:#dcfce7;color:#166534;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;' },
  Failed:   { label: 'Rejected',              style: 'background:#fee2e2;color:#991b1b;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;' },
}[status] || { label: status, style: '' })

const fetchBillings = async () => {
  const res = await apiFetch(`${API}/my/billings`)
  const data = await res.json()
  billings.value = data.data || []
}

const fetchPayments = async () => {
  const res = await apiFetch(`${API}/my/payments`)
  const data = await res.json()
  payments.value = data.data || []
}

const fetchPaymentInfo = async () => {
  const res = await apiFetch(`${API}/payment-info`)
  const data = await res.json()
  paymentInfo.value = data.data || {}
}

const refresh = () => Promise.all([fetchBillings(), fetchPayments()])

const selectMethod = (method) => {
  paymentMethod.value = method
  referenceNumber.value = ''
}

const openPayModal = (billing) => {
  selectedBilling.value = billing
  paymentMethod.value = ''
  referenceNumber.value = ''
  showPayModal.value = true
}

const closePayModal = () => {
  showPayModal.value = false
  selectedBilling.value = null
}

const submitPayment = async () => {
  if (!referenceNumber.value.trim()) return alert('Please enter your reference number!')

  submitting.value = true
  const data = await apiSend(`${API}/my/payments`, 'POST', {
    billing_id:       selectedBilling.value.billing_id,
    payment_method:   paymentMethod.value,
    reference_number: referenceNumber.value.trim(),
  })
  submitting.value = false

  if (!data) return
  alert(data.message)
  closePayModal()
  refresh()
}

const viewReceipt = async (p) => {
  const data = await apiSend(`${API}/my/receipts/${p.payment_id}`)
  if (data) receipt.value = data
}

onMounted(async () => {
  const user = JSON.parse(localStorage.getItem('user') || '{}')
  username.value = user.username || ''
  fetchPaymentInfo()
  await refresh()
  handleCheckoutReturn()
})
</script>