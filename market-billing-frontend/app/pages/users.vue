<template>
  <div>
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
      <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0;">User Accounts</h3>
      <button @click="openAddModal" style="background: #2d6a2d; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">+ Add Staff Account</button>
    </div>
    <p style="font-size: 13px; color: #6b7280; margin: 0 0 16px 0;">
      Staff accounts are created here. Tenant logins are created and edited from the Tenants page.
    </p>

    <!-- Search and Filters -->
    <div style="display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap;">
      <input v-model="search" type="text" placeholder="Search by username, email, or tenant..." style="flex: 1; min-width: 200px; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
      <select v-model="roleFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All roles</option>
        <option value="Admin">Admin</option>
        <option value="Treasurer">Treasurer</option>
        <option value="Tenant">Tenant</option>
      </select>
      <select v-model="statusFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All statuses</option>
        <option value="Active">Active</option>
        <option value="Locked">Locked</option>
        <option value="Inactive">Inactive</option>
      </select>
    </div>

    <!-- Table -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Username</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Role</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Linked Tenant</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Last Login</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filteredUsers.length === 0">
            <td colspan="6" style="padding: 40px; text-align: center; color: #9ca3af;">No accounts match your search.</td>
          </tr>
          <tr v-for="u in filteredUsers" :key="u.user_id" style="border-bottom: 1px solid #f3f4f6;">
            <td style="padding: 12px 16px;">
              <span style="font-family: monospace; color: #1f2937; font-weight: 600;">{{ u.username }}</span>
              <span v-if="u.is_self" style="background: #eff6ff; color: #1d4ed8; padding: 1px 6px; border-radius: 8px; font-size: 10px; margin-left: 6px;">You</span>
              <div v-if="u.email" style="font-size: 11px; color: #9ca3af;">{{ u.email }}</div>
            </td>
            <td style="padding: 12px 16px;"><span :style="roleStyle(u.role_name)">{{ u.role_name }}</span></td>
            <td style="padding: 12px 16px; color: #6b7280;">
              {{ u.tenant_name || '—' }}
              <div v-if="u.tenant_name && u.tenant_status !== 'Active'" style="font-size: 11px; color: #dc2626;">Tenant inactive</div>
            </td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ u.last_login ? String(u.last_login).slice(0, 16) : 'Never' }}</td>
            <td style="padding: 12px 16px;"><span :style="statusStyle(u.status)">{{ u.status }}</span></td>
            <td style="padding: 12px 16px;">
              <div v-if="!u.is_self" style="display: flex; gap: 6px; flex-wrap: wrap;">
                <button v-if="u.role_name !== 'Tenant'" @click="openEditModal(u)" style="background: #c8a020; color: white; border: none; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12px;">Edit</button>
                <button @click="resetPassword(u)" style="background: #3b82f6; color: white; border: none; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12px;">Reset Password</button>
                <button v-if="u.status === 'Locked'" @click="unlock(u)" style="background: #2d6a2d; color: white; border: none; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12px;">Unlock</button>
                <button v-else-if="u.status === 'Active'" @click="lock(u)" style="background: #6b7280; color: white; border: none; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12px;">Lock</button>
              </div>
              <span v-else style="font-size: 12px; color: #9ca3af;">Use Change Password</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add/Edit Staff Modal -->
    <div v-if="showModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000;">
      <div style="background: white; border-radius: 12px; padding: 28px; width: 440px; box-shadow: 0 8px 32px rgba(0,0,0,0.15);">
        <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 20px 0;">{{ editingId ? 'Edit Staff Account' : 'Add Staff Account' }}</h4>

        <div style="display: flex; flex-direction: column; gap: 14px;">
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Role *</label>
            <select v-model="form.role" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="Treasurer">Treasurer</option>
              <option value="Admin">Admin</option>
            </select>
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Username *</label>
            <input v-model="form.username" type="text" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Email</label>
            <input v-model="form.email" type="email" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div v-if="!editingId">
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Initial Password * (at least 8 characters)</label>
            <input v-model="form.password" type="password" autocomplete="new-password" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
            <p style="font-size: 11px; color: #9ca3af; margin: 4px 0 0 0;">Ask them to change it with "Change Password" after their first login.</p>
          </div>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 24px; justify-content: flex-end;">
          <button @click="showModal = false" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Cancel</button>
          <button @click="saveUser" :disabled="saving" style="background: #2d6a2d; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
            {{ saving ? 'Saving...' : (editingId ? 'Update' : 'Create Account') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Temporary Password Modal (shown once after a reset) -->
    <div v-if="tempPassword" style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000;">
      <div style="background: white; border-radius: 12px; padding: 28px; width: 420px; box-shadow: 0 8px 32px rgba(0,0,0,0.15); text-align: center;">
        <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 8px 0;">Temporary Password</h4>
        <p style="font-size: 13px; color: #6b7280; margin: 0 0 16px 0;">For <strong>{{ tempPassword.username }}</strong>. This is shown only once.</p>
        <div style="background: #f9fafb; border: 1px dashed #d1d5db; border-radius: 8px; padding: 14px; font-family: monospace; font-size: 20px; font-weight: 700; letter-spacing: 1px; color: #1f2937; margin-bottom: 12px;">
          {{ tempPassword.password }}
        </div>
        <p style="font-size: 12px; color: #6b7280; margin: 0 0 20px 0;">Give it to the user and ask them to change it with "Change Password" after logging in.</p>
        <div style="display: flex; gap: 10px; justify-content: center;">
          <button @click="copyTempPassword" style="background: #3b82f6; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">{{ copied ? 'Copied!' : 'Copy' }}</button>
          <button @click="tempPassword = null" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Done</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const API = '/api-proxy'

const users = ref([])
const showModal = ref(false)
const editingId = ref(null)
const saving = ref(false)
const search = ref('')
const roleFilter = ref('')
const statusFilter = ref('')
const tempPassword = ref(null) // { username, password }
const copied = ref(false)

const emptyForm = () => ({ role: 'Treasurer', username: '', email: '', password: '' })
const form = ref(emptyForm())

const filteredUsers = computed(() => {
  const q = search.value.trim().toLowerCase()
  return users.value.filter(u => {
    if (roleFilter.value && u.role_name !== roleFilter.value) return false
    if (statusFilter.value && u.status !== statusFilter.value) return false
    if (!q) return true
    return [u.username, u.email, u.tenant_name]
      .some(v => String(v || '').toLowerCase().includes(q))
  })
})

const roleStyle = (role) => ({
  Admin:     'background: #dcfce7; color: #166534;',
  Treasurer: 'background: #fef9c3; color: #854d0e;',
  Tenant:    'background: #eff6ff; color: #1d4ed8;',
}[role] || 'background: #f3f4f6; color: #374151;') + 'padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;'

const statusStyle = (status) => ({
  Active:   'background: #dcfce7; color: #166534;',
  Locked:   'background: #fee2e2; color: #991b1b;',
  Inactive: 'background: #f3f4f6; color: #6b7280;',
}[status] || '') + 'padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;'

const fetchUsers = async () => {
  const res = await apiFetch(`${API}/users`)
  const data = await res.json()
  users.value = data.data || []
}

const openAddModal = () => {
  editingId.value = null
  form.value = emptyForm()
  showModal.value = true
}

const openEditModal = (u) => {
  editingId.value = u.user_id
  form.value = { role: u.role_name, username: u.username, email: u.email || '', password: '' }
  showModal.value = true
}

const saveUser = async () => {
  if (!form.value.username.trim()) return alert('Username is required!')
  if (!editingId.value && form.value.password.length < 8) return alert('The initial password must be at least 8 characters.')

  saving.value = true
  const data = editingId.value
    ? await apiSend(`${API}/users/${editingId.value}`, 'PUT', form.value)
    : await apiSend(`${API}/users`, 'POST', form.value)
  saving.value = false

  if (!data) return
  showModal.value = false
  alert(data.message)
  fetchUsers()
}

const lock = async (u) => {
  if (!confirm(`Lock "${u.username}"? They will be logged out and won't be able to log in until unlocked.`)) return
  const data = await apiSend(`${API}/users/${u.user_id}/lock`, 'POST')
  if (!data) return
  alert(data.message)
  fetchUsers()
}

const unlock = async (u) => {
  const data = await apiSend(`${API}/users/${u.user_id}/unlock`, 'POST')
  if (!data) return
  alert(data.message)
  fetchUsers()
}

const resetPassword = async (u) => {
  if (!confirm(`Reset the password for "${u.username}"? Their current password will stop working.`)) return
  const data = await apiSend(`${API}/users/${u.user_id}/reset-password`, 'POST')
  if (!data) return
  copied.value = false
  tempPassword.value = { username: data.username, password: data.temporary_password }
}

const copyTempPassword = async () => {
  try {
    await navigator.clipboard.writeText(tempPassword.value.password)
    copied.value = true
  } catch (e) {
    alert('Could not copy automatically. Please select and copy it manually.')
  }
}

onMounted(fetchUsers)
</script>