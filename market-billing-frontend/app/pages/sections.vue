<template>
  <div style="max-width: 920px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
      <h3 style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0;">Market Sections & Rates</h3>
      <button @click="openAddModal" style="background: #2d6a2d; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">+ Add Section</button>
    </div>
    <p style="font-size: 13px; color: #6b7280; margin: 0 0 20px 0;">
      Monthly rent = stall area (sq.m) × the section's rate. Changing a rate recalculates the rent of every stall in that section. Billings already generated are not changed.
    </p>

    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Section</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Rate per sq.m / month</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Stalls</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Description</th>
            <th style="padding: 12px 16px; text-align: left; color: #6b7280; font-weight: 600;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="sections.length === 0">
            <td colspan="5" style="padding: 40px; text-align: center; color: #9ca3af;">No sections yet. Click "Add Section" to get started.</td>
          </tr>
          <tr v-for="s in sections" :key="s.section_id" style="border-bottom: 1px solid #f3f4f6;">
            <td style="padding: 12px 16px; color: #1f2937; font-weight: 600;">{{ s.name }}</td>
            <td style="padding: 12px 16px; color: #2d6a2d; font-weight: 600;">₱{{ Number(s.rate_per_sqm).toLocaleString() }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ s.stalls_count }}</td>
            <td style="padding: 12px 16px; color: #6b7280;">{{ s.description || '—' }}</td>
            <td style="padding: 12px 16px;">
              <div style="display: flex; gap: 8px;">
                <button @click="openEditModal(s)" style="background: #c8a020; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Edit</button>
                <button v-if="s.stalls_count === 0" @click="deleteSection(s)" style="background: #dc2626; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px;">Delete</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Add/Edit Modal -->
    <div v-if="showModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000;">
      <div style="background: white; border-radius: 12px; padding: 28px; width: 460px; box-shadow: 0 8px 32px rgba(0,0,0,0.15);">
        <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 20px 0;">{{ editing ? 'Edit Section' : 'Add Section' }}</h4>

        <div style="display: flex; flex-direction: column; gap: 14px;">
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Section Name *</label>
            <input v-model="form.name" type="text" placeholder="e.g. Dry Goods, Fish, Meat" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Rate per sq.m per month (₱) *</label>
            <input v-model="form.rate_per_sqm" type="number" min="0" step="0.01" placeholder="e.g. 25" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
            <p v-if="Number(form.rate_per_sqm) > 0" style="font-size: 12px; color: #2d6a2d; margin: 6px 0 0 0;">
              Example: a 10 sq.m stall in this section = <strong>₱{{ (10 * Number(form.rate_per_sqm)).toLocaleString() }}/month</strong>
            </p>
          </div>
          <div>
            <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Description</label>
            <input v-model="form.description" type="text" placeholder="What is sold in this section" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
          </div>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 24px; justify-content: flex-end;">
          <button @click="showModal = false" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Cancel</button>
          <button @click="saveSection" :disabled="saving" style="background: #2d6a2d; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
            {{ saving ? 'Saving...' : (editing ? 'Update' : 'Save') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const API = '/api-proxy'

const sections = ref([])
const showModal = ref(false)
const editing = ref(null) // the section being edited, or null when adding
const saving = ref(false)

const emptyForm = () => ({ name: '', rate_per_sqm: '', description: '' })
const form = ref(emptyForm())

const fetchSections = async () => {
  const res = await apiFetch(`${API}/sections`)
  const data = await res.json()
  sections.value = data.data || []
}

const openAddModal = () => {
  editing.value = null
  form.value = emptyForm()
  showModal.value = true
}

const openEditModal = (s) => {
  editing.value = s
  form.value = { name: s.name, rate_per_sqm: Number(s.rate_per_sqm), description: s.description || '' }
  showModal.value = true
}

const saveSection = async () => {
  if (!form.value.name.trim()) return alert('Section name is required!')
  if (form.value.rate_per_sqm === '' || form.value.rate_per_sqm === null) return alert('Rate per sq.m is required!')

  // Warn before a rate change recalculates stall rents
  const s = editing.value
  if (s && Number(form.value.rate_per_sqm) !== Number(s.rate_per_sqm) && s.stalls_count > 0) {
    const ok = confirm(
      `Change ${s.name} from ₱${Number(s.rate_per_sqm)} to ₱${Number(form.value.rate_per_sqm)} per sq.m?\n\n` +
      `The monthly rent of ${s.stalls_count} stall(s) will be recalculated. Billings already generated won't change.`
    )
    if (!ok) return
  }

  saving.value = true
  const data = s
    ? await apiSend(`${API}/sections/${s.section_id}`, 'PUT', form.value)
    : await apiSend(`${API}/sections`, 'POST', form.value)
  saving.value = false

  if (!data) return
  showModal.value = false
  if (s) alert(data.message)
  fetchSections()
}

const deleteSection = async (s) => {
  if (!confirm(`Delete the ${s.name} section?`)) return
  const data = await apiSend(`${API}/sections/${s.section_id}`, 'DELETE')
  if (!data) return
  fetchSections()
}

onMounted(fetchSections)
</script>