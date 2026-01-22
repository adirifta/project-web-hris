<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Sidebar -->
    <aside class="fixed inset-y-0 left-0 w-64 bg-white shadow-lg">
      <div class="p-6">
        <h1 class="text-2xl font-bold text-primary-600">HRIS</h1>
      </div>
      <nav class="mt-6">
        <router-link
          v-for="item in menuItems"
          :key="item.to"
          :to="item.to"
          class="flex items-center px-6 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600"
          :class="{ 'bg-primary-50 text-primary-600': $route.path === item.to }"
        >
          <i :class="item.icon" class="mr-3"></i>
          {{ item.label }}
        </router-link>
      </nav>
    </aside>

    <!-- Main Content -->
    <main class="ml-64 p-6">
      <header class="mb-6 flex items-center justify-between">
        <div>
          <h2 class="text-2xl font-semibold text-gray-800">{{ pageTitle }}</h2>
        </div>
        <div class="flex items-center space-x-4">
          <button @click="logout" class="text-gray-600 hover:text-gray-800">
            Logout
          </button>
        </div>
      </header>

      <div class="bg-white rounded-lg shadow">
        <slot></slot>
      </div>
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth.store'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const pageTitle = computed(() => {
  const routeName = route.name
  const titles = {
    Dashboard: 'Dashboard',
    Users: 'User Management',
    Attendance: 'Attendance',
    Leaves: 'Leave Management',
    Reimbursements: 'Reimbursement Management',
    Profile: 'My Profile'
  }
  return titles[routeName] || 'HRIS'
})

const menuItems = computed(() => {
  const items = [
    { to: '/', label: 'Dashboard', icon: 'pi pi-home' },
    { to: '/attendance', label: 'Attendance', icon: 'pi pi-calendar' },
    { to: '/leaves', label: 'Leaves', icon: 'pi pi-calendar-times' },
    { to: '/reimbursements', label: 'Reimbursements', icon: 'pi pi-money-bill' },
    { to: '/profile', label: 'Profile', icon: 'pi pi-user' }
  ]

  if (authStore.user?.role === 'superadmin' || authStore.user?.role === 'hr') {
    items.splice(1, 0, { to: '/users', label: 'Users', icon: 'pi pi-users' })
  }

  return items
})

const logout = async () => {
  await authStore.logout()
  router.push('/login')
}
</script>
