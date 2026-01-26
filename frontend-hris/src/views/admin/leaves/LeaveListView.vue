<template>
  <AppLayout>
    <div class="p-6">
      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">
          {{ authStore.user?.role === 'worker' ? 'My Leave Requests' : 'Leave Management' }}
        </h1>
        <button
          v-if="authStore.user?.role === 'worker'"
          @click="showAddModal = true"
          class="btn-primary flex items-center"
        >
          <i class="pi pi-plus mr-2"></i>
          Apply Leave
        </button>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-lg shadow mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="form-label">Status</label>
            <select v-model="filters.status" class="form-input" @change="fetchLeaves">
              <option value="">All Status</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
          <div>
            <label class="form-label">Type</label>
            <select v-model="filters.type" class="form-input" @change="fetchLeaves">
              <option value="">All Types</option>
              <option value="annual">Annual</option>
              <option value="sick">Sick</option>
              <option value="personal">Personal</option>
              <option value="maternity">Maternity</option>
              <option value="paternity">Paternity</option>
            </select>
          </div>
          <div>
            <label class="form-label">Start Date</label>
            <input
              v-model="filters.start_date"
              type="date"
              class="form-input"
              @change="fetchLeaves"
            />
          </div>
          <div>
            <label class="form-label">End Date</label>
            <input
              v-model="filters.end_date"
              type="date"
              class="form-input"
              @change="fetchLeaves"
            />
          </div>
        </div>
      </div>

      <!-- Leaves Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="text-center py-8">
          <i class="pi pi-spinner pi-spin text-2xl text-primary-600"></i>
        </div>
        <div v-else-if="leaves.length === 0" class="text-center py-8 text-gray-500">
          No leave requests found
        </div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th v-if="authStore.user?.role !== 'worker'" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Employee
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Type
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Dates
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Days
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Reason
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Status
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="leave in leaves" :key="leave.id" class="hover:bg-gray-50">
                <td v-if="authStore.user?.role !== 'worker'" class="px-6 py-4 whitespace-nowrap">
                  {{ leave.user?.name }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  {{ leave.type_label }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatDate(leave.start_date) }} - {{ formatDate(leave.end_date) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  {{ leave.total_days }} day(s)
                </td>
                <td class="px-6 py-4">
                  <div class="max-w-xs truncate" :title="leave.reason">
                    {{ leave.reason }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getStatusClass(leave.status)" class="status-badge">
                    {{ leave.status_label }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <template v-if="authStore.user?.role === 'worker' && leave.status === 'pending'">
                    <button
                      @click="cancelLeave(leave)"
                      class="text-red-600 hover:text-red-900"
                      title="Cancel"
                    >
                      Cancel
                    </button>
                  </template>
                  <template v-else-if="authStore.user?.role === 'hr' && leave.status === 'pending'">
                    <button
                      @click="approveLeave(leave)"
                      class="text-green-600 hover:text-green-900 mr-3"
                      title="Approve"
                    >
                      Approve
                    </button>
                    <button
                      @click="rejectLeave(leave)"
                      class="text-red-600 hover:text-red-900"
                      title="Reject"
                    >
                      Reject
                    </button>
                  </template>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Apply Leave Modal -->
    <div v-if="showAddModal" class="modal-overlay" @click.self="closeModal">
      <div class="bg-white rounded-lg w-full max-w-2xl">
        <div class="p-6">
          <h3 class="text-lg font-semibold mb-4">Apply for Leave</h3>

          <form @submit.prevent="submitLeave">
            <div class="space-y-4">
              <div>
                <label class="form-label">Leave Type *</label>
                <select v-model="leaveForm.type" class="form-input" required>
                  <option value="annual">Annual Leave</option>
                  <option value="sick">Sick Leave</option>
                  <option value="personal">Personal Leave</option>
                  <option value="maternity">Maternity Leave</option>
                  <option value="paternity">Paternity Leave</option>
                </select>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="form-label">Start Date *</label>
                  <input
                    v-model="leaveForm.start_date"
                    type="date"
                    class="form-input"
                    required
                    :min="today"
                  />
                </div>
                <div>
                  <label class="form-label">End Date *</label>
                  <input
                    v-model="leaveForm.end_date"
                    type="date"
                    class="form-input"
                    required
                    :min="leaveForm.start_date || today"
                  />
                </div>
              </div>

              <div>
                <label class="form-label">Total Days</label>
                <input
                  :value="calculateDays()"
                  type="text"
                  class="form-input bg-gray-50"
                  readonly
                />
              </div>

              <div>
                <label class="form-label">Reason *</label>
                <textarea
                  v-model="leaveForm.reason"
                  class="form-input h-32"
                  required
                  placeholder="Please provide a reason for your leave..."
                ></textarea>
              </div>
            </div>

            <div class="flex justify-end space-x-3 pt-6 border-t mt-6">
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
                {{ saving ? 'Submitting...' : 'Submit' }}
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
      :leave-details="confirmDialog.leaveDetails"
      @confirm="confirmDialog.onConfirm"
      @cancel="confirmDialog.onCancel"
      @close="confirmDialog.visible = false"
    />
  </AppLayout>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth.store'
import CustomConfirm from '@/components/customconfirm/LeavesConfirm.vue'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import AppLayout from '@/components/layout/AppLayout.vue'
import api from '@/services/api'
import dayjs from 'dayjs'

const authStore = useAuthStore()
const toast = useToast()
const confirm = useConfirm()

// State
const loading = ref(false)
const saving = ref(false)
const showAddModal = ref(false)
const leaves = ref([])

// Filters
const filters = reactive({
  status: '',
  type: '',
  start_date: '',
  end_date: ''
})

// Leave Form
const leaveForm = reactive({
  type: 'annual',
  start_date: '',
  end_date: '',
  reason: ''
})

// Computed
const today = computed(() => dayjs().format('YYYY-MM-DD'))

// Methods
const fetchLeaves = async () => {
  loading.value = true
  try {
    let url = '/leaves'
    let params = { ...filters }

    if (authStore.user?.role === 'worker') {
      url = '/leaves/my-leaves'
    }

    const response = await api.get(url, { params })
    leaves.value = response.data.data
  } catch (error) {
    console.error('Error fetching leaves:', error)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to load leave requests',
      life: 3000
    })
  } finally {
    loading.value = false
  }
}

const calculateDays = () => {
  if (!leaveForm.start_date || !leaveForm.end_date) return '0'

  const start = dayjs(leaveForm.start_date)
  const end = dayjs(leaveForm.end_date)
  const days = end.diff(start, 'day') + 1

  return days > 0 ? days : '0'
}

const submitLeave = async () => {
  saving.value = true
  try {
    const days = calculateDays()
    if (days === '0') {
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Invalid date range',
        life: 3000
      })
      return
    }

    const data = {
      ...leaveForm,
      total_days: days
    }

    await api.post('/leaves', data)

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: 'Leave request submitted successfully',
      life: 3000
    })

    closeModal()
    fetchLeaves()
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Failed to submit leave request'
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

// State untuk confirm dialog
const confirmDialog = reactive({
  visible: false,
  title: '',
  message: '',
  icon: 'pi pi-exclamation-triangle',
  type: 'warning',
  confirmLabel: 'Confirm',
  cancelLabel: 'Cancel',
  leaveDetails: null,
  onConfirm: () => {},
  onCancel: () => {},
  currentLeaveId: null
})

const cancelLeave = async (leave) => {
  confirmDialog.title = 'Confirm Cancellation'
  confirmDialog.message = 'Are you sure you want to cancel this leave request?'
  confirmDialog.icon = 'pi pi-exclamation-triangle'
  confirmDialog.type = 'warning'
  confirmDialog.confirmLabel = 'Approve'
  confirmDialog.cancelLabel = 'Cancel'
  confirmDialog.currentLeaveId = leave.id

  confirmDialog.leaveDetails = {
    employee: leave.user?.name || 'Employee',
    days: leave.total_days || 0,
    reason: leave.reason || 'No reason provided',
    type: leave.type_label || leave.type,
    dates: `${formatDate(leave.start_date)} - ${formatDate(leave.end_date)}`
  }

  confirmDialog.onConfirm = async () => {
    try {
      await api.put(`/leaves/${confirmDialog.currentLeaveId}/cancel`)
      toast.add({
        severity: 'warning',
        summary: 'Cancelled',
        detail: 'Leave request has been cancelled',
        life: 3000
      })
      fetchLeaves()
    } catch (error) {
      console.error('Error cancelling leave:', error)
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to cancel leave request',
        life: 3000
      })
    }
  }

  confirmDialog.onCancel = () => {
    console.log('Cancelled')
  }

  confirmDialog.visible = true
}

// Approve
const approveLeave = async (leave) => {
  confirmDialog.title = 'Approve Leave Request'
  confirmDialog.message = 'Are you sure you want to approve this leave request?'
  confirmDialog.icon = 'pi pi-check-circle'
  confirmDialog.type = 'success'
  confirmDialog.confirmLabel = 'Approve'
  confirmDialog.cancelLabel = 'Cancel'
  confirmDialog.currentLeaveId = leave.id

  confirmDialog.leaveDetails = {
    employee: leave.user?.name || 'Employee',
    days: leave.total_days || 0,
    reason: leave.reason || 'No reason provided',
    type: leave.type_label || leave.type,
    dates: `${formatDate(leave.start_date)} - ${formatDate(leave.end_date)}`
  }

  confirmDialog.onConfirm = async () => {
    try {
      await api.put(`/leaves/${confirmDialog.currentLeaveId}/approve`)
      toast.add({
        severity: 'success',
        summary: 'Approved',
        detail: 'Leave request has been approved',
        life: 3000
      })
      fetchLeaves()
    } catch (error) {
      console.error('Error approving leave:', error)
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to approve leave request',
        life: 3000
      })
    }
  }

  confirmDialog.onCancel = () => {
    console.log('Approval cancelled')
  }

  confirmDialog.visible = true
}

// Reject
const rejectLeave = async (leave) => {
  confirmDialog.title = 'Reject Leave Request'
  confirmDialog.message = 'Are you sure you want to reject this leave request?'
  confirmDialog.icon = 'pi pi-times-circle'
  confirmDialog.type = 'danger'
  confirmDialog.confirmLabel = 'Reject'
  confirmDialog.cancelLabel = 'Cancel'
  confirmDialog.currentLeaveId = leave.id

  confirmDialog.leaveDetails = {
    employee: leave.user?.name || 'Employee',
    days: leave.total_days || 0,
    reason: leave.reason || 'No reason provided',
    type: leave.type_label || leave.type,
    dates: `${formatDate(leave.start_date)} - ${formatDate(leave.end_date)}`
  }

  confirmDialog.onConfirm = async () => {
    try {
      await api.put(`/leaves/${confirmDialog.currentLeaveId}/reject`, {
        reason: 'Rejected by HR'
      })
      toast.add({
        severity: 'success',
        summary: 'Rejected',
        detail: 'Leave request has been rejected',
        life: 3000
      })
      fetchLeaves()
    } catch (error) {
      console.error('Error rejecting leave:', error)
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to reject leave request',
        life: 3000
      })
    }
  }

  confirmDialog.onCancel = () => {
    console.log('Rejection cancelled')
  }

  confirmDialog.visible = true
}

const closeModal = () => {
  showAddModal.value = false
  resetForm()
}

const resetForm = () => {
  Object.assign(leaveForm, {
    type: 'annual',
    start_date: '',
    end_date: '',
    reason: ''
  })
}

const formatDate = (date) => {
  return dayjs(date).format('MMM D, YYYY')
}

const getStatusClass = (status) => {
  const classes = {
    pending: 'status-pending',
    approved: 'status-approved',
    rejected: 'status-rejected',
    cancelled: 'bg-gray-100 text-gray-800'
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}

// Lifecycle
onMounted(() => {
  fetchLeaves()
})
</script>
