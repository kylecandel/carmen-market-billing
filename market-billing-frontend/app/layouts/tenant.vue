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
        <button class="tenant-btn tenant-btn-light" title="Change Password" @click="showChangePassword = true">
          <UIcon name="i-lucide-key-round" /><span class="hide-mobile">Change Password</span>
        </button>
        <button class="tenant-btn tenant-btn-danger" title="Logout" @click="logout">
          <UIcon name="i-lucide-log-out" /><span class="hide-mobile">Logout</span>
        </button>
      </div>
    </header>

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

onMounted(() => {
  const user = JSON.parse(localStorage.getItem('user') || '{}')
  username.value = user.username || ''
})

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
}

.tenant-btn {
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

.tenant-main {
  padding: 24px;
  max-width: 1000px;
  margin: 0 auto;
}

@media (max-width: 768px) {
  .tenant-header { padding: 10px 12px; }
  .tenant-main   { padding: 12px; }
}
</style>