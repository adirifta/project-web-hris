<template>
  <AppLayout>
    <div class="p-6">
      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">User Management</h1>
        <button
          v-if="authStore.user?.role === 'hr' || authStore.user?.role === 'superadmin'"
          @click="showAddModal = true"
          class="btn-primary flex items-center"
        >
          <i class="pi pi-plus mr-2"></i>
          Add User
        </button>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-lg shadow mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="form-label">Search</label>
            <input
              v-model="filters.search"
              type="text"
              placeholder="Search by name or email..."
              class="form-input"
              @input="fetchUsers"
            />
          </div>
          <div>
            <label class="form-label">Role</label>
            <select v-model="filters.role" class="form-input" @change="fetchUsers">
              <option value="">All Roles</option>
              <option value="superadmin">Super Admin</option>
              <option value="hr">HR</option>
              <option value="finance">Finance</option>
              <option value="worker">Worker</option>
            </select>
          </div>
          <div>
            <label class="form-label">Department</label>
            <select v-model="filters.department_id" class="form-input" @change="fetchUsers">
              <option value="">All Departments</option>
              <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                {{ dept.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="form-label">Status</label>
            <select v-model="filters.is_active" class="form-input" @change="fetchUsers">
              <option value="">All Status</option>
              <option value="1">Active</option>
              <option value="0">Inactive</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Users Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="text-center py-8">
          <i class="pi pi-spinner pi-spin text-2xl text-primary-600"></i>
        </div>
        <div v-else-if="users.length === 0" class="text-center py-8 text-gray-500">
          No users found
        </div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Name
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Email
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Role
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Department
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Position
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Status
                </th>
                <th v-if="authStore.user?.role === 'hr'" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="user in users" :key="user.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="flex-shrink-0 h-10 w-10">
                      <div class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center">
                        <span class="text-primary-600 font-medium">{{ getUserInitials(user.name) }}</span>
                      </div>
                    </div>
                    <div class="ml-4">
                      <div class="text-sm font-medium text-gray-900">{{ user.name }}</div>
                      <div class="text-sm text-gray-500">{{ user.employee?.employee_number }}</div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ user.email }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getRoleBadgeClass(user.role)" class="status-badge">
                    {{ user.role_label }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ user.department?.name || '-' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ user.position?.name || '-' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="user.is_active ? 'status-approved' : 'status-rejected'" class="status-badge">
                    {{ user.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td v-if="authStore.user?.role === 'hr'" class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <button
                    @click="editUser(user)"
                    class="text-primary-600 hover:text-primary-900 mr-3"
                    title="Edit"
                  >
                    <i class="pi pi-pencil"></i>
                  </button>
                  <button
                    @click="confirmDelete(user)"
                    class="text-red-600 hover:text-red-900"
                    title="Delete"
                  >
                    <i class="pi pi-trash"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.total > 0" class="px-6 py-4 border-t border-gray-200">
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
              Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }} results
            </div>
            <div class="flex space-x-2">
              <button
                @click="changePage(pagination.current_page - 1)"
                :disabled="pagination.current_page === 1"
                class="px-3 py-1 border rounded-md disabled:opacity-50"
              >
                Previous
              </button>
              <span class="px-3 py-1">
                Page {{ pagination.current_page }} of {{ pagination.last_page }}
              </span>
              <button
                @click="changePage(pagination.current_page + 1)"
                :disabled="pagination.current_page === pagination.last_page"
                class="px-3 py-1 border rounded-md disabled:opacity-50"
              >
                Next
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div v-if="showAddModal || showEditModal" class="modal-overlay" @click.self="closeModal">
      <div class="bg-white rounded-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="p-6">
          <h3 class="text-lg font-semibold mb-4">
            {{ showEditModal ? 'Edit User' : 'Add New User' }}
          </h3>

          <form @submit.prevent="saveUser">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
              <div>
                <label class="form-label">Full Name *</label>
                <input
                  v-model="userForm.name"
                  type="text"
                  class="form-input"
                  required
                />
              </div>
              <div>
                <label class="form-label">Email *</label>
                <input
                  v-model="userForm.email"
                  type="email"
                  class="form-input"
                  required
                />
              </div>
              <div>
                <label class="form-label">Password {{ showEditModal ? '(leave blank to keep unchanged)' : '*' }}</label>
                <input
                  v-model="userForm.password"
                  type="password"
                  class="form-input"
                  :required="!showEditModal"
                />
              </div>
              <div>
                <label class="form-label">Confirm Password</label>
                <input
                  v-model="userForm.password_confirmation"
                  type="password"
                  class="form-input"
                  :required="!showEditModal"
                />
              </div>
              <div>
                <label class="form-label">Role *</label>
                <select v-model="userForm.role" class="form-input" required>
                  <option value="superadmin">Super Admin</option>
                  <option value="hr">HR</option>
                  <option value="finance">Finance</option>
                  <option value="worker">Worker</option>
                </select>
              </div>
              <div>
                <label class="form-label">Department</label>
                <select v-model="userForm.department_id" class="form-input">
                  <option value="">Select Department</option>
                  <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                    {{ dept.name }}
                  </option>
                </select>
              </div>
              <div>
                <label class="form-label">Position</label>
                <select v-model="userForm.position_id" class="form-input">
                  <option value="">Select Position</option>
                  <option v-for="pos in positions" :key="pos.id" :value="pos.id">
                    {{ pos.name }}
                  </option>
                </select>
              </div>
              <div>
                <label class="form-label">Phone</label>
                <input
                  v-model="userForm.phone"
                  type="text"
                  class="form-input"
                />
              </div>
              <div>
                <label class="form-label">Join Date *</label>
                <input
                  v-model="userForm.join_date"
                  type="date"
                  class="form-input"
                  required
                />
              </div>
              <div>
                <label class="form-label">Salary</label>
                <input
                  v-model="userForm.salary"
                  type="number"
                  class="form-input"
                  min="0"
                />
              </div>
              <div class="flex items-center">
                <input
                  v-model="userForm.is_active"
                  type="checkbox"
                  class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                />
                <label class="ml-2 block text-sm text-gray-900">
                  Active Status
                </label>
              </div>
            </div>

            <!-- Employee Details -->
            <div v-if="!showEditModal" class="mb-6">
              <h4 class="text-md font-semibold mb-3 text-gray-700">Employee Details</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="form-label">Employee Number *</label>
                  <input
                    v-model="userForm.employee_number"
                    type="text"
                    class="form-input"
                    :required="!showEditModal"
                  />
                </div>
                <div>
                  <label class="form-label">NIK (KTP) *</label>
                  <input
                    v-model="userForm.nik"
                    type="text"
                    class="form-input"
                    :required="!showEditModal"
                  />
                </div>
                <div>
                  <label class="form-label">Date of Birth *</label>
                  <input
                    v-model="userForm.date_of_birth"
                    type="date"
                    class="form-input"
                    :required="!showEditModal"
                  />
                </div>
                <div>
                  <label class="form-label">Place of Birth *</label>
                  <input
                    v-model="userForm.place_of_birth"
                    type="text"
                    class="form-input"
                    :required="!showEditModal"
                  />
                </div>
                <div>
                  <label class="form-label">Gender *</label>
                  <select v-model="userForm.gender" class="form-input" :required="!showEditModal">
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                  </select>
                </div>
                <div>
                  <label class="form-label">Marital Status *</label>
                  <select v-model="userForm.marital_status" class="form-input" :required="!showEditModal">
                    <option value="single">Single</option>
                    <option value="married">Married</option>
                    <option value="divorced">Divorced</option>
                    <option value="widowed">Widowed</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="flex justify-end space-x-3 pt-4 border-t">
              <button
                type="button"
                @click="closeModal"
                class="btn-secondary"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="saving"
                class="btn-primary"
              >
                {{ saving ? 'Saving...' : 'Save' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <CustomConfirm
      v-if="confirmDialog.visible"
      :visible="confirmDialog.visible"
      :title="confirmDialog.title"
      :message="confirmDialog.message"
      :icon="confirmDialog.icon"
      :type="confirmDialog.type"
      :confirm-label="confirmDialog.confirmLabel"
      :cancel-label="confirmDialog.cancelLabel"
      :user-details="confirmDialog.userDetails"
      @confirm="confirmDialog.onConfirm"
      @cancel="confirmDialog.onCancel"
      @close="confirmDialog.visible = false"
    />
  </AppLayout>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue'
import { useAuthStore } from '@/stores/auth.store'
import CustomConfirm from '@/components/customconfirm/UserConfirm.vue'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import AppLayout from '@/components/layout/AppLayout.vue'
import api from '@/services/api'

const authStore = useAuthStore()
const confirm = useConfirm()
const toast = useToast()

// State
const loading = ref(false)
const saving = ref(false)
const showAddModal = ref(false)
const showEditModal = ref(false)
const users = ref([])
const departments = ref([])
const positions = ref([])

// Filters
const filters = reactive({
  search: '',
  role: '',
  department_id: '',
  is_active: ''
})

// Pagination
const pagination = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
  from: 0,
  to: 0
})

// User Form
const userForm = reactive({
  id: null,
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'worker',
  department_id: '',
  position_id: '',
  phone: '',
  address: '',
  join_date: new Date().toISOString().split('T')[0],
  salary: '',
  is_active: true,

  // Employee fields
  employee_number: '',
  nik: '',
  date_of_birth: '',
  place_of_birth: '',
  gender: 'male',
  marital_status: 'single',
  blood_type: '',
  religion: '',
  emergency_contact: '',
  bank_account_number: '',
  bank_name: ''
})

// Methods
const fetchUsers = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.current_page,
      per_page: pagination.per_page,
      ...filters
    }

    const response = await api.get('/users', { params })
    users.value = response.data.data
    Object.assign(pagination, response.data.meta)
  } catch (error) {
    console.error('Error fetching users:', error)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to load users',
      life: 3000
    })
  } finally {
    loading.value = false
  }
}

// State untuk confirm dialog
const confirmDialog = reactive({
  visible: false,
  title: '',
  message: '',
  icon: 'pi pi-exclamation-triangle',
  type: 'warning',
  confirmLabel: 'Confirm',
  cancelLabel: 'Cancel',
  userDetails: null,
  onConfirm: () => {},
  onCancel: () => {},
  currentUser: null
})

const fetchDepartments = async () => {
  try {
    const response = await api.get('/departments')
    departments.value = response.data.data
  } catch (error) {
    console.error('Error fetching departments:', error)
  }
}

const fetchPositions = async () => {
  try {
    const response = await api.get('/positions')
    positions.value = response.data.data
  } catch (error) {
    console.error('Error fetching positions:', error)
  }
}

const getUserInitials = (name) => {
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

const getRoleBadgeClass = (role) => {
  const classes = {
    superadmin: 'bg-purple-100 text-purple-800',
    hr: 'bg-blue-100 text-blue-800',
    finance: 'bg-green-100 text-green-800',
    worker: 'bg-gray-100 text-gray-800'
  }
  return classes[role] || 'bg-gray-100 text-gray-800'
}

const editUser = (user) => {
  Object.assign(userForm, {
    id: user.id,
    name: user.name,
    email: user.email,
    role: user.role,
    department_id: user.department?.id || '',
    position_id: user.position?.id || '',
    phone: user.phone || '',
    address: user.address || '',
    join_date: user.join_date || new Date().toISOString().split('T')[0],
    salary: user.salary || '',
    is_active: user.is_active
  })
  showEditModal.value = true
}

const confirmDelete = (user) => {
  confirmDialog.title = 'Confirm Delete'
  confirmDialog.message = `Are you sure you want to delete '${user.name}'? This action cannot be undone.`
  confirmDialog.icon = 'pi pi-exclamation-triangle'
  confirmDialog.type = 'success'
  confirmDialog.confirmLabel = 'Delete'
  confirmDialog.cancelLabel = 'Cancel'
  confirmDialog.currentUser = user

  confirmDialog.userDetails = {
    user: user.name,
    email: user.email,
    role: user.role,
    department: user.department?.name || 'N/A',
    position: user.position?.name || 'N/A'
  }
  confirmDialog.onConfirm = () => {
    deleteUser(user)
    confirmDialog.visible = false
  }
  confirmDialog.onCancel = () => {
    confirmDialog.visible = false
  }
  confirmDialog.visible = true
}

const deleteUser = async (id) => {
  try {
    await api.delete(`/users/${id}`)
    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: 'User deleted successfully',
      life: 3000
    })
    fetchUsers()
  } catch (error) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to delete user',
      life: 3000
    })
  }
}

const saveUser = async () => {
  saving.value = true
  try {
    const url = showEditModal.value
      ? `/users/${userForm.id}`
      : '/users'

    const method = showEditModal.value ? 'put' : 'post'

    await api[method](url, userForm)

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: `User ${showEditModal.value ? 'updated' : 'created'} successfully`,
      life: 3000
    })

    closeModal()
    fetchUsers()
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Failed to save user'
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: errorMessage,
      life: 3000
    })
  } finally {
    saving.value = false
  }
}

const closeModal = () => {
  showAddModal.value = false
  showEditModal.value = false
  resetForm()
}

const resetForm = () => {
  Object.assign(userForm, {
    id: null,
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'worker',
    department_id: '',
    position_id: '',
    phone: '',
    address: '',
    join_date: new Date().toISOString().split('T')[0],
    salary: '',
    is_active: true,
    employee_number: '',
    nik: '',
    date_of_birth: '',
    place_of_birth: '',
    gender: 'male',
    marital_status: 'single',
    blood_type: '',
    religion: '',
    emergency_contact: '',
    bank_account_number: '',
    bank_name: ''
  })
}

const changePage = (page) => {
  if (page >= 1 && page <= pagination.last_page) {
    pagination.current_page = page
    fetchUsers()
  }
}

// Lifecycle
onMounted(() => {
  fetchUsers()
  fetchDepartments()
  fetchPositions()
})
</script>
