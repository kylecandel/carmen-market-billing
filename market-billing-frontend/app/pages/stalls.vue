<template>
  <div>
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0;">Stall Management</h3>
      <button @click="openAddModal" style="background: #2d6a2d; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
        + Add Stall
      </button>
    </div>

    <!-- Search and Filters -->
    <div style="display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap;">
      <input v-model="search" type="text" placeholder="Search by stall number, tenant, section, or location..." style="flex: 1; min-width: 220px; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;" />
      <select v-model="sectionFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All sections</option>
        <option v-for="sec in sections" :key="sec.section_id" :value="sec.section_id">{{ sec.name }}</option>
      </select>
      <select v-model="statusFilter" style="padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <option value="">All statuses</option>
        <option value="Occupied">Occupied</option>
        <option value="Vacant">Vacant</option>
        <option value="Maintenance">Maintenance</option>
      </select>
    </div>

    <!-- Table -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stall No.</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Section</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Area</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Monthly Rent</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Tenant</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Status</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filteredStalls.length === 0">
            <td colspan="7" style="padding: 40px; text-align: center; color: #9ca3af;">
              {{ stalls.length === 0 ? 'No stalls yet. Click "Add Stall" to get started.' : 'No stalls match your search.' }}
            </td>
          </tr>
          <tr v-for="s in filteredStalls" :key="s.stall_id" style="border-bottom: 1px solid #f3f4f6;">
            <td style="padding: 12px 16px; color: #1f2937; font-weight: 500;">
              {{ s.stall_number }}
              <div v-if="s.location" style="font-size: 11px; color: #9ca3af; font-weight: 400;">{{ s.location }}</div>
            </td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ s.section_name || '—' }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ s.area_sqm ? Number(s.area_sqm) + ' sq.m' : '—' }}</td>
            <td style="padding: 12px 16px;">
              <span style="color: #1f2937; font-weight: 600;">₱{{ Number(s.rental_rate).toLocaleString() }}</span>
              <div v-if="s.area_sqm && s.rate_per_sqm" style="font-size: 11px; color: #9ca3af;">{{ Number(s.area_sqm) }} sq.m × ₱{{ Number(s.rate_per_sqm) }}</div>
              <div v-else style="font-size: 11px; color: #dc2626;">Set section and area</div>
            </td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ s.tenant_name || '— Vacant —' }}</td>
            <td style="padding: 12px 16px;"><span :style="statusStyle(s.status)">{{ s.status }}</span></td>
            <td style="padding: 12px 16px;">
              <div style="display: flex; gap: 8px;">
                <button @click="openEditModal(s)" style="background: #c8a020; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Edit</button>
                <button @click="deleteStall(s)" style="background: #dc2626; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Delete</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add/Edit Modal -->
    <div v-if="showModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000;">
      <div style="background: white; border-radius: 12px; padding: 28px; width: 480px; box-shadow: 0 8px 32px rgba(0,0,0,0.15); max-height: 90vh; overflow-y: auto;">
        <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 20px 0;">{{ isEditing ? 'Edit Stall' : 'Add New Stall' }}</h4>

        <p v-if="sections.length === 0" style="font-size: 13px; color: #dc2626; background: #fef2f2; padding: 10px; border-radius: 8px; margin: 0 0 14px 0;">
          No sections yet. Add one on the Sections & Rates page first.
        </p>

        <div style="display: flex; flex-direction: column; gap: 14px;">
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Stall Number *</label>
            <input v-model="form.stall_number" type="text" placeholder="e.g. A-01" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Section *</label>
            <select v-model="form.section_id" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="">— Select Section —</option>
              <option v-for="sec in sections" :key="sec.section_id" :value="sec.section_id">
                {{ sec.name }} — ₱{{ Number(sec.rate_per_sqm) }}/sq.m
              </option>
            </select>
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Area (sq.m) *</label>
            <input v-model="form.area_sqm" type="number" min="0" step="0.01" placeholder="e.g. 12" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>

          <!-- Calculated rent -->
          <div style="background: #f0fdf4; border-radius: 8px; padding: 12px; text-align: center;">
            <p style="font-size: 12px; color: #6b7280; margin: 0 0 2px 0;">Monthly Rent</p>
            <p style="font-size: 22px; font-weight: 700; color: #2d6a2d; margin: 0;">₱{{ previewRent.toLocaleString() }}</p>
            <p v-if="selectedSection && Number(form.area_sqm) > 0" style="font-size: 11px; color: #6b7280; margin: 2px 0 0 0;">
              {{ Number(form.area_sqm) }} sq.m × ₱{{ Number(selectedSection.rate_per_sqm) }} ({{ selectedSection.name }})
            </p>
            <p v-else style="font-size: 11px; color: #9ca3af; margin: 2px 0 0 0;">Choose a section and enter the area</p>
          </div>

          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Location</label>
            <input v-model="form.location" type="text" placeholder="e.g. Ground floor, near the main entrance" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Tenant</label>
            <select v-model="form.tenant_id" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option value="">— No tenant —</option>
              <option v-for="t in activeTenants" :key="t.tenant_id" :value="t.tenant_id">{{ t.full_name }}</option>
            </select>
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Status</label>
            <select v-model="form.status" :disabled="Boolean(form.tenant_id)" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;">
              <option v-if="form.tenant_id" value="Occupied">Occupied</option>
              <template v-else>
                <option value="Vacant">Vacant</option>
                <option value="Maintenance">Maintenance</option>
              </template>
            </select>
            <p style="font-size: 11px; color: #9ca3af; margin: 4px 0 0 0;">
              {{ form.tenant_id ? 'Set to Occupied automatically because a tenant is assigned.' : 'Assigning a tenant sets this to Occupied automatically.' }}
            </p>
          </div>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 24px; justify-content: flex-end;">
          <button @click="closeModal" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Cancel</button>
          <button @click="saveStall" :disabled="saving" style="background: #2d6a2d; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
            {{ saving ? 'Saving...' : (isEditing ? 'Update' : 'Save') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const API = '/api-proxy'

const stalls = ref([])
const tenants = ref([])
const sections = ref([])
const showModal = ref(false)
const isEditing = ref(false)
const editingId = ref(null)
const saving = ref(false)
const search = ref('')
const statusFilter = ref('')
const sectionFilter = ref('')

const emptyForm = () => ({
  stall_number: '',
  section_id: '',
  area_sqm: '',
  location: '',
  tenant_id: '',
  status: 'Vacant',
})
const form = ref(emptyForm())

const activeTenants = computed(() => tenants.value.filter(t => t.status === 'Active'))

const selectedSection = computed(() => sections.value.find(s => s.section_id === form.value.section_id))

// Same formula as the backend: area × rate per sq.m
const previewRent = computed(() => {
  if (!selectedSection.value) return 0
  return Math.round(Number(form.value.area_sqm || 0) * Number(selectedSection.value.rate_per_sqm) * 100) / 100
})

const filteredStalls = computed(() => {
  const q = search.value.trim().toLowerCase()
  return stalls.value.filter(s => {
    if (statusFilter.value && s.status !== statusFilter.value) return false
    if (sectionFilter.value && s.section_id !== sectionFilter.value) return false
    if (!q) return true
    return [s.stall_number, s.tenant_name, s.section_name, s.location]
      .some(v => String(v || '').toLowerCase().includes(q))
  })
})

// Keep the status in sync with the tenant field
watch(() => form.value.tenant_id, (id) => {
  if (id) form.value.status = 'Occupied'
  else if (form.value.status === 'Occupied') form.value.status = 'Vacant'
})

const statusStyle = (status) => ({
  Occupied:    'background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  Vacant:      'background: #fef9c3; color: #854d0e; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
  Maintenance: 'background: #fee2e2; color: #991b1b; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;',
}[status] || '')

const fetchStalls = async () => {
  const res = await apiFetch(`${API}/stalls`)
  const data = await res.json()
  stalls.value = data.data || []
}

const fetchTenants = async () => {
  const res = await apiFetch(`${API}/tenants`)
  const data = await res.json()
  tenants.value = data.data || []
}

const fetchSections = async () => {
  const res = await apiFetch(`${API}/sections`)
  const data = await res.json()
  sections.value = data.data || []
}

const openAddModal = () => {
  isEditing.value = false
  form.value = emptyForm()
  showModal.value = true
}

const openEditModal = (s) => {
  isEditing.value = true
  editingId.value = s.stall_id
  form.value = {
    stall_number: s.stall_number,
    section_id: s.section_id || '',
    area_sqm: s.area_sqm ? Number(s.area_sqm) : '',
    location: s.location || '',
    tenant_id: s.tenant_id || '',
    status: s.status,
  }
  showModal.value = true
}

const closeModal = () => showModal.value = false

const saveStall = async () => {
  if (!String(form.value.stall_number).trim()) return alert('Stall number is required!')
  if (!form.value.section_id) return alert('Please choose a section!')
  if (!(Number(form.value.area_sqm) > 0)) return alert('Please enter the stall area in square meters!')

  saving.value = true
  const data = isEditing.value
    ? await apiSend(`${API}/stalls/${editingId.value}`, 'PUT', form.value)
    : await apiSend(`${API}/stalls`, 'POST', form.value)
  saving.value = false

  if (!data) return
  closeModal()
  fetchStalls()
}

const deleteStall = async (s) => {
  if (!confirm(`Delete stall ${s.stall_number}?`)) return
  const data = await apiSend(`${API}/stalls/${s.stall_id}`, 'DELETE')
  if (!data) return
  fetchStalls()
}

onMounted(() => {
  fetchStalls()
  fetchTenants()
  fetchSections()
})
</script>