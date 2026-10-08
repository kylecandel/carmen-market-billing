<template>
  <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1100; padding: 16px;">
    <div style="background: white; border-radius: 12px; width: 420px; max-width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 8px 32px rgba(0,0,0,0.15);">

      <!-- Everything inside here is what gets printed -->
      <div ref="printArea" style="padding: 32px 32px 16px;">
        <div style="text-align: center; margin-bottom: 20px; border-bottom: 2px dashed #e5e7eb; padding-bottom: 20px;">
          <img :src="logoUrl" alt="Carmen Logo" style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover; margin-bottom: 8px;" />
          <h3 style="font-size: 15px; font-weight: 700; color: #2d6a2d; margin: 0;">Carmen Public Market</h3>
          <p style="font-size: 11px; color: #6b7280; margin: 2px 0 0 0;">Bayan ng Carmen, Lalawigan ng Bohol</p>
          <p style="font-size: 18px; font-weight: 700; color: #1f2937; margin: 12px 0 0 0;">OFFICIAL RECEIPT</p>
          <p style="font-size: 13px; color: #6b7280; margin: 2px 0 0 0;">{{ receipt.receipt_number }}</p>
        </div>

        <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px;">
          <div v-for="[label, value] in rows" :key="label" style="display: flex; justify-content: space-between; gap: 16px; font-size: 13px;">
            <span style="color: #6b7280;">{{ label }}:</span>
            <span style="color: #1f2937; font-weight: 500; text-align: right;">{{ value }}</span>
          </div>
        </div>

        <div style="background: #f0fdf4; border-radius: 8px; padding: 14px; text-align: center; margin-bottom: 16px;">
          <p style="font-size: 12px; color: #6b7280; margin: 0 0 4px 0;">TOTAL AMOUNT PAID</p>
          <p style="font-size: 28px; font-weight: 700; color: #2d6a2d; margin: 0;">₱{{ Number(receipt.total_amount).toLocaleString() }}</p>
        </div>

        <p style="text-align: center; font-size: 11px; color: #9ca3af; margin: 0;">Thank you for your payment!</p>
      </div>

      <div style="display: flex; gap: 10px; justify-content: center; padding: 0 32px 28px;">
        <button @click="printReceipt" style="background: #2d6a2d; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">🖨 Print / Save as PDF</button>
        <button @click="$emit('close')" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Close</button>
      </div>
    </div>
  </div>
</template>

<script setup>
const props = defineProps({
  receipt: { type: Object, required: true },
})
defineEmits(['close'])

const printArea = ref(null)

// Full URL so the logo also loads inside the print window
const logoUrl = import.meta.client ? `${window.location.origin}/carmen_logo.jpg` : '/carmen_logo.jpg'

// Only show rows that have a value
const rows = computed(() => [
  ['Tenant', props.receipt.tenant_name],
  ['Stall No.', props.receipt.stall_number],
  ['Billing Period', props.receipt.billing_period],
  ['Payment Method', props.receipt.payment_method],
  ['Reference No.', props.receipt.reference_number],
  ['Payment Date', props.receipt.payment_date],
  ['Received By', props.receipt.received_by],
  ['Date Issued', props.receipt.issue_date],
].filter(([, value]) => value))

const printReceipt = () => {
  const win = window.open('', '_blank', 'width=480,height=720')
  if (!win) return alert('Please allow pop-ups for this site to print the receipt.')

  win.document.write(`<!DOCTYPE html><html><head><title>Receipt ${props.receipt.receipt_number}</title><style>body{font-family:Arial,sans-serif;margin:0;padding:24px;}</style></head><body>${printArea.value.innerHTML}</body></html>`)
  win.document.close()

  // Wait for the logo to load before printing, otherwise it prints blank
  const images = [...win.document.images]
  Promise.all(images.map(img => img.complete ? null : new Promise(done => { img.onload = img.onerror = done })))
    .then(() => {
      win.focus()
      win.print()
    })
}
</script>