// Runs before every page change. Sends logged-out users to the login page
// and keeps each role inside its own pages (rules come from utils/navigation.js).
export default defineNuxtRouteMiddleware((to) => {
  if (import.meta.server) return

  const token = localStorage.getItem('token')
  const user = JSON.parse(localStorage.getItem('user') || 'null')
  const loggedIn = Boolean(token && user)
  const home = loggedIn ? HOME_BY_ROLE[user.role_name] : null

  // Login page: logged-in users go straight to their dashboard
  if (to.path === '/') {
    return home ? navigateTo(home) : undefined
  }

  if (!loggedIn) return navigateTo('/')

  if (!canAccess(user.role_name, to.path)) {
    return navigateTo(home || '/')
  }
})