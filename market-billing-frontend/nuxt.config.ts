export default defineNuxtConfig({
  modules: ['@nuxt/ui'],
  css: ['~/assets/css/main.css'],
  compatibilityDate: '2024-11-01',
  devtools: { enabled: true },
  routeRules: {
    '/api-proxy/**': { proxy: 'http://127.0.0.1:8000/api/**' }
  }
})