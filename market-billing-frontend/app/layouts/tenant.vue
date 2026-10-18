<template>
  <div style="min-height: 100vh; background: #f9fafb;">
    <header class="tenant-header">
      <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
        <img src="/carmen_logo.jpg" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; flex-shrink: 0;" />
        <div style="min-width: 0;">
          <p style="font-size: 14px; font-weight: 700; color: white; margin: 0; white-space: nowrap;">Carmen Public Market</p>
          <p style="font-size: 11px; color: #86efac; margin: 0;">Tenant Portal</p>
        </div>
      </div>

      <div style="display: flex; align-items: center; gap: 8px;">
        <span class="hide-mobile" style="font-size: 13px; color: white;">{{ username }}</span>

        <!-- Notifications -->
        <div style="position: relative;">
          <button class="tenant-btn tenant-btn-light" title="Notifications" @click="toggleNotifications">
            <UIcon name="i-lucide-bell" />
            <span v-if="unreadCount > 0" class="notif-badge">{{ unreadCount > 9 ? '9+' : unreadCount }}</span>
          </button>

          <div v-if="showNotifications" class="notif-panel">
            <div style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 13px; font-weight: 700; color: #1f2937;">Notifications</div>
            <p v-if="!notifications.length" style="padding: 24px 14px; margin: 0; text-align: center; font-size: 13px; color: #9ca3af;">No notifications yet.</p>
            <div v-for="n in notifications" :key="n.notification_id" class="notif-item" :class="{ 'notif-unread': !n.read_at }">
              <div style="display: flex; gap: 10px;">
                <span style="font-size: 16px; line-height: 1.2;">{{ icon(n.type) }}</span>
                <div style="min-width: 0;">
                  <p style="margin: 0; font-size: 13px; font-weight: 600; color: #1f2937;">{{ n.title }}</p>
                  <p style="margin: 2px 0 0 0; font-size: 12px; color: #4b5563; line-height: 1.4;">{{ n.message }}</p>
                  <p style="margin: 4px 0 0 0; font-size: 11px; color: #9ca3af;">{{ timeAgo(n.created_at) }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <button class="tenant-btn tenant-btn-light" title="Change Password" @click="showChangePassword = true">
          <UIcon name="i-lucide-key-round" /><span class="hide-mobile">Change Password</span>
        </button>
        <button class="tenant-btn tenant-btn-danger" title="Logout" @click="logout">
          <UIcon name="i-lucide-log-out" /><span class="hide-mobile">Logout</span>
        </button>
      </div>
    </header>

    <!-- Clicking anywhere else closes the notifications panel -->
    <div v-if="showNotifications" class="notif-backdrop" @click="showNotifications = false"></div>

    <main class="tenant-main">
      <slot />
    </main>

    <ChangePasswordModal v-if="showChangePassword" @close="showChangePassword = false" />
  </div>
</template>

<script setup>
const router = useRouter()
const username = ref('')
const showChangePassword = ref(false)

// ---------- Notifications ----------
const notifications = ref([])
const unreadCount = ref(0)
const showNotifications = ref(false)
let pollTimer = null

const fetchNotifications = async () => {
  try {
    const res = await apiFetch('/api-proxy/my/notifications')
    if (!res.ok) return
    const data = await res.json()
    notifications.value = data.data || []
    unreadCount.value = data.unread_count || 0
  } catch (e) {
    // Ignore: the next check will try again
  }
}

const toggleNotifications = async () => {
  showNotifications.value = !showNotifications.value
  if (!showNotifications.value) return

  await fetchNotifications()

  if (unreadCount.value > 0) {
    // Clear the badge now; new ones stay highlighted until the panel is opened again
    unreadCount.value = 0
    apiFetch('/api-proxy/my/notifications/read', { method: 'POST' }).catch(() => {})
  }
}

const icon = (type) => ({
  bill_issued: '🧾',
  due_soon: '⏰',
  bill_overdue: '⚠️',
  payment_confirmed: '✅',
  payment_rejected: '❌',
}[type] || '🔔')

const timeAgo = (value) => {
  if (!value) return ''
  const then = new Date(String(value).replace(' ', 'T'))
  const minutes = Math.floor((Date.now() - then.getTime()) / 60000)
  if (minutes < 1) return 'Just now'
  if (minutes < 60) return `${minutes} min ago`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return `${hours} hr ago`
  const days = Math.floor(hours / 24)
  if (days < 7) return `${days} day${days === 1 ? '' : 's'} ago`
  return then.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

onMounted(() => {
  const user = JSON.parse(localStorage.getItem('user') || '{}')
  username.value = user.username || ''
  fetchNotifications()
  pollTimer = setInterval(fetchNotifications, 60000) // check for new ones every minute
})

onBeforeUnmount(() => clearInterval(pollTimer))

const logout = async () => {
  try {
    await apiFetch('/api-proxy/auth/logout', { method: 'POST' })
  } catch (e) {
    // Log out locally even if the server request fails
  } finally {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    router.push('/')
  }
}
</script>

<style>
.tenant-header {
  background: #2d6a2d;
  padding: 14px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
  position: relative;
  z-index: 960;
}

.tenant-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 12px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 12px;
}
.tenant-btn-light  { background: rgba(255, 255, 255, 0.15); color: white; border: 1px solid rgba(255, 255, 255, 0.3); }
.tenant-btn-danger { background: #dc2626; color: white; border: none; }

.notif-badge {
  position: absolute;
  top: -6px;
  right: -6px;
  min-width: 18px;
  height: 18px;
  padding: 0 4px;
  box-sizing: border-box;
  border-radius: 9px;
  background: #dc2626;
  color: white;
  font-size: 10px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.notif-panel {
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  width: 340px;
  max-height: 420px;
  overflow-y: auto;
  background: white;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  z-index: 970;
}
.notif-item   { padding: 12px 14px; border-bottom: 1px solid #f3f4f6; }
.notif-unread { background: #f0fdf4; }

.notif-backdrop {
  position: fixed;
  inset: 0;
  z-index: 940;
}

.tenant-main {
  padding: 24px;
  max-width: 1000px;
  margin: 0 auto;
}

@media screen and (max-width: 768px) {
  .tenant-header { padding: 10px 12px; }
  .tenant-main   { padding: 12px; }

  /* On phones the panel spans the screen width instead of hanging off the bell */
  .notif-panel {
    position: fixed;
    top: 60px;
    left: 12px;
    right: 12px;
    width: auto;
  }
}
</style>