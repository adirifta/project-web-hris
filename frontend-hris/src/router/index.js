import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth.store'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { requiresGuest: true }
  },
  {
    path: '/',
    name: 'Dashboard',
    component: () => import('@/views/dashboard/DashboardView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/users',
    name: 'Users',
    component: () => import('@/views/users/UserListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr']
    }
  },
  {
    path: '/attendance',
    name: 'Attendance',
    component: () => import('@/views/attendance/AttendanceView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/leaves',
    name: 'Leaves',
    component: () => import('@/views/leaves/LeaveListView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/reimbursements',
    name: 'Reimbursements',
    component: () => import('@/views/reimbursements/ReimbursementListView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/profile',
    name: 'Profile',
    component: () => import('@/views/profile/ProfileView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'NotFound',
    component: () => import('@/views/NotFound.vue')
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to, from, next) => {
  const authStore = useAuthStore()

  // Cek jika route membutuhkan authentication
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    next('/login')
    return
  }

  // Cek jika route untuk guest (sudah login tidak boleh akses)
  if (to.meta.requiresGuest && authStore.isAuthenticated) {
    next('/')
    return
  }

  // Cek role-based access
  if (to.meta.requiresRole) {
    const userRole = authStore.user?.role
    if (!userRole || !to.meta.requiresRole.includes(userRole)) {
      // Redirect to dashboard if not authorized
      next('/')
      return
    }
  }

  next()
})

export default router
