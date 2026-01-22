<template>
  <AppLayout>
    <div class="p-6">
      <div class="max-w-4xl mx-auto">
        <!-- Profile Header -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="h-20 w-20 rounded-full bg-primary-100 flex items-center justify-center">
                <span class="text-2xl font-bold text-primary-600">
                  {{ getUserInitials(authStore.user?.name) }}
                </span>
              </div>
            </div>
            <div class="ml-6">
              <h1 class="text-2xl font-bold text-gray-800">{{ authStore.user?.name }}</h1>
              <p class="text-gray-600">{{ authStore.user?.email }}</p>
              <span :class="getRoleBadgeClass(authStore.user?.role)" class="status-badge mt-2">
                {{ authStore.user?.role_label }}
              </span>
            </div>
          </div>
        </div>

        <!-- Tabs -->
        <div class="mb-6">
          <div class="border-b border-gray-200">
            <nav class="flex space-x-8">
              <button
                @click="activeTab = 'personal'"
                :class="activeTab === 'personal' ? 'border-primary-500 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                class="py-2 px-1 border-b-2 font-medium text-sm"
              >
                Personal Information
              </button>
              <button
                @click="activeTab = 'employment'"
                :class="activeTab === 'employment' ? 'border-primary-500 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                class="py-2 px-1 border-b-2 font-medium text-sm"
              >
                Employment Details
              </button>
              <button
                @click="activeTab = 'security'"
                :class="activeTab === 'security' ? 'border-primary-500 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                class="py-2 px-1 border-b-2 font-medium text-sm"
              >
                Security
              </button>
            </nav>
          </div>
        </div>

        <!-- Personal Information Tab -->
        <div v-if="activeTab === 'personal'" class="bg-white rounded-lg shadow">
          <div class="p-6">
            <h2 class="text-lg font-semibold mb-4">Personal Information</h2>
            <form @submit.prevent="updateProfile">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label class="form-label">Full Name</label>
                  <input
                    v-model="profileForm.name"
                    type="text"
                    class="form-input"
                    required
                  />
                </div>
                <div>
                  <label class="form-label">Email</label>
                  <input
                    v-model="profileForm.email"
                    type="email"
                    class="form-input"
                    required
                  />
                </div>
                <div>
                  <label class="form-label">Phone Number</label>
                  <input
                    v-model="profileForm.phone"
                    type="text"
                    class="form-input"
                  />
                </div>
                <div>
                  <label class="form-label">Address</label>
                  <textarea
                    v-model="profileForm.address"
                    class="form-input"
                    rows="3"
                  ></textarea>
                </div>
              </div>
              <div class="flex justify-end mt-6">
                <button
                  type="submit"
                  :disabled="saving"
                  class="btn-primary"
                >
                  {{ saving ? 'Saving...' : 'Save Changes' }}
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Employment Details Tab -->
        <div v-else-if="activeTab === 'employment'" class="bg-white rounded-lg shadow">
          <div class="p-6">
            <h2 class="text-lg font-semibold mb-4">Employment Details</h2>
            <div class="space-y-4">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="form-label text-gray-500">Employee Number</label>
                  <p class="font-medium">{{ userDetails.employee?.employee_number || '-' }}</p>
                </div>
                <div>
                  <label class="form-label text-gray-500">NIK (KTP)</label>
                  <p class="font-medium">{{ userDetails.employee?.nik || '-' }}</p>
                </div>
                <div>
                  <label class="form-label text-gray-500">Department</label>
                  <p class="font-medium">{{ userDetails.department?.name || '-' }}</p>
                </div>
                <div>
                  <label class="form-label text-gray-500">Position</label>
                  <p class="font-medium">{{ userDetails.position?.name || '-' }}</p>
                </div>
                <div>
                  <label class="form-label text-gray-500">Join Date</label>
                  <p class="font-medium">{{ formatDate(userDetails.join_date) }}</p>
                </div>
                <div>
                  <label class="form-label text-gray-500">Salary</label>
                  <p class="font-medium">{{ formatCurrency(userDetails.salary) }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Security Tab -->
        <div v-else-if="activeTab === 'security'" class="bg-white rounded-lg shadow">
          <div class="p-6">
            <h2 class="text-lg font-semibold mb-4">Change Password</h2>
            <form @submit.prevent="changePassword">
              <div class="space-y-4 max-w-md">
                <div>
                  <label class="form-label">Current Password</label>
                  <input
                    v-model="passwordForm.current_password"
                    type="password"
                    class="form-input"
                    required
                  />
                </div>
                <div>
                  <label class="form-label">New Password</label>
                  <input
                    v-model="passwordForm.new_password"
                    type="password"
                    class="form-input"
                    required
                  />
                </div>
                <div>
                  <label class="form-label">Confirm New Password</label>
                  <input
                    v-model="passwordForm.new_password_confirmation"
                    type="password"
                    class="form-input"
                    required
                  />
                </div>
              </div>
              <div class="flex justify-end mt-6">
                <button
                  type="submit"
                  :disabled="changingPassword"
                  class="btn-primary"
                >
                  {{ changingPassword ? 'Changing...' : 'Change Password' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth.store'
import { useToast } from 'primevue/usetoast'
import AppLayout from '@/components/layout/AppLayout.vue'
import api from '@/services/api'
import dayjs from 'dayjs'

const authStore = useAuthStore()
const toast = useToast()

// State
const activeTab = ref('personal')
const saving = ref(false)
const changingPassword = ref(false)
const userDetails = ref({})

// Forms
const profileForm = reactive({
  name: '',
  email: '',
  phone: '',
  address: ''
})

const passwordForm = reactive({
  current_password: '',
  new_password: '',
  new_password_confirmation: ''
})

// Methods
const getUserInitials = (name) => {
  if (!name) return ''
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

const fetchUserDetails = async () => {
  try {
    const response = await api.get('/me')
    userDetails.value = response.data.user

    // Populate profile form
    profileForm.name = userDetails.value.name
    profileForm.email = userDetails.value.email
    profileForm.phone = userDetails.value.phone || ''
    profileForm.address = userDetails.value.address || ''
  } catch (error) {
    console.error('Error fetching user details:', error)
  }
}

const updateProfile = async () => {
  saving.value = true
  try {
    await api.put(`/users/${authStore.user.id}`, profileForm)

    // Update auth store
    authStore.updateUser({
      ...authStore.user,
      ...profileForm
    })

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: 'Profile updated successfully',
      life: 3000
    })
  } catch (error) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to update profile',
      life: 3000
    })
  } finally {
    saving.value = false
  }
}

const changePassword = async () => {
  if (passwordForm.new_password !== passwordForm.new_password_confirmation) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'New passwords do not match',
      life: 3000
    })
    return
  }

  changingPassword.value = true
  try {
    await api.put(`/users/${authStore.user.id}`, {
      password: passwordForm.new_password,
      password_confirmation: passwordForm.new_password_confirmation
    })

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: 'Password changed successfully',
      life: 3000
    })

    // Reset form
    passwordForm.current_password = ''
    passwordForm.new_password = ''
    passwordForm.new_password_confirmation = ''
  } catch (error) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to change password',
      life: 3000
    })
  } finally {
    changingPassword.value = false
  }
}

const formatDate = (date) => {
  if (!date) return '-'
  return dayjs(date).format('MMM D, YYYY')
}

const formatCurrency = (amount) => {
  if (!amount) return '-'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(amount)
}

// Lifecycle
onMounted(() => {
  fetchUserDetails()
})
</script>
