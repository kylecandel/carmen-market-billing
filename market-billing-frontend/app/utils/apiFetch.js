// Drop-in replacement for fetch() that sends the login token to Laravel.
export async function apiFetch(url, options = {}) {
  const token = localStorage.getItem('token')

  const res = await fetch(url, {
    ...options,
    headers: {
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...(options.headers || {}),
    },
  })

  // Token missing, expired, or revoked: clear the session and go back to login
  if (res.status === 401) {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    window.location.href = '/'
    throw new Error('Session expired. Please log in again.')
  }

  return res
}
// Sends a JSON request and shows Laravel's error message if it fails.
// Returns the response data, or null if the request failed.
export async function apiSend(url, method = 'GET', body = null) {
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