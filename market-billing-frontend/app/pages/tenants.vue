<template>
  <div>
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0;">Tenant Management</h3>
      <button @click="openAddModal" style="background: #2d6a2d; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
        + Add Tenant
      </button>
    </div>

    <!-- Search and Filter -->
    <div style="display: flex; gap: 10px; margin-bottom: 16px;">
      <input v-model="search" type="text" placeholder="Search by name, username, stall, or contact..." style="flex: 1; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
      <select v-model="statusFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All statuses</option>
        <option value="Active">Active</option>
        <option value="Inactive">Inactive</option>
      </select>
    </div>

    <!-- Table -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Full Name</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Username</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stall / Business Type</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Contact</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filteredTenants.length === 0">
            <td colspan="6" style="padding: 40px; text-align: center; color: #9ca3af;">
              {{ tenants.length === 0 ? 'No tenants yet. Click "Add Tenant" to get started.' : 'No tenants match your search.' }}
            </td>
          </tr>
          <tr v-for="t in filteredTenants" :key="t.tenant_id" :style="t.status === 'Inactive' ? 'border-bottom: 1px solid #f3f4f6; opacity: 0.6;' : 'border-bottom: 1px solid #f3f4f6;'">
            <td style="padding: 12px 16px; color: #1f2937; font-weight: 500;">
              {{ t.full_name }}
              <div v-if="t.email" style="font-size: 11px; color: #9ca3af; font-weight: 400;">{{ t.email }}</div>
            </td>
            <td style="padding: 12px 16px;">
              <span v-if="t.username" style="background: #f3f4f6; padding: 3px 8px; border-radius: 6px; font-family: monospace; color: #374151;">{{ t.username }}</span>
              <span v-else style="color: #dc2626; font-size: 12px;">No login yet</span>
            </td>
            <td style="padding: 12px 16px; color: #6b7280;">
             {{ t.stalls || '—' }}
             <div v-if="t.business_type" style="font-size: 11px; color: #2d6a2d; font-weight: 500;">{{ t.business_type }}</div>
            </td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ t.contact_number || '—' }}</td>
            <td style="padding: 12px 16px;">
              <span :style="t.status === 'Active' ? 'background:#dcfce7;color:#166534;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;' : 'background:#f3f4f6;color:#6b7280;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:500;'">
                {{ t.status }}
              </span>
            </td>
            <td style="padding: 12px 16px; display: flex; gap: 6px; flex-wrap: wrap;">
              <button @click="openEditModal(t)" style="background: #c8a020; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Edit</button>
              <button @click="toggleStatus(t)" :style="t.status === 'Active' ? 'background:#6b7280;color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-size:12px;' : 'background:#2d6a2d;color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-size:12px;'">
                {{ t.status === 'Active' ? 'Deactivate' : 'Activate' }}
              </button>
              <button @click="deleteTenant(t)" style="background: #dc2626; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add/Edit Modal -->
    <div v-if="showModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000;">
      <div style="background: white; border-radius: 12px; padding: 28px; width: 500px; box-shadow: 0 8px 32px rgba(0,0,0,0.15); max-height: 90vh; overflow-y: auto;">
        <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 20px 0;">{{ isEditing ? 'Edit Tenant' : 'Add New Tenant' }}</h4>

        <p style="font-size: 12px; font-weight: 700; color: #2d6a2d; margin: 0 0 12px 0; text-transform: uppercase; letter-spacing: 0.5px;">Tenant Information</p>
        <div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px;">
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Full Name *</label>
            <input v-model="form.full_name" type="text" placeholder="Enter full name" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Email</label>
            <input v-model="form.email" type="email" placeholder="Enter email" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Contact Number</label>
            <input v-model="form.contact_number" type="text" placeholder="Enter contact number" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Address</label>
            <textarea v-model="form.address" placeholder="Enter address" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box; resize: vertical; height: 70px;"></textarea>
          </div>
        </div>

        <template v-if="!isEditing">
          <p style="font-size: 12px; font-weight: 700; color: #2d6a2d; margin: 0 0 12px 0; text-transform: uppercase; letter-spacing: 0.5px;">Stall Assignment</p>
          <div style="margin-bottom: 20px;">
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Assign Stall</label>
            <select v-model="form.stall_id" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="">— No stall yet —</option>
              <option v-for="s in availableStalls" :key="s.stall_id" :value="s.stall_id">
                Stall {{ s.stall_number }} — ₱{{ Number(s.rental_rate).toLocaleString() }}/month
              </option>
            </select>
            <p v-if="availableStalls.length === 0" style="font-size: 11px; color: #9ca3af; margin: 4px 0 0 0;">No vacant stalls. Add or free one on the Stalls page.</p>
          </div>
        </template>

        <p style="font-size: 12px; font-weight: 700; color: #2d6a2d; margin: 0 0 12px 0; text-transform: uppercase; letter-spacing: 0.5px;">Login Credentials</p>
        <p v-if="isEditing && !editingHasAccount" style="font-size: 12px; color: #dc2626; margin: 0 0 12px 0;">This tenant has no login yet. Set a username and password to create one.</p>
        <div style="display: flex; flex-direction: column; gap: 14px;">
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Username *</label>
            <input v-model="form.username" type="text" placeholder="Enter username" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">
              {{ isEditing && editingHasAccount ? 'New Password (leave blank to keep current)' : 'Password * (at least 6 characters)' }}
            </label>
            <input v-model="form.password" type="password" placeholder="Enter password" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 24px; justify-content: flex-end;">
          <button @click="closeModal" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Cancel</button>
          <button @click="saveTenant" :disabled="saving" style="background: #2d6a2d; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
            {{ saving ? 'Saving...' : (isEditing ? 'Update' : 'Create Tenant') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const tenants = ref([])
const availableStalls = ref([])
const showModal = ref(false)
const isEditing = ref(false)
const editingId = ref(null)
const editingHasAccount = ref(false)
const saving = ref(false)
const search = ref('')
const statusFilter = ref('')
const API = '/api-proxy'

const emptyForm = () => ({
  full_name: '',
  email: '',
  contact_number: '',
  address: '',
  username: '',
  password: '',
  stall_id: '',
})
const form = ref(emptyForm())

const filteredTenants = computed(() => {
  const q = search.value.trim().toLowerCase()
  return tenants.value.filter(t => {
    if (statusFilter.value && t.status !== statusFilter.value) return false
    if (!q) return true
    return [t.full_name, t.username, t.stalls, t.business_type, t.contact_number, t.email]
      .some(v => (v || '').toLowerCase().includes(q))
  })
})

// Sends a request and shows Laravel's message on error.
// Returns the response data, or null if it failed.
const send = async (url, method, body) => {
  const res = await apiFetch(url, {
    method,
    headers: body ? { 'Content-Type': 'application/json' } : {},
    body: body ? JSON.stringify(body) : undefined,
  })
  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    alert(data.message || 'Something went wrong.')
    return null
  }
  return data
}

const fetchTenants = async () => {
  const res = await apiFetch(`${API}/tenant-accounts`)
  const data = await res.json()
  tenants.value = data.data || []
}

const fetchAvailableStalls = async () => {
  const res = await apiFetch(`${API}/stalls`)
  const data = await res.json()
  availableStalls.value = (data.data || []).filter(s => s.status === 'Vacant' && !s.tenant_id)
}

const refresh = () => {
  fetchTenants()
  fetchAvailableStalls()
}

const openAddModal = () => {
  isEditing.value = false
  editingHasAccount.value = false
  form.value = emptyForm()
  showModal.value = true
}

const openEditModal = (t) => {
  isEditing.value = true
  editingId.value = t.tenant_id
  editingHasAccount.value = Boolean(t.username)
  form.value = {
    full_name: t.full_name || '',
    email: t.email || '',
    contact_number: t.contact_number || '',
    address: t.address || '',
    username: t.username || '',
    password: '',
    stall_id: '',
  }
  showModal.value = true
}

const closeModal = () => showModal.value = false

const saveTenant = async () => {
  if (!form.value.full_name.trim()) return alert('Full name is required!')
  if (!form.value.username.trim()) return alert('Username is required!')
  const needsPassword = !isEditing.value || !editingHasAccount.value
  if (needsPassword && !form.value.password) return alert('Password is required!')

  saving.value = true
  const data = isEditing.value
    ? await send(`${API}/tenant-accounts/${editingId.value}`, 'PUT', form.value)
    : await send(`${API}/tenant-accounts`, 'POST', form.value)
  saving.value = false

  if (!data) return
  closeModal()
  refresh()
}

const toggleStatus = async (t) => {
  const deactivating = t.status === 'Active'
  const question = deactivating
    ? `Deactivate ${t.full_name}?\n\nThey won't be able to log in, and their stall will become vacant. Their billing and payment records are kept.`
    : `Reactivate ${t.full_name}?\n\nThey will be able to log in again.`
  if (!confirm(question)) return

  const action = deactivating ? 'deactivate' : 'activate'
  const data = await send(`${API}/tenant-accounts/${t.tenant_id}/${action}`, 'POST')
  if (!data) return
  alert(data.message)
  refresh()
}

const deleteTenant = async (t) => {
  if (!confirm(`Permanently delete ${t.full_name} and their login account?\n\nThis only works for tenants with no billing records. Otherwise, use Deactivate.`)) return
  const data = await send(`${API}/tenant-accounts/${t.tenant_id}`, 'DELETE')
  if (!data) return
  refresh()
}

onMounted(refresh)
</script>