<template>
  <div style="min-height: 100vh; background: linear-gradient(135deg, #1a4a1a 0%, #2d6a2d 50%, #1a4a1a 100%); display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
    <div style="background: white; border-radius: 16px; padding: 32px 24px; width: 100%; max-width: 420px; box-sizing: border-box; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
      
      <!-- Logo -->
      <div style="text-align: center; margin-bottom: 28px;">
        <img src="/carmen_logo.jpg" alt="Carmen Logo" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 12px;" />
        <h1 style="font-size: 18px; font-weight: 700; color: #2d6a2d; margin: 0;">Carmen Public Market</h1>
        <p style="font-size: 13px; color: #6b7280; margin: 4px 0 0 0;">Rental Fee Billing System</p>
        <p style="font-size: 11px; color: #9ca3af; margin: 2px 0 0 0;">Bayan ng Carmen, Lalawigan ng Bohol</p>
      </div>

      <!-- Error Message -->
      <div v-if="errorMsg" style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; font-size: 13px; color: #dc2626;">
        {{ errorMsg }}
      </div>

      <!-- Form -->
      <div style="display: flex; flex-direction: column; gap: 16px;">
        <div>
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 6px;">Username</label>
          <input
            v-model="form.username"
            type="text"
            placeholder="Enter your username"
            @keyup.enter="login"
            style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; box-sizing: border-box; outline: none;"
          />
        </div>
        <div>
          <label style="font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 6px;">Password</label>
          <input
            v-model="form.password"
            type="password"
            placeholder="Enter your password"
            @keyup.enter="login"
            style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; box-sizing: border-box; outline: none;"
          />
        </div>
        <button
          @click="login"
          :disabled="loading"
          style="background: #2d6a2d; color: white; border: none; padding: 12px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; margin-top: 4px;">
          {{ loading ? 'Logging in...' : 'Login' }}
        </button>
      </div>

      <p style="text-align: center; font-size: 11px; color: #9ca3af; margin: 20px 0 0 0;">
        © 2026 Municipality of Carmen, Bohol
      </p>
    </div>
  </div>
</template>

<script setup>
definePageMeta({ layout: false })

const form = ref({ username: '', password: '' })
const errorMsg = ref('')
const loading = ref(false)
const router = useRouter()

const login = async () => {
  if (!form.value.username || !form.value.password) {
    errorMsg.value = 'Please enter your username and password.'
    return
  }

  loading.value = true
  errorMsg.value = ''

  try {
    const res = await apiFetch('/api-proxy/auth/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(form.value)
    })

    const data = await res.json()

    if (!res.ok) {
      errorMsg.value = data.message || 'Login failed.'
      return
    }

    localStorage.setItem('token', data.token)
    localStorage.setItem('user', JSON.stringify(data.user))

        router.push(HOME_BY_ROLE[data.user.role_name] || '/')
  } catch (e) {
    errorMsg.value = 'Cannot connect to server. Please try again.'
  } finally {
    loading.value = false
  }
}
</script>