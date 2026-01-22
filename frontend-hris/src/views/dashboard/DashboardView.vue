<template>
  <AppLayout>
    <div class="p-6">
      <!-- Welcome Section -->
      <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">
          Welcome back, {{ authStore.user?.name }}!
        </h1>
        <p class="text-gray-600 mt-2">
          {{ getGreetingMessage() }}
        </p>
      </div>

      <!-- Stats Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="card">
          <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
              <i class="pi pi-users text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm text-gray-600">Total Employees</p>
              <p class="text-2xl font-bold">{{ stats.totalEmployees || 0 }}</p>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="flex items-center">
            <div class="p-3 rounded-full bg-green-100 text-green-600">
              <i class="pi pi-calendar text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm text-gray-600">On Leave Today</p>
              <p class="text-2xl font-bold">{{ stats.onLeaveToday || 0 }}</p>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="flex items-center">
            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
              <i class="pi pi-clock text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm text-gray-600">Pending Approvals</p>
              <p class="text-2xl font-bold">{{ stats.pendingApprovals || 0 }}</p>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="flex items-center">
            <div class="p-3 rounded-full bg-purple-100 text-purple-600">
              <i class="pi pi-money-bill text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm text-gray-600">Pending Reimbursements</p>
              <p class="text-2xl font-bold">Rp {{ formatNumber(stats.pendingReimbursements) || 0 }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions based on Role -->
      <div class="mb-8">
        <h2 class="text-lg font-semibold mb-4">Quick Actions</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <!-- Worker Actions -->
          <template v-if="authStore.user?.role === 'worker'">
            <router-link to="/attendance" class="card hover:shadow-lg transition-shadow">
              <div class="flex items-center">
                <i class="pi pi-calendar text-primary-600 text-xl"></i>
                <div class="ml-4">
                  <h3 class="font-medium">Check Attendance</h3>
                  <p class="text-sm text-gray-600">View your attendance record</p>
                </div>
              </div>
            </router-link>

            <router-link to="/leaves" class="card hover:shadow-lg transition-shadow">
              <div class="flex items-center">
                <i class="pi pi-calendar-times text-green-600 text-xl"></i>
                <div class="ml-4">
                  <h3 class="font-medium">Apply Leave</h3>
                  <p class="text-sm text-gray-600">Submit a leave request</p>
                </div>
              </div>
            </router-link>

            <router-link to="/reimbursements" class="card hover:shadow-lg transition-shadow">
              <div class="flex items-center">
                <i class="pi pi-money-bill text-purple-600 text-xl"></i>
                <div class="ml-4">
                  <h3 class="font-medium">Submit Reimbursement</h3>
                  <p class="text-sm text-gray-600">Claim your expenses</p>
                </div>
              </div>
            </router-link>
          </template>

          <!-- HR Actions -->
          <template v-if="authStore.user?.role === 'hr'">
            <router-link to="/users" class="card hover:shadow-lg transition-shadow">
              <div class="flex items-center">
                <i class="pi pi-users text-primary-600 text-xl"></i>
                <div class="ml-4">
                  <h3 class="font-medium">Manage Users</h3>
                  <p class="text-sm text-gray-600">View and manage employees</p>
                </div>
              </div>
            </router-link>

            <div class="card hover:shadow-lg transition-shadow cursor-pointer">
              <div class="flex items-center">
                <i class="pi pi-calendar-check text-green-600 text-xl"></i>
                <div class="ml-4">
                  <h3 class="font-medium">Approve Leaves</h3>
                  <p class="text-sm text-gray-600">Review pending leave requests</p>
                </div>
              </div>
            </div>

            <div class="card hover:shadow-lg transition-shadow cursor-pointer">
              <div class="flex items-center">
                <i class="pi pi-chart-bar text-yellow-600 text-xl"></i>
                <div class="ml-4">
                  <h3 class="font-medium">Attendance Reports</h3>
                  <p class="text-sm text-gray-600">View attendance statistics</p>
                </div>
              </div>
            </div>
          </template>

          <!-- Finance Actions -->
          <template v-if="authStore.user?.role === 'finance'">
            <div class="card hover:shadow-lg transition-shadow cursor-pointer">
              <div class="flex items-center">
                <i class="pi pi-money-bill text-green-600 text-xl"></i>
                <div class="ml-4">
                  <h3 class="font-medium">Approve Reimbursements</h3>
                  <p class="text-sm text-gray-600">Review pending claims</p>
                </div>
              </div>
            </div>

            <div class="card hover:shadow-lg transition-shadow cursor-pointer">
              <div class="flex items-center">
                <i class="pi pi-credit-card text-blue-600 text-xl"></i>
                <div class="ml-4">
                  <h3 class="font-medium">Process Payments</h3>
                  <p class="text-sm text-gray-600">Mark reimbursements as paid</p>
                </div>
              </div>
            </div>
          </template>
        </div>
      </div>

      <!-- Recent Activities -->
      <div class="card">
        <h2 class="text-lg font-semibold mb-4">Recent Activities</h2>
        <div v-if="loading" class="text-center py-8">
          <i class="pi pi-spinner pi-spin text-2xl text-primary-600"></i>
        </div>
        <div v-else-if="activities.length === 0" class="text-center py-8 text-gray-500">
          No recent activities
        </div>
        <div v-else class="space-y-4">
          <div v-for="activity in activities" :key="activity.id" class="flex items-start border-b pb-4 last:border-0">
            <div class="flex-shrink-0">
              <div :class="getActivityIconClass(activity.type)" class="w-8 h-8 rounded-full flex items-center justify-center">
                <i :class="getActivityIcon(activity.type)" class="text-sm"></i>
              </div>
            </div>
            <div class="ml-4 flex-1">
              <p class="text-sm">{{ activity.description }}</p>
              <p class="text-xs text-gray-500 mt-1">{{ formatDate(activity.created_at) }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth.store'
import AppLayout from '@/components/layout/AppLayout.vue'
import api from '@/services/api'
import dayjs from 'dayjs'

const authStore = useAuthStore()
const loading = ref(false)
const stats = ref({})
const activities = ref([])

const getGreetingMessage = () => {
  const hour = new Date().getHours()
  if (hour < 12) return 'Good morning!'
  if (hour < 18) return 'Good afternoon!'
  return 'Good evening!'
}

const formatNumber = (num) => {
  if (!num) return '0'
  return new Intl.NumberFormat('id-ID').format(num)
}

const formatDate = (date) => {
  return dayjs(date).format('MMM D, YYYY HH:mm')
}

const getActivityIcon = (type) => {
  const icons = {
    attendance: 'pi pi-calendar',
    leave: 'pi pi-calendar-times',
    reimbursement: 'pi pi-money-bill',
    user: 'pi pi-user',
    department: 'pi pi-building'
  }
  return icons[type] || 'pi pi-info-circle'
}

const getActivityIconClass = (type) => {
  const classes = {
    attendance: 'bg-blue-100 text-blue-600',
    leave: 'bg-green-100 text-green-600',
    reimbursement: 'bg-purple-100 text-purple-600',
    user: 'bg-yellow-100 text-yellow-600',
    department: 'bg-red-100 text-red-600'
  }
  return classes[type] || 'bg-gray-100 text-gray-600'
}

const fetchDashboardData = async () => {
  loading.value = true
  try {
    // In a real app, you would have a dedicated dashboard endpoint
    // For now, we'll simulate with multiple calls

    // Fetch stats based on role
    if (authStore.user?.role === 'superadmin' || authStore.user?.role === 'hr') {
      const [usersRes, leavesRes, reimbursementsRes] = await Promise.all([
        api.get('/users'),
        api.get('/leaves?status=pending'),
        api.get('/reimbursements?status=pending')
      ])

      stats.value = {
        totalEmployees: usersRes.data.meta?.total || 0,
        onLeaveToday: 0, // You would calculate this from leave data
        pendingApprovals: (leavesRes.data.meta?.total || 0) + (reimbursementsRes.data.meta?.total || 0),
        pendingReimbursements: reimbursementsRes.data.data?.reduce((sum, item) => sum + item.amount, 0) || 0
      }
    } else if (authStore.user?.role === 'finance') {
      const [reimbursementsRes] = await Promise.all([
        api.get('/reimbursements?status=approved')
      ])

      stats.value = {
        totalEmployees: 0,
        onLeaveToday: 0,
        pendingApprovals: 0,
        pendingReimbursements: reimbursementsRes.data.data?.reduce((sum, item) => sum + item.amount, 0) || 0
      }
    } else if (authStore.user?.role === 'worker') {
      const [attendanceRes, leavesRes] = await Promise.all([
        api.get('/attendance/my-attendance'),
        api.get('/leaves/my-leaves')
      ])

      const today = dayjs().format('YYYY-MM-DD')
      const todayAttendance = attendanceRes.data.data.attendances?.find(a => a.date === today)

      stats.value = {
        presentDays: attendanceRes.data.data.summary?.total_present || 0,
        leaveBalance: 12, // Hardcoded for demo
        pendingLeaves: leavesRes.data.data?.filter(l => l.status === 'pending').length || 0,
        todayStatus: todayAttendance ? 'Present' : 'Not checked in'
      }
    }

    // Fetch activities
    // This would come from an activity log endpoint
    activities.value = [
      {
        id: 1,
        type: 'attendance',
        description: 'Checked in at 08:30 AM',
        created_at: new Date().toISOString()
      },
      {
        id: 2,
        type: 'leave',
        description: 'Submitted annual leave request',
        created_at: new Date(Date.now() - 86400000).toISOString()
      },
      {
        id: 3,
        type: 'reimbursement',
        description: 'Submitted transportation reimbursement',
        created_at: new Date(Date.now() - 172800000).toISOString()
      }
    ]
  } catch (error) {
    console.error('Error fetching dashboard data:', error)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchDashboardData()
})
</script>
