<template>
  <div class="app-shell">
    <!-- Dark backdrop behind the menu on phones -->
    <div v-if="sidebarOpen" class="sidebar-backdrop" @click="sidebarOpen = false"></div>

    <!-- Sidebar -->
    <aside class="sidebar" :class="{ open: sidebarOpen }">
      <div style="display: flex; flex-direction: column; align-items: center; padding: 20px 16px; border-bottom: 1px solid #1e5c1e;">
        <img src="/carmen_logo.jpg" alt="Carmen Logo" style="width: 64px; height: 64px; border-radius: 50%; margin-bottom: 8px; object-fit: cover;" />
        <h1 style="font-size: 13px; font-weight: 700; text-align: center; margin: 0; line-height: 1.3;">Carmen Public Market</h1>
        <p style="font-size: 11px; color: #86efac; text-align: center; margin: 4px 0 0 0;">Rental Billing System</p>
      </div>

      <nav class="sidebar-nav">
        <NuxtLink
          v-for="item in navItems"
          :key="item.path"
          :to="item.path"
          class="nav-link"
          active-class="active-link"
        >
          <UIcon :name="item.icon" /> {{ item.label }}
        </NuxtLink>
      </nav>

      <div style="padding: 12px 16px; border-top: 1px solid #1e5c1e; font-size: 11px; color: #86efac; text-align: center;">
        Bayan ng Carmen, Bohol
      </div>
    </aside>

    <!-- Main area -->
    <div class="app-body">
      <header class="app-header">
        <div style="display: flex; align-items: center; gap: 8px; min-width: 0;">
          <button class="menu-btn" aria-label="Open menu" @click="sidebarOpen = true">
            <UIcon name="i-lucide-menu" style="width: 22px; height: 22px;" />
          </button>
          <h2 class="page-title">{{ pageTitle }}</h2>
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
          <div class="hide-mobile" style="text-align: right;">
            <div style="font-size: 13px; font-weight: 600; color: #1f2937;">{{ user.username }}</div>
            <span v-if="user.role_name" :style="roleBadgeStyle">{{ user.role_name }}</span>
          </div>
          <button class="header-btn header-btn-light" title="Change Password" @click="showChangePassword = true">
            <UIcon name="i-lucide-key-round" /><span class="hide-mobile">Change Password</span>
          </button>
          <button class="header-btn header-btn-danger" title="Logout" @click="logout">
            <UIcon name="i-lucide-log-out" /><span class="hide-mobile">Logout</span>
          </button>
        </div>
      </header>

      <main class="app-main">
        <slot />
      </main>

      <ChangePasswordModal v-if="showChangePassword" @close="showChangePassword = false" />
    </div>
  </div>
</template>

<script setup>
const route = useRoute()
const router = useRouter()
const user = ref({})
const showChangePassword = ref(false)
const sidebarOpen = ref(false)

onMounted(() => {
  user.value = JSON.parse(localStorage.getItem('user') || '{}')
})

// Close the phone menu after tapping a page
watch(() => route.path, () => {
  sidebarOpen.value = false
})

const navItems = computed(() => navFor(user.value.role_name))

const pageTitle = computed(() => NAV_ITEMS.find(item => item.path === route.path)?.label || '')

const roleBadgeStyle = computed(() => {
  const colors = {
    Admin:     'background:#dcfce7;color:#166534;',
    Treasurer: 'background:#fef9c3;color:#854d0e;',
  }
  return (colors[user.value.role_name] || 'background:#f3f4f6;color:#374151;')
    + 'padding:1px 8px;border-radius:10px;font-size:11px;font-weight:500;'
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
.app-shell {
  display: flex;
  height: 100vh;
  overflow: hidden;
}

.sidebar {
  width: 260px;
  min-width: 260px;
  background-color: #2d6a2d;
  color: white;
  display: flex;
  flex-direction: column;
  box-shadow: 2px 0 8px rgba(0, 0, 0, 0.15);
}

.sidebar-nav {
  flex: 1;
  padding: 12px 10px;
  overflow-y: auto;
}

.sidebar-backdrop {
  display: none;
}

.app-body {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  min-width: 0;
}

.app-header {
  background: white;
  padding: 14px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
}

.page-title {
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.app-main {
  flex: 1;
  overflow-y: auto;
  padding: 24px;
  background: #f9fafb;
}

.menu-btn {
  display: none;
  background: none;
  border: none;
  color: #1f2937;
  cursor: pointer;
  padding: 4px;
}

.header-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: none;
  padding: 7px 12px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 12px;
}
.header-btn-light  { background: #f3f4f6; color: #374151; }
.header-btn-danger { background: #dc2626; color: white; }

/* Only sidebar links get these styles */
.nav-link {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 8px;
  text-decoration: none;
  color: white;
  font-size: 13px;
  margin-bottom: 4px;
  transition: background-color 0.15s;
}
.nav-link:hover {
  background-color: rgba(255, 255, 255, 0.1);
}
.nav-link.active-link {
  background-color: #1e5c1e;
}

/* Phones: sidebar slides in from the left */
@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    z-index: 950;
    transform: translateX(-100%);
    transition: transform 0.2s ease;
  }
  .sidebar.open {
    transform: translateX(0);
  }
  .sidebar-backdrop {
    display: block;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.4);
    z-index: 940;
  }
  .menu-btn {
    display: inline-flex;
  }
  .app-header {
    padding: 10px 12px;
  }
  .app-main {
    padding: 12px;
  }
}
</style>