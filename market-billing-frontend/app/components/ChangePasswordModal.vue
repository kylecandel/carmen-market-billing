<template>
  <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1200; padding: 16px;">
    <div style="background: white; border-radius: 12px; padding: 28px; width: 420px; max-width: 100%; box-shadow: 0 8px 32px rgba(0,0,0,0.15);">
      <h4 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 20px 0;">Change Password</h4>

      <div style="display: flex; flex-direction: column; gap: 14px;">
        <div>
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Current Password</label>
          <input v-model="form.current_password" type="password" autocomplete="current-password" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
        </div>
        <div>
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">New Password (at least 8 characters)</label>
          <input v-model="form.new_password" type="password" autocomplete="new-password" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
        </div>
        <div>
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 4px;">Confirm New Password</label>
          <input v-model="form.new_password_confirmation" type="password" autocomplete="new-password" @keyup.enter="submit" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; box-sizing: border-box;" />
        </div>
      </div>

      <div style="display: flex; gap: 10px; margin-top: 24px; justify-content: flex-end;">
        <button @click="$emit('close')" style="background: #f3f4f6; color: #374151; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">Cancel</button>
        <button @click="submit" :disabled="saving" style="background: #2d6a2d; color: white; border: none; padding: 9px 20px; border-radius: 8px; cursor: pointer; font-size: 13px;">
          {{ saving ? 'Saving...' : 'Change Password' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
const emit = defineEmits(['close'])

const saving = ref(false)
const form = ref({
  current_password: '',
  new_password: '',
  new_password_confirmation: '',
})

const submit = async () => {
  const f = form.value
  if (!f.current_password) return alert('Enter your current password.')
  if (f.new_password.length < 8) return alert('The new password must be at least 8 characters.')
  if (f.new_password !== f.new_password_confirmation) return alert('The new passwords do not match.')

  saving.value = true
  const data = await apiSend('/api-proxy/auth/change-password', 'POST', f)
  saving.value = false

  if (!data) return
  alert(data.message)
  emit('close')
}
</script>