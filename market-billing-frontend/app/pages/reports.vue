<template>
  <div>
    <!-- Report controls (hidden when printing) -->
    <div class="no-print" style="background: white; border-radius: 12px; padding: 16px 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
      <div>
        <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Report type</label>
        <select v-model="mode" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
          <option value="month">Monthly</option>
          <option value="range">Custom date range</option>
        </select>
      </div>
      <div v-if="mode === 'month'">
        <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Month</label>
        <input v-model="month" type="month" style="padding: 7px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
      </div>
      <template v-else>
        <div>
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">From</label>
          <input v-model="from" type="date" :max="to" style="padding: 7px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
        </div>
        <div>
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">To</label>
          <input v-model="to" type="date" :min="from" style="padding: 7px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
        </div>
      </template>
      <button @click="loadReport" :disabled="loading" style="background: #2d6a2d; color: white; border: none; padding: 9px 18px; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">
        {{ loading ? 'Generating...' : 'Generate Report' }}
      </button>
      <button @click="printReport" :disabled="!report || loading" style="background: #3b82f6; color: white; border: none; padding: 9px 18px; border-radius: 8px; cursor: pointer; font-size: 13px;">
        🖨 Print / Save as PDF
      </button>
    </div>

    <p v-if="!report" style="text-align: center; color: #9ca3af; font-size: 13px; padding: 40px 0;">
      {{ loading ? 'Generating report...' : 'Choose a period and click Generate Report.' }}
    </p>

    <!-- The report itself: this is what gets printed -->
    <div v-else style="background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,0.08);">

      <!-- Report header -->
      <div style="display: flex; align-items: center; gap: 14px; border-bottom: 2px solid #2d6a2d; padding-bottom: 14px; margin-bottom: 20px;">
        <img src="/carmen_logo.jpg" style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover;" />
        <div style="flex: 1;">
          <p style="font-size: 12px; color: #6b7280; margin: 0;">Municipality of Carmen, Bohol</p>
          <h2 style="font-size: 18px; font-weight: 700; color: #1f2937; margin: 2px 0;">Carmen Public Market — Rental Collection Report</h2>
          <p style="font-size: 13px; color: #2d6a2d; font-weight: 600; margin: 0;">{{ periodLabel }}</p>
        </div>
        <div style="text-align: right; font-size: 11px; color: #6b7280;">
          Generated {{ generatedAt }}<br />by {{ username }}
        </div>
      </div>

      <!-- Summary -->
      <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 24px;">
        <div style="border: 1px solid #e5e7eb; border-left: 4px solid #2d6a2d; border-radius: 10px; padding: 14px;">
          <p style="font-size: 11px; color: #6b7280; margin: 0;">Total Collected</p>
          <p style="font-size: 20px; font-weight: 700; color: #2d6a2d; margin: 2px 0;">{{ peso(report.collections.total) }}</p>
          <p style="font-size: 11px; color: #9ca3af; margin: 0;">{{ report.collections.count }} payment(s)</p>
        </div>
        <div style="border: 1px solid #e5e7eb; border-left: 4px solid #3b82f6; border-radius: 10px; padding: 14px;">
          <p style="font-size: 11px; color: #6b7280; margin: 0;">Billed (due this period)</p>
          <p style="font-size: 20px; font-weight: 700; color: #1f2937; margin: 2px 0;">{{ peso(report.billings.total_billed) }}</p>
          <p style="font-size: 11px; color: #9ca3af; margin: 0;">{{ report.billings.count }} bill(s)</p>
        </div>
        <div style="border: 1px solid #e5e7eb; border-left: 4px solid #dc2626; border-radius: 10px; padding: 14px;">
          <p style="font-size: 11px; color: #6b7280; margin: 0;">Unpaid Balance</p>
          <p style="font-size: 20px; font-weight: 700; color: #dc2626; margin: 2px 0;">{{ peso(report.billings.unpaid_total) }}</p>
          <p style="font-size: 11px; color: #9ca3af; margin: 0;">{{ report.billings.unpaid_count }} bill(s), {{ report.billings.overdue_count }} overdue</p>
        </div>
        <div style="border: 1px solid #e5e7eb; border-left: 4px solid #c8a020; border-radius: 10px; padding: 14px;">
          <p style="font-size: 11px; color: #6b7280; margin: 0;">Collection Rate</p>
          <p style="font-size: 20px; font-weight: 700; color: #c8a020; margin: 2px 0;">{{ report.billings.collection_rate }}%</p>
          <p style="font-size: 11px; color: #9ca3af; margin: 0;">{{ peso(report.billings.paid_total) }} of {{ peso(report.billings.total_billed) }} paid</p>
        </div>
      </div>

      <!-- Breakdowns -->
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 24px;">
        <div class="avoid-break">
          <h4 style="font-size: 13px; font-weight: 700; color: #1f2937; margin: 0 0 8px 0;">Collections by Payment Method</h4>
          <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
            <thead>
              <tr style="background: #f9fafb;">
                <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Method</th>
                <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Payments</th>
                <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!report.collections.by_method.length">
                <td colspan="3" style="padding: 10px; text-align: center; color: #9ca3af;">No collections in this period.</td>
              </tr>
              <tr v-for="row in report.collections.by_method" :key="row.label" style="border-top: 1px solid #f3f4f6;">
                <td style="padding: 7px 10px; color: #1f2937;">{{ row.label }}</td>
                <td style="padding: 7px 10px; text-align: right; color: #6b7280;">{{ row.count }}</td>
                <td style="padding: 7px 10px; text-align: right; color: #1f2937; font-weight: 600;">{{ peso(row.total) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="avoid-break">
          <h4 style="font-size: 13px; font-weight: 700; color: #1f2937; margin: 0 0 8px 0;">Collections by Market Section</h4>
          <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
            <thead>
              <tr style="background: #f9fafb;">
                <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Section</th>
                <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Payments</th>
                <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!report.collections.by_section.length">
                <td colspan="3" style="padding: 10px; text-align: center; color: #9ca3af;">No collections in this period.</td>
              </tr>
              <tr v-for="row in report.collections.by_section" :key="row.label" style="border-top: 1px solid #f3f4f6;">
                <td style="padding: 7px 10px; color: #1f2937;">{{ row.label }}</td>
                <td style="padding: 7px 10px; text-align: right; color: #6b7280;">{{ row.count }}</td>
                <td style="padding: 7px 10px; text-align: right; color: #1f2937; font-weight: 600;">{{ peso(row.total) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Collection register -->
      <h4 style="font-size: 13px; font-weight: 700; color: #1f2937; margin: 0 0 8px 0;">Collection Register</h4>
      <table style="width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 24px;">
        <thead>
          <tr style="background: #f9fafb;">
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">#</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Date</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">OR / Ref No.</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Tenant</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Stall</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Period</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Method</th>
            <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Amount</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!report.collections.register.length">
            <td colspan="8" style="padding: 14px; text-align: center; color: #9ca3af;">No payments received in this period.</td>
          </tr>
          <tr v-for="(p, i) in report.collections.register" :key="i" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 7px 10px; color: #9ca3af;">{{ i + 1 }}</td>
            <td style="padding: 7px 10px; color: #6b7280;">{{ fmtDate(p.payment_date) }}</td>
            <td style="padding: 7px 10px; color: #1f2937; font-family: monospace;">{{ p.reference || '—' }}</td>
            <td style="padding: 7px 10px; color: #1f2937;">{{ p.tenant_name || '—' }}</td>
            <td style="padding: 7px 10px; color: #6b7280;">{{ p.stall_number || '—' }}</td>
            <td style="padding: 7px 10px; color: #6b7280;">{{ p.billing_period || '—' }}</td>
            <td style="padding: 7px 10px; color: #6b7280;">{{ p.payment_method }}</td>
            <td style="padding: 7px 10px; text-align: right; color: #1f2937; font-weight: 600;">{{ peso(p.amount_paid) }}</td>
          </tr>
          <tr v-if="report.collections.register.length" style="border-top: 2px solid #1f2937;">
            <td colspan="7" style="padding: 8px 10px; text-align: right; font-weight: 700; color: #1f2937;">Total Collected</td>
            <td style="padding: 8px 10px; text-align: right; font-weight: 700; color: #2d6a2d;">{{ peso(report.collections.total) }}</td>
          </tr>
        </tbody>
      </table>

      <!-- Unpaid and overdue bills -->
      <h4 style="font-size: 13px; font-weight: 700; color: #dc2626; margin: 0 0 8px 0;">Unpaid and Overdue Bills</h4>
      <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
        <thead>
          <tr style="background: #fef2f2;">
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Tenant</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Stall</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Period</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Due Date</th>
            <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Days Late</th>
            <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Rent</th>
            <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Penalty</th>
            <th style="padding: 7px 10px; text-align: right; color: #6b7280;">Balance</th>
            <th style="padding: 7px 10px; text-align: left; color: #6b7280;">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!report.billings.unpaid_items.length">
            <td colspan="9" style="padding: 14px; text-align: center; color: #9ca3af;">All bills due in this period are paid.</td>
          </tr>
          <tr v-for="(b, i) in report.billings.unpaid_items" :key="i" style="border-top: 1px solid #f3f4f6;">
            <td style="padding: 7px 10px; color: #1f2937;">{{ b.tenant_name || '—' }}</td>
            <td style="padding: 7px 10px; color: #6b7280;">{{ b.stall_number || '—' }}</td>
            <td style="padding: 7px 10px; color: #6b7280;">{{ b.billing_period }}</td>
            <td style="padding: 7px 10px; color: #6b7280;">{{ fmtDate(b.due_date) }}</td>
            <td style="padding: 7px 10px; text-align: right;" :style="b.days_late > 0 ? 'color: #dc2626; font-weight: 600;' : 'color: #9ca3af;'">{{ b.days_late || '—' }}</td>
            <td style="padding: 7px 10px; text-align: right; color: #6b7280;">{{ peso(b.amount_due) }}</td>
            <td style="padding: 7px 10px; text-align: right; color: #dc2626;">{{ b.penalty_amount > 0 ? peso(b.penalty_amount) : '—' }}</td>
            <td style="padding: 7px 10px; text-align: right; color: #1f2937; font-weight: 600;">{{ peso(b.balance) }}</td>
            <td style="padding: 7px 10px;" :style="b.status === 'Overdue' ? 'color: #dc2626; font-weight: 600;' : 'color: #854d0e;'">{{ b.status }}</td>
          </tr>
          <tr v-if="report.billings.unpaid_items.length" style="border-top: 2px solid #1f2937;">
            <td colspan="7" style="padding: 8px 10px; text-align: right; font-weight: 700; color: #1f2937;">Total Unpaid</td>
            <td style="padding: 8px 10px; text-align: right; font-weight: 700; color: #dc2626;">{{ peso(report.billings.unpaid_total) }}</td>
            <td></td>
          </tr>
        </tbody>
      </table>

      <!-- Signatures -->
      <div class="avoid-break" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 48px; margin-top: 48px;">
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0 0 40px 0;">Prepared by:</p>
          <div style="border-top: 1px solid #1f2937; padding-top: 4px; font-size: 11px; color: #6b7280;">Signature over printed name</div>
          <div style="font-size: 12px; color: #1f2937; font-weight: 600;">Market Collector / Treasurer's Office</div>
        </div>
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0 0 40px 0;">Noted by:</p>
          <div style="border-top: 1px solid #1f2937; padding-top: 4px; font-size: 11px; color: #6b7280;">Signature over printed name</div>
          <div style="font-size: 12px; color: #1f2937; font-weight: 600;">Market Supervisor / Municipal Treasurer</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const API = '/api-proxy'

const pad = (n) => String(n).padStart(2, '0')
const toISO = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const now = new Date()

const mode = ref('month')
const month = ref(`${now.getFullYear()}-${pad(now.getMonth() + 1)}`)
const from = ref(toISO(new Date(now.getFullYear(), now.getMonth(), 1)))
const to = ref(toISO(now))

const report = ref(null)
const loading = ref(false)
const username = ref('')
const generatedAt = ref('')
const periodLabel = ref('')

// The PDF's default file name comes from the page title
useHead({
  title: computed(() => report.value ? `Collection Report - ${periodLabel.value}` : 'Reports'),
})

const peso = (n) => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const fmtDate = (d) => d
  ? new Date(String(d).replace(' ', 'T')).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
  : '—'

// Turns the chosen month or dates into { from, to, label }
const chosenPeriod = () => {
  if (mode.value === 'month') {
    const [y, m] = month.value.split('-').map(Number)
    return {
      from: `${month.value}-01`,
      to: toISO(new Date(y, m, 0)),
      label: new Date(y, m - 1, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' }),
    }
  }
  return { from: from.value, to: to.value, label: `${fmtDate(from.value)} – ${fmtDate(to.value)}` }
}

const loadReport = async () => {
  const period = chosenPeriod()
  if (!period.from || !period.to) return alert('Please choose the report period.')
  if (period.from > period.to) return alert('The start date must be on or before the end date.')

  loading.value = true
  const data = await apiSend(`${API}/reports?from=${period.from}&to=${period.to}`)
  loading.value = false

  if (!data) return
  report.value = data
  periodLabel.value = period.label
  generatedAt.value = new Date().toLocaleString('en-US', {
    month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit',
  })
}

const printReport = () => window.print()

onMounted(() => {
  const user = JSON.parse(localStorage.getItem('user') || '{}')
  username.value = user.username || ''
  loadReport()
})
</script>