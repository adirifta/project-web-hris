import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import authService from '@/services/auth.service'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(authService.getCurrentUser())
  const isAuthenticated = computed(() => !!user.value)

  const login = async (credentials) => {
    try {
      const response = await authService.login(credentials)
      user.value = response.user
      return response
    } catch (error) {
      throw error
    }
  }

  const logout = async () => {
    try {
      await authService.logout()
      user.value = null
    } catch (error) {
      throw error
    }
  }

  const updateUser = (userData) => {
    user.value = userData
    localStorage.setItem('user', JSON.stringify(userData))
  }

  return {
    user,
    isAuthenticated,
    login,
    logout,
    updateUser
  }
})
