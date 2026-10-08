<template>
  <div>
    <!-- Stats Cards -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px;">
      <div style="background: white; border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #2d6a2d;">
        <div style="background: #f0fdf4; padding: 12px; border-radius: 10px;">
          <UIcon name="i-lucide-users" style="color: #2d6a2d; width: 24px; height: 24px;" />
        </div>
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0;">Total Tenants</p>
          <p style="font-size: 28px; font-weight: 700; color: #1f2937; margin: 0;">{{ stats.tenants || 0 }}</p>
        </div>
      </div>

      <div style="background: white; border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #c8a020;">
        <div style="background: #fefce8; padding: 12px; border-radius: 10px;">
          <UIcon name="i-lucide-store" style="color: #c8a020; width: 24px; height: 24px;" />
        </div>
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0;">Total Stalls</p>
          <p style="font-size: 28px; font-weight: 700; color: #1f2937; margin: 0;">{{ stats.stalls || 0 }}</p>
        </div>
      </div>

      <div style="background: white; border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #3b82f6;">
        <div style="background: #eff6ff; padding: 12px; border-radius: 10px;">
          <UIcon name="i-lucide-file-text" style="color: #3b82f6; width: 24px; height: 24px;" />
        </div>
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0;">Pending Bills</p>
          <p style="font-size: 28px; font-weight: 700; color: #1f2937; margin: 0;">{{ stats.pending || 0 }}</p>
        </div>
      </div>

      <div style="background: white; border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid #dc2626;">
        <div style="background: #fef2f2; padding: 12px; border-radius: 10px;">
          <UIcon name="i-lucide-alert-circle" style="color: #dc2626; width: 24px; height: 24px;" />
        </div>
        <div>
          <p style="font-size: 12px; color: #6b7280; margin: 0;">Overdue</p>
          <p style="font-size: 28px; font-weight: 700; color: #1f2937; margin: 0;">{{ stats.overdue || 0 }}</p>
        </div>
      </div>
    </div>

    <!-- Welcome Card -->
    <div style="background: white; border-radius: 12px; padding: 40px; text-align: center; box-shadow: 0 1px 4px rgba(0,0,0,0.08);">
      <img src="/carmen_logo.jpg" alt="Logo" style="width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 16px; display: block; object-fit: cover;" />
      <h3 style="font-size: 20px; font-weight: 700; color: #2d6a2d; margin: 0 0 8px 0;">Welcome to Carmen Public Market</h3>
      <p style="color: #6b7280; margin: 0 0 24px 0; font-size: 14px;">Rental Fee Billing System — Bayan ng Carmen, Lalawigan ng Bohol</p>
      <div style="display: flex; justify-content: center; gap: 32px;">
        <div>
          <p style="font-size: 24px; font-weight: 700; color: #2d6a2d; margin: 0;">₱{{ Number(stats.collected || 0).toLocaleString() }}</p>
          <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Total Collected</p>
        </div>
        <div style="width: 1px; background: #e5e7eb;"></div>
        <div>
          <p style="font-size: 24px; font-weight: 700; color: #c8a020; margin: 0;">₱{{ Number(stats.totalPending || 0).toLocaleString() }}</p>
          <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Total Pending</p>
        </div>
        <div style="width: 1px; background: #e5e7eb;"></div>
        <div>
          <p style="font-size: 24px; font-weight: 700; color: #dc2626; margin: 0;">₱{{ Number(stats.totalOverdue || 0).toLocaleString() }}</p>
          <p style="font-size: 12px; color: #6b7280; margin: 4px 0 0 0;">Total Overdue</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const stats = ref({})
const API = '/api-proxy'

const fetchStats = async () => {
  const res = await apiFetch(`${API}/reports/summary`)
  const data = await res.json()
  stats.value = {
    tenants:      data.tenants?.total || 0,
    stalls:       data.stalls?.total || 0,
    pending:      data.billings?.pending || 0,
    overdue:      data.billings?.overdue || 0,
    collected:    data.financials?.total_collected || 0,
    totalPending: data.financials?.total_pending || 0,
    totalOverdue: data.financials?.total_overdue || 0,
  }
}

onMounted(fetchStats)
</script>