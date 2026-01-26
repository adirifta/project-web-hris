import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'
import AuthService from '@/services/auth.service'
import router from '@/router'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(AuthService.getCurrentUser())
  const token = ref(AuthService.getToken())
  const tokenExpiry = ref(localStorage.getItem('token_expiry'))

  // Computed properties untuk user role checking
  const isSuperAdmin = computed(() => user.value?.role === 'superadmin')
  const isHR = computed(() => user.value?.role === 'hr')
  const isFinance = computed(() => user.value?.role === 'finance')
  const isWorker = computed(() => user.value?.role === 'worker')

  const isAuthenticated = computed(() => {
    if (!token.value || !user.value) return false

    // Cek apakah token sudah expired
    if (tokenExpiry.value) {
      const expiryTime = new Date(tokenExpiry.value).getTime()
      const now = Date.now()
      return expiryTime > now
    }

    return true
  })

  const login = async (credentials) => {
    try {
      const response = await api.post('/login', credentials)

      user.value = response.data.user
      token.value = response.data.token
      tokenExpiry.value = response.data.expires_at || new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString() // 24 jam default

      // Simpan ke localStorage
      localStorage.setItem('auth_token', response.data.token)
      localStorage.setItem('token_expiry', tokenExpiry.value)
      localStorage.setItem('user', JSON.stringify(response.data.user))

      // Set token untuk semua request selanjutnya
      api.defaults.headers.common['Authorization'] = `Bearer ${response.data.token}`

      // Setup auto logout
      setupAutoLogout(tokenExpiry.value)

      return response.data
    } catch (error) {
      throw error
    }
  }

  const logout = async () => {
    try {
      await api.post('/logout')
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      clearAutoLogout()
      user.value = null
      token.value = null
      tokenExpiry.value = null
      localStorage.removeItem('auth_token')
      localStorage.removeItem('token_expiry')
      localStorage.removeItem('user')
      delete api.defaults.headers.common['Authorization']
      router.push('/login')
    }
  }

  let autoLogoutTimer = null

  const setupAutoLogout = (expiresAt) => {
    if (expiresAt) {
      const expiryTime = new Date(expiresAt).getTime()
      const now = Date.now()
      const timeLeft = expiryTime - now

      // Clear timer sebelumnya
      if (autoLogoutTimer) {
        clearTimeout(autoLogoutTimer)
      }

      if (timeLeft > 0) {
        // Set timer untuk auto logout saat token expired
        autoLogoutTimer = setTimeout(() => {
          logout()
        }, timeLeft)
      } else {
        // Jika token sudah expired, logout langsung
        logout()
      }
    }
  }

  const clearAutoLogout = () => {
    if (autoLogoutTimer) {
      clearTimeout(autoLogoutTimer)
      autoLogoutTimer = null
    }
  }

  // Setup auto logout saat store diinisialisasi
  if (tokenExpiry.value) {
    setupAutoLogout(tokenExpiry.value)
  }

  return {
    user,
    token,
    tokenExpiry,
    isAuthenticated,
    isSuperAdmin,
    isHR,
    isFinance,
    isWorker,
    login,
    logout,
    setupAutoLogout,
    clearAutoLogout
  }
})
