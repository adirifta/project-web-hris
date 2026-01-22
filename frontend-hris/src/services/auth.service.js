import api from './api'

class AuthService {
  async login(credentials) {
    const response = await api.post('/login', credentials)
    if (response.data.token) {
      localStorage.setItem('auth_token', response.data.token)
      localStorage.setItem('user', JSON.stringify(response.data.user))
    }
    return response.data
  }

  logout() {
    localStorage.removeItem('auth_token')
    localStorage.removeItem('user')
  }

  getCurrentUser() {
    const userStr = localStorage.getItem('user')
    return userStr ? JSON.parse(userStr) : null
  }

  getToken() {
    return localStorage.getItem('auth_token')
  }

  isAuthenticated() {
    return !!this.getToken()
  }
}

export default new AuthService()
