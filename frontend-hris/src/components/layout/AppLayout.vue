<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Sidebar hanya ditampilkan jika user sudah login -->
    <template v-if="authStore.isAuthenticated">
      <aside class="fixed inset-y-0 left-0 w-64 bg-white shadow-lg transform transition-transform duration-300 ease-in-out z-40"
             :class="{
               '-translate-x-full': !sidebarOpen && isMobile,
               'translate-x-0': sidebarOpen || !isMobile
             }">
        <div class="p-6 border-b">
          <h1 class="text-2xl font-bold text-primary-600">HRIS</h1>
          <div class="mt-2">
            <div class="text-sm font-medium text-gray-700 truncate">{{ authStore.user?.name || 'User' }}</div>
            <div class="text-xs text-gray-500 capitalize">{{ authStore.user?.role_label || 'Role' }}</div>
          </div>
        </div>

        <nav class="mt-4 overflow-y-auto h-[calc(100vh-12rem)]">
          <div v-for="item in menuItems" :key="item.to">
            <router-link
              :to="item.to"
              class="flex items-center px-6 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 transition-colors"
              :class="{
                'bg-primary-50 text-primary-600 border-r-4 border-primary-500':
                  item.activeNames?.includes($route.name),
                'border-r-4 border-transparent':
                  !item.activeNames?.includes($route.name)
              }"
              @click="closeSidebarMobile"
            >
              <i :class="item.icon" class="mr-3 text-lg"></i>
              <span class="font-medium">{{ item.label }}</span>
            </router-link>
          </div>
        </nav>

        <!-- Footer Sidebar -->
        <div class="absolute bottom-0 w-full p-4 border-t bg-white">
          <button
            @click="logout"
            class="flex items-center w-full px-4 py-2 text-gray-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
          >
            <i class="pi pi-sign-out mr-3"></i>
            <span class="font-medium">Logout</span>
          </button>
        </div>
      </aside>

      <!-- Mobile Sidebar Overlay -->
      <div v-if="sidebarOpen && isMobile"
           class="fixed inset-0 bg-black bg-opacity-50 z-30"
           @click="toggleSidebar"></div>
    </template>

    <!-- Main Content -->
    <main :class="{ 'lg:ml-64': authStore.isAuthenticated }" class="p-4 lg:p-6 transition-all duration-300">
      <!-- Mobile Header hanya ditampilkan jika user sudah login -->
      <template v-if="authStore.isAuthenticated">
        <div class="lg:hidden mb-4 flex items-center justify-between">
          <button @click="toggleSidebar" class="p-2 rounded-lg hover:bg-gray-100">
            <i class="pi pi-bars text-xl text-gray-600"></i>
          </button>
          <div class="flex items-center space-x-3">
            <div class="text-right">
              <div class="text-sm font-medium text-gray-700">{{ currentTime }}</div>
              <div class="text-xs text-gray-500">{{ currentDateShort }}</div>
            </div>
            <div class="relative" ref="dropdownContainer">
              <button
                @click="toggleDropdown"
                class="flex items-center space-x-1 focus:outline-none"
                aria-haspopup="true"
                :aria-expanded="dropdownOpen"
              >
                <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center">
                  <span class="text-primary-600 font-medium text-sm">{{ getUserInitials(authStore.user?.name) }}</span>
                </div>
              </button>
            </div>
          </div>
        </div>

        <!-- Desktop Header -->
        <header class="hidden lg:flex items-center justify-between mb-6">
          <div>
            <h2 class="text-2xl font-semibold text-gray-800">{{ pageTitle }}</h2>
            <p class="text-sm text-gray-600 mt-1" v-if="pageDescription">
              {{ pageDescription }}
            </p>
          </div>
          <div class="flex items-center space-x-4">
            <div class="hidden md:block text-right">
              <div class="text-sm font-medium text-gray-700">{{ currentTime }}</div>
              <div class="text-xs text-gray-500">{{ currentDate }}</div>
            </div>
            <div class="relative" ref="dropdownContainer">
              <button
                @click="toggleDropdown"
                class="flex items-center space-x-2 focus:outline-none"
                aria-haspopup="true"
                :aria-expanded="dropdownOpen"
              >
                <div class="w-10 h-10 rounded-full bg-primary-100 flex items-center justify-center">
                  <span class="text-primary-600 font-medium">{{ getUserInitials(authStore.user?.name) }}</span>
                </div>
                <div>
                  <i class="pi pi-chevron-down text-gray-400 transition-transform duration-200"
                     :class="{ 'rotate-180': dropdownOpen }"></i>
                </div>
              </button>
            </div>
          </div>
        </header>

        <!-- Dropdown Menu -->
        <div v-show="dropdownOpen"
             class="fixed lg:absolute right-4 mt-2 w-48 bg-white rounded-lg shadow-lg border py-1 z-50"
             :class="{ 'top-16': !isMobile, 'top-12': isMobile }"
             @click.stop
             ref="dropdownMenu">
          <router-link
            to="/profile"
            class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100"
            @click="closeDropdown"
          >
            <i class="pi pi-user mr-3"></i>
            My Profile
          </router-link>
          <div class="border-t my-1"></div>
          <button
            @click="handleLogout"
            class="flex items-center w-full px-4 py-2 text-red-600 hover:bg-red-50 text-left"
          >
            <i class="pi pi-sign-out mr-3"></i>
            Logout
          </button>
        </div>
      </template>
      <!-- End of Header (hanya untuk authenticated user) -->

      <!-- Content Area -->
      <div :class="{ 'mt-0': !authStore.isAuthenticated, 'mt-4': authStore.isAuthenticated }">
        <slot></slot>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth.store'
import dayjs from 'dayjs'
import 'dayjs/locale/id'
import { worker } from 'globals'

dayjs.locale('id')

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const currentTime = ref('')
const currentDate = ref('')
const currentDateShort = ref('')
const dropdownOpen = ref(false)
const sidebarOpen = ref(true)
const dropdownContainer = ref(null)
const dropdownMenu = ref(null)
const isMobile = ref(window.innerWidth < 1024)

let timeInterval = null

// Fungsi untuk mendapatkan inisial user
const getUserInitials = (name) => {
  if (!name) return 'U'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

// Update waktu realtime
const updateCurrentTime = () => {
  currentTime.value = dayjs().format('HH:mm')
  currentDate.value = dayjs().format('dddd, D MMMM YYYY')
  currentDateShort.value = dayjs().format('DD/MM/YYYY')
}

const pageTitle = computed(() => {
  const routeName = route.name
  const titles = {
    Dashboard: 'Dashboard',
    Users: 'User Management',
    UsersAdminn: 'User Management',
    Attendance: 'Kehadiran',
    HRAttendance: 'Laporan Kehadiran',
    Leaves: 'Pengajuan Cuti',
    HRLeaves: 'Pengajuan Cuti',
    Reimbursements: 'Pengajuan Reimbursement',
    Profile: 'Profil Saya',
    SuperadminDashboard: 'Superadmin Dashboard',
    HRDashboard: 'HR Dashboard',
    FinanceDashboard: 'Finance Dashboard',
    WorkerDashboard: 'Worker Dashboard',
    Payroll: 'Payroll'
  }
  return titles[routeName] || 'HRIS'
})

const pageDescription = computed(() => {
  const routeName = route.name
  const descriptions = {
    Dashboard: 'Ringkasan aktivitas dan statistik',
    Users: 'Kelola data pengguna dan karyawan',
    UsersAdminn: 'Kelola data pengguna dan karyawan',
    Attendance: 'Catatan kehadiran dan absensi',
    HRAttendance: 'Catatan kehadiran seluruh karyawan.',
    Leaves: 'Ajukan dan kelola cuti karyawan',
    HRLeaves: 'Ajukan dan kelola cuti karyawan',
    Reimbursements: 'Kelola pengajuan reimbursement',
    Profile: 'Kelola data pribadi Anda',
    SuperadminDashboard: 'Dashboard Super Administrator',
    HRDashboard: 'Dashboard Human Resources',
    FinanceDashboard: 'Dashboard Finance',
    WorkerDashboard: 'Dashboard Worker',
    Payroll: 'Kelola data penggajian karyawan'
  }
  return descriptions[routeName] || ''
})

// Menu berdasarkan role - FIXED
const menuItems = computed(() => {
  const userRole = authStore.user?.role
  const baseMenus = []

  // Dashboard berdasarkan role
  const dashboardRoutes = {
    superadmin: {
      to: '/superadmin',
      label: 'Dashboard',
      icon: 'pi pi-home',
      activeNames: ['SuperadminDashboard']
    },
    hr: {
      to: '/hr',
      label: 'Dashboard',
      icon: 'pi pi-home',
      activeNames: ['HRDashboard']
    },
    finance: { to: '/finance', label: 'Dashboard', icon: 'pi pi-home' },
    worker: { to: '/worker', label: 'Dashboard', icon: 'pi pi-home' }
  }

  // Tambahkan dashboard sesuai role
  if (userRole && dashboardRoutes[userRole]) {
    baseMenus.push(dashboardRoutes[userRole])
  } else {
    // Fallback ke dashboard umum
    baseMenus.push({ to: '/', label: 'Dashboard', icon: 'pi pi-home' })
  }

  // Menu khusus berdasarkan role
  const roleMenus = {
    superadmin: [
      {
        to: '/superadmin/users',
        label: 'Users',
        icon: 'pi pi-users',
        activeNames: ['UsersAdminn']
      },
      {
        to: '/superadmin/attendance',
        label: 'Attendance',
        icon: 'pi pi-calendar',
        activeNames: ['Attendance']
      },
      {
        to: '/superadmin/leaves',
        label: 'Leaves',
        icon: 'pi pi-calendar-times',
        activeNames: ['Leaves']
      },
      {
        to: '/superadmin/reimbursements',
        label: 'Reimbursements',
        icon: 'pi pi-wallet',
        activeNames: ['Reimbursements']
      },
      {
        to: '/superadmin/payroll',
        label: 'Payroll',
        icon: 'pi pi-money-bill',
        activeNames: ['Payroll']
      }
    ],
    finance: [
      {
        to: '/finance/reimbursements',
        label: 'Reimbursements',
        icon: 'pi pi-wallet',
        activeNames: ['Reimbursements']
      },
      {
        to: '/finance/payroll',
        label: 'Payroll',
        icon: 'pi pi-money-bill',
        activeNames: ['Payroll']
      }
    ],
    hr: [
      {
        to: '/hr/users',
        label: 'Users',
        icon: 'pi pi-users',
        activeNames: ['Users']
      },
      {
        to: '/hr/attendance',
        label: 'Attendance',
        icon: 'pi pi-calendar',
        activeNames: ['HRAttendance']
      },
      {
        to: '/hr/leaves',
        label: 'Leaves',
        icon: 'pi pi-calendar-times',
        activeNames: ['Leaves']
      },
      {
        to: '/hr/payroll',
        label: 'Payroll',
        icon: 'pi pi-money-bill',
        activeNames: ['Payroll']
      }
    ],
    worker: [
      {
        to: '/worker/attendance',
        label: 'Attendance',
        icon: 'pi pi-calendar',
        activeNames: ['Attendance']
      },
      {
        to: '/worker/leaves',
        label: 'Leaves',
        icon: 'pi pi-calendar-times',
        activeNames: ['Leaves']
      },
      {
        to: '/worker/reimbursements',
        label: 'Reimbursements',
        icon: 'pi pi-wallet',
        activeNames: ['Reimbursements']
      },
      {
        to: '/worker/payroll',
        label: 'Payroll',
        icon: 'pi pi-money-bill',
        activeNames: ['Payroll']
      }
    ]
  }

  // Tambahkan menu berdasarkan role
  if (userRole && roleMenus[userRole]) {
    baseMenus.push(...roleMenus[userRole])
  }

  // Profile selalu ada untuk semua role
  baseMenus.push({ to: '/profile', label: 'Profile', icon: 'pi pi-user' })

  return baseMenus
})

// Sidebar functions
const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const closeSidebarMobile = () => {
  if (isMobile.value) {
    sidebarOpen.value = false
  }
}

// Dropdown functions
const toggleDropdown = () => {
  dropdownOpen.value = !dropdownOpen.value
}

const closeDropdown = () => {
  dropdownOpen.value = false
}

const handleLogout = async () => {
  closeDropdown()
  await logout()
}

const logout = async () => {
  try {
    await authStore.logout()
    router.push('/login')
  } catch (error) {
    console.error('Logout error:', error)
  }
}

// Close dropdown when clicking outside
const handleClickOutside = (event) => {
  if (dropdownContainer.value && !dropdownContainer.value.contains(event.target) &&
      dropdownMenu.value && !dropdownMenu.value.contains(event.target)) {
    closeDropdown()
  }

  // Close sidebar when clicking outside on mobile
  if (isMobile.value && sidebarOpen.value &&
      !event.target.closest('aside') &&
      !event.target.closest('.lg\\:hidden button')) {
    sidebarOpen.value = false
  }
}

// Handle window resize
const handleResize = () => {
  isMobile.value = window.innerWidth < 1024

  // Pada desktop, sidebar selalu terbuka
  if (!isMobile.value) {
    sidebarOpen.value = true
  } else {
    sidebarOpen.value = false
  }
}

// Watch route changes
watch(() => route.path, () => {
  closeDropdown()
  if (isMobile.value) {
    closeSidebarMobile()
  }
})

// Lifecycle
onMounted(() => {
  // Set initial state berdasarkan device
  handleResize()

  if (authStore.isAuthenticated) {
    updateCurrentTime()
    timeInterval = setInterval(updateCurrentTime, 60000)
  }

  // Add event listeners
  document.addEventListener('click', handleClickOutside)
  window.addEventListener('resize', handleResize)
})

onUnmounted(() => {
  if (timeInterval) {
    clearInterval(timeInterval)
  }

  // Remove event listeners
  document.removeEventListener('click', handleClickOutside)
  window.removeEventListener('resize', handleResize)
})
</script>

<style scoped>
/* Animation for dropdown arrow */
.rotate-180 {
  transform: rotate(180deg);
}

/* Smooth sidebar transition */
aside {
  z-index: 40;
}

/* Responsive adjustments */
@media (max-width: 1024px) {
  main {
    margin-left: 0 !important;
  }
}
</style>
