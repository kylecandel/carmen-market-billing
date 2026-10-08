<template>
  <div style="max-width: 760px;">
    <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0 0 4px 0;">System Settings</h3>
    <p style="font-size: 13px; color: #6b7280; margin: 0 0 24px 0;">Changes apply to new billings and new overdue checks. Existing records are not changed.</p>

    <div v-if="loading" style="color: #9ca3af; font-size: 13px;">Loading settings...</div>

    <template v-else>
      <!-- Billing -->
      <div style="background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px;">
        <h4 style="font-size: 14px; font-weight: 700; color: #2d6a2d; margin: 0 0 16px 0; text-transform: uppercase; letter-spacing: 0.5px;">Billing</h4>

        <div style="margin-bottom: 20px;">
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Due day of the month</label>
          <select v-model.number="form.due_day" style="width: 100%; max-width: 320px; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
            <option :value="0">Last day of the month</option>
            <option v-for="d in 28" :key="d" :value="d">Every {{ ordinal(d) }} of the month</option>
          </select>
          <p style="font-size: 12px; color: #2d6a2d; margin: 6px 0 0 0;">Bills generated this month ({{ currentMonthLabel }}) will be due on <strong>{{ previewDueDate }}</strong>.</p>
          <p style="font-size: 11px; color: #9ca3af; margin: 4px 0 0 0;">Generate monthly billings before the due day each month.</p>
        </div>

        <div>
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Late payment penalty (%)</label>
          <input v-model.number="form.penalty_rate" type="number" min="0" max="100" step="0.5" style="width: 100%; max-width: 160px; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
          <p style="font-size: 12px; color: #2d6a2d; margin: 6px 0 0 0;">Example: a ₱1,000 bill paid late gets a <strong>₱{{ examplePenalty }}</strong> penalty.</p>
        </div>
      </div>

      <!-- Online payment accounts -->
      <div style="background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px;">
        <h4 style="font-size: 14px; font-weight: 700; color: #2d6a2d; margin: 0 0 4px 0; text-transform: uppercase; letter-spacing: 0.5px;">Online Payment Accounts</h4>
        <p style="font-size: 12px; color: #6b7280; margin: 0 0 16px 0;">Shown to tenants when they pay through GCash or Maya. Leave a number blank to hide that option's details.</p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #1d4ed8; display: block; margin-bottom: 4px;">GCash number</label>
            <input v-model="form.gcash_number" type="text" placeholder="09XXXXXXXXX" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #1d4ed8; display: block; margin-bottom: 4px;">GCash account name</label>
            <input v-model="form.gcash_name" type="text" placeholder="Name on the GCash account" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #7e22ce; display: block; margin-bottom: 4px;">Maya number</label>
            <input v-model="form.maya_number" type="text" placeholder="09XXXXXXXXX" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #7e22ce; display: block; margin-bottom: 4px;">Maya account name</label>
            <input v-model="form.maya_name" type="text" placeholder="Name on the Maya account" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
        </div>
      </div>

      <div style="display: flex; justify-content: flex-end;">
        <button @click="save" :disabled="saving" style="background: #2d6a2d; color: white; border: none; padding: 10px 24px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">
          {{ saving ? 'Saving...' : 'Save Settings' }}
        </button>
      </div>
    </template>
  </div>
</template>

<script setup>
const API = '/api-proxy'

const loading = ref(true)
const saving = ref(false)
const form = ref({
  due_day: 0,
  penalty_rate: 25,
  gcash_number: '',
  gcash_name: '',
  maya_number: '',
  maya_name: '',
})

// 1 → "1st", 2 → "2nd", 23 → "23rd"
const ordinal = (n) => {
  const s = ['th', 'st', 'nd', 'rd']
  const v = n % 100
  return n + (s[(v - 20) % 10] || s[v] || s[0])
}

const now = new Date()
const currentMonthLabel = now.toLocaleDateString('en-US', { month: 'long', year: 'numeric' })

const previewDueDate = computed(() => {
  const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0).getDate()
  const day = form.value.due_day === 0 ? lastDay : Math.min(form.value.due_day, lastDay)
  return new Date(now.getFullYear(), now.getMonth(), day)
    .toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })
})

const examplePenalty = computed(() => (1000 * Number(form.value.penalty_rate || 0) / 100).toLocaleString())

const applyValues = (values) => {
  form.value = {
    due_day: Number(values.due_day || 0),
    penalty_rate: Number(values.penalty_rate || 0),
    gcash_number: values.gcash_number || '',
    gcash_name: values.gcash_name || '',
    maya_number: values.maya_number || '',
    maya_name: values.maya_name || '',
  }
}

const load = async () => {
  const res = await apiFetch(`${API}/settings`)
  const data = await res.json()
  applyValues(data.data || {})
  loading.value = false
}

const save = async () => {
  saving.value = true
  const data = await apiSend(`${API}/settings`, 'PUT', form.value)
  saving.value = false
  if (!data) return
  applyValues(data.data)
  alert(data.message)
}

onMounted(load)
</script>