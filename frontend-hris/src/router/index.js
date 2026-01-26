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

  // Route Superadmin
  {
    path: '/superadmin',
    name: 'SuperadminDashboard',
    component: () => import('@/views/admin/DashboardView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin']
    }
  },
  {
    path: '/superadmin/users',
    name: 'UsersAdminn',
    component: () => import('@/views/admin/users/UserListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin']
    }
  },
  {
    path: '/superadmin/attendance',
    name: 'SuperadminAttendance',
    component: () => import('@/views/admin/attendance/AttendanceView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin']
    }
  },
  {
    path: '/superadmin/leaves',
    name: 'SuperadminLeaves',
    component: () => import('@/views/admin/leaves/LeaveListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin']
    }
  },
  {
    path: '/superadmin/reimbursements',
    name: 'SuperadminReimbursements',
    component: () => import('@/views/admin/reimbursements/ReimbursementListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin']
    }
  },
  {
    path: '/superadmin/payroll',
    name: 'SuperadminPayroll',
    component: () => import('@/views/admin/payroll/PayrollListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin']
    }
  },

  // Route HR
  {
    path: '/hr',
    name: 'HRDashboard',
    component: () => import('@/views/hr/DashboardView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr']
    }
  },
  {
    path: '/hr/attendance',
    name: 'HRAttendance',
    component: () => import('@/views/hr/attendance/AttendanceView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr']
    }
  },
  {
    path: '/hr/users',
    name: 'Users',
    component: () => import('@/views/hr/users/UserListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr']
    }
  },
  {
    path: '/hr/leaves',
    name: 'HRLeaves',
    component: () => import('@/views/hr/leaves/LeaveListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr']
    }
  },
  {
    path: '/hr/payroll',
    name: 'Payroll',
    component: () => import('@/views/hr/payroll/PayrollListView.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/hr/payroll',
    name: 'Payroll',
    component: () => import('@/views/hr/payroll/PayrollListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr']
    }
  },

  // Route Finance
  {
    path: '/finance',
    name: 'FinanceDashboard',
    component: () => import('@/views/finance/DashboardView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'finance']
    }
  },
  {
    path: '/finance/reimbursements',
    name: 'FinanceReimbursements',
    component: () => import('@/views/finance/reimbursements/ReimbursementListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'finance']
    }
  },
  {
    path: '/finance/payroll',
    name: 'FinancePayroll',
    component: () => import('@/views/finance/payroll/PayrollListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'finance']
    }
  },

  // Route Worker
  {
    path: '/worker',
    name: 'WorkerDashboard',
    component: () => import('@/views/worker/DashboardView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'worker']
    }
  },
  {
    path: '/worker/attendance',
    name: 'Attendance',
    component: () => import('@/views/worker/attendance/AttendanceView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr', 'worker']
    }
  },
  {
    path: '/worker/leaves',
    name: 'Leaves',
    component: () => import('@/views/worker/leaves/LeaveListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr', 'worker']
    }
  },
  {
    path: '/worker/reimbursements',
    name: 'Reimbursements',
    component: () => import('@/views/worker/reimbursements/ReimbursementListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'finance', 'worker']
    }
  },
  {
    path: '/worker/payroll',
    name: 'WorkerPayroll',
    component: () => import('@/views/worker/payroll/PayrollListView.vue'),
    meta: {
      requiresAuth: true,
      requiresRole: ['superadmin', 'hr', 'worker']
    }
  },

  // Route Profile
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
    // Redirect ke dashboard sesuai role
    const userRole = authStore.user?.role
    const redirectPath = getDashboardPathByRole(userRole)
    next(redirectPath)
    return
  }

  // Cek role-based access
  if (to.meta.requiresRole) {
    const userRole = authStore.user?.role
    if (!userRole || !to.meta.requiresRole.includes(userRole)) {
      // Redirect ke dashboard sesuai role jika tidak punya akses
      const redirectPath = getDashboardPathByRole(userRole)
      next(redirectPath)
      return
    }
  }

  next()
})

// Fungsi helper untuk mendapatkan path dashboard berdasarkan role
function getDashboardPathByRole(role) {
  switch (role) {
    case 'superadmin':
      return '/superadmin'
    case 'hr':
      return '/hr'
    case 'finance':
      return '/finance'
    case 'worker':
      return '/worker'
    default:
      return '/'
  }
}

export default router
