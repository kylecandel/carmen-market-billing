// The single list of pages: who can open each one, and its sidebar entry.
// The sidebar, the page guard, and the login redirect all read from here.
export const NAV_ITEMS = [
  { path: '/dashboard', label: 'Dashboard',  icon: 'i-lucide-layout-dashboard', roles: ['Admin'] },
  { path: '/treasurer', label: 'Dashboard',  icon: 'i-lucide-layout-dashboard', roles: ['Treasurer'] },
  { path: '/tenants',   label: 'Tenants',    icon: 'i-lucide-users',            roles: ['Admin'] },
  { path: '/stalls',    label: 'Stalls',     icon: 'i-lucide-store',            roles: ['Admin'] },
  { path: '/sections',  label: 'Sections & Rates', icon: 'i-lucide-ruler',       roles: ['Admin'] },
  { path: '/billings',  label: 'Billings',   icon: 'i-lucide-file-text',        roles: ['Admin'] },
  { path: '/payments',  label: 'Payments',   icon: 'i-lucide-credit-card',      roles: ['Admin', 'Treasurer'] },
  { path: '/late-payments', label: 'Late Payments', icon: 'i-lucide-alarm-clock', roles: ['Admin', 'Treasurer'] },
  { path: '/reports',   label: 'Reports',    icon: 'i-lucide-bar-chart-2',      roles: ['Admin', 'Treasurer'] },
  { path: '/users',     label: 'User Accounts', icon: 'i-lucide-user-cog',     roles: ['Admin'] },
  { path: '/settings',  label: 'Settings',   icon: 'i-lucide-settings',         roles: ['Admin'] },
  { path: '/tenant',    label: 'My Account', icon: 'i-lucide-home',             roles: ['Tenant'] },
]

// Where each role lands after logging in
export const HOME_BY_ROLE = {
  Admin: '/dashboard',
  Treasurer: '/treasurer',
  Tenant: '/tenant',
}

// Sidebar entries for a role
export const navFor = (role) => NAV_ITEMS.filter(item => item.roles.includes(role))

// Can this role open this page?
export const canAccess = (role, path) =>
  NAV_ITEMS.some(item => item.path === path && item.roles.includes(role))