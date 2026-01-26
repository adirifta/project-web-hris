<template>
  <AppLayout>
    <div class="p-6">
      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">
          {{ authStore.user?.role === 'worker' ? 'My Reimbursements' : 'Reimbursement Management' }}
        </h1>
        <button
          v-if="authStore.user?.role === 'worker'"
          @click="showAddModal = true"
          class="btn-primary flex items-center"
        >
          <i class="pi pi-plus mr-2"></i>
          New Reimbursement
        </button>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-lg shadow mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="form-label">Status</label>
            <select v-model="filters.status" class="form-input" @change="fetchReimbursements">
              <option value="">All Status</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
              <option value="paid">Paid</option>
            </select>
          </div>
          <div>
            <label class="form-label">Type</label>
            <select v-model="filters.type" class="form-input" @change="fetchReimbursements">
              <option value="">All Types</option>
              <option value="transportation">Transportation</option>
              <option value="meal">Meal</option>
              <option value="accommodation">Accommodation</option>
              <option value="medical">Medical</option>
              <option value="other">Other</option>
            </select>
          </div>
          <div>
            <label class="form-label">Start Date</label>
            <input
              v-model="filters.start_date"
              type="date"
              class="form-input"
              @change="fetchReimbursements"
            />
          </div>
          <div>
            <label class="form-label">End Date</label>
            <input
              v-model="filters.end_date"
              type="date"
              class="form-input"
              @change="fetchReimbursements"
            />
          </div>
        </div>
      </div>

      <!-- Reimbursements Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="text-center py-8">
          <i class="pi pi-spinner pi-spin text-2xl text-primary-600"></i>
        </div>
        <div v-else-if="reimbursements.length === 0" class="text-center py-8 text-gray-500">
          No reimbursements found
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
                  Date
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Amount
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Description
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Receipt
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
              <tr v-for="item in reimbursements" :key="item.id" class="hover:bg-gray-50">
                <td v-if="authStore.user?.role !== 'worker'" class="px-6 py-4 whitespace-nowrap">
                  {{ item.user?.name }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  {{ item.type_label }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatDate(item.date) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="font-medium">Rp {{ formatCurrency(item.amount) }}</span>
                </td>
                <td class="px-6 py-4">
                  <div class="max-w-xs truncate" :title="item.description">
                    {{ item.description }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <a
                    v-if="item.receipt_url"
                    :href="item.receipt_url"
                    target="_blank"
                    class="text-primary-600 hover:text-primary-900"
                  >
                    View
                  </a>
                  <span v-else class="text-gray-500">No receipt</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getStatusClass(item.status)" class="status-badge">
                    {{ item.status_label }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <template v-if="authStore.user?.role === 'worker' && item.status === 'pending'">
                    <button
                      @click="uploadReceipt(item.id)"
                      class="text-primary-600 hover:text-primary-900 mr-3"
                      title="Upload Receipt"
                    >
                      Upload
                    </button>
                  </template>
                  <template v-else-if="authStore.user?.role === 'finance'">
                    <template v-if="item.status === 'pending'">
                      <button
                        @click="approveReimbursement(item)"
                        class="text-green-600 hover:text-green-900 mr-3"
                        title="Approve"
                      >
                        Approve
                      </button>
                      <button
                        @click="rejectReimbursement(item.id)"
                        class="text-red-600 hover:text-red-900 mr-3"
                        title="Reject"
                      >
                        Reject
                      </button>
                    </template>
                    <button
                      v-if="item.status === 'approved'"
                      @click="markAsPaid(item.id)"
                      class="text-blue-600 hover:text-blue-900"
                      title="Mark as Paid"
                    >
                      Pay
                    </button>
                  </template>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Add Reimbursement Modal -->
    <div v-if="showAddModal" class="modal-overlay" @click.self="closeModal">
      <div class="bg-white rounded-lg w-full max-w-2xl">
        <div class="p-6">
          <h3 class="text-lg font-semibold mb-4">New Reimbursement</h3>

          <form @submit.prevent="submitReimbursement">
            <div class="space-y-4">
              <div>
                <label class="form-label">Type *</label>
                <select v-model="reimbursementForm.type" class="form-input" required>
                  <option value="transportation">Transportation</option>
                  <option value="meal">Meal</option>
                  <option value="accommodation">Accommodation</option>
                  <option value="medical">Medical</option>
                  <option value="other">Other</option>
                </select>
              </div>

              <div>
                <label class="form-label">Date *</label>
                <input
                  v-model="reimbursementForm.date"
                  type="date"
                  class="form-input"
                  required
                />
              </div>

              <div>
                <label class="form-label">Amount (IDR) *</label>
                <input
                  v-model.number="reimbursementForm.amount"
                  type="number"
                  class="form-input"
                  required
                  min="0"
                  step="1000"
                  placeholder="0"
                />
              </div>

              <div>
                <label class="form-label">Description *</label>
                <textarea
                  v-model="reimbursementForm.description"
                  class="form-input h-24"
                  required
                  placeholder="Describe the expense..."
                ></textarea>
              </div>

              <div>
                <label class="form-label">Receipt *</label>
                <input
                  type="file"
                  ref="receiptInput"
                  @change="handleReceiptChange"
                  class="form-input p-0 border-0"
                  accept=".jpg,.jpeg,.png,.pdf"
                  required
                />
                <p class="text-sm text-gray-500 mt-1">
                  Accepted formats: JPG, PNG, PDF (Max 5MB)
                </p>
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

    <!-- Upload Receipt Modal -->
    <div v-if="showUploadModal" class="modal-overlay" @click.self="closeUploadModal">
      <div class="bg-white rounded-lg w-full max-w-md">
        <div class="p-6">
          <h3 class="text-lg font-semibold mb-4">Upload Receipt</h3>

          <div class="space-y-4">
            <div>
              <label class="form-label">New Receipt *</label>
              <input
                type="file"
                ref="newReceiptInput"
                @change="handleNewReceiptChange"
                class="form-input p-0 border-0"
                accept=".jpg,.jpeg,.png,.pdf"
                required
              />
              <p class="text-sm text-gray-500 mt-1">
                Accepted formats: JPG, PNG, PDF (Max 5MB)
              </p>
            </div>
          </div>

          <div class="flex justify-end space-x-3 pt-6 border-t mt-6">
            <button
              type="button"
              @click="closeUploadModal"
              class="btn-secondary"
            >
              Cancel
            </button>
            <button
              type="button"
              @click="submitNewReceipt"
              :disabled="saving"
              class="btn-primary"
            >
              {{ saving ? 'Uploading...' : 'Upload' }}
            </button>
          </div>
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
import { ref, reactive, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth.store'
import CustomConfirm from '@/components/customconfirm/ReimbursementConfirm.vue'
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
const showUploadModal = ref(false)
const reimbursements = ref([])
const receiptInput = ref(null)
const newReceiptInput = ref(null)
const selectedReimbursementId = ref(null)

// Filters
const filters = reactive({
  status: '',
  type: '',
  start_date: '',
  end_date: ''
})

// Forms
const reimbursementForm = reactive({
  type: 'transportation',
  date: dayjs().format('YYYY-MM-DD'),
  amount: '',
  description: '',
  receipt: null
})

// Methods
const fetchReimbursements = async () => {
  loading.value = true
  try {
    let url = '/reimbursements'
    let params = { ...filters }

    if (authStore.user?.role === 'worker') {
      url = '/reimbursements/my-reimbursements'
    }

    const response = await api.get(url, { params })
    reimbursements.value = response.data.data
  } catch (error) {
    console.error('Error fetching reimbursements:', error)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to load reimbursements',
      life: 3000
    })
  } finally {
    loading.value = false
  }
}

const handleReceiptChange = (event) => {
  reimbursementForm.receipt = event.target.files[0]
}

const handleNewReceiptChange = (event) => {
  // File will be handled in submitNewReceipt
}

const submitReimbursement = async () => {
  if (!reimbursementForm.receipt) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Please upload a receipt',
      life: 3000
    })
    return
  }

  saving.value = true
  try {
    const formData = new FormData()
    formData.append('type', reimbursementForm.type)
    formData.append('date', reimbursementForm.date)
    formData.append('amount', reimbursementForm.amount)
    formData.append('description', reimbursementForm.description)
    formData.append('receipt', reimbursementForm.receipt)

    await api.post('/reimbursements', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: 'Reimbursement submitted successfully',
      life: 3000
    })

    closeModal()
    fetchReimbursements()
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Failed to submit reimbursement'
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

const uploadReceipt = (id) => {
  selectedReimbursementId.value = id
  showUploadModal.value = true
}

const submitNewReceipt = async () => {
  if (!newReceiptInput.value?.files[0]) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Please select a receipt file',
      life: 3000
    })
    return
  }

  saving.value = true
  try {
    const formData = new FormData()
    formData.append('receipt', newReceiptInput.value.files[0])

    await api.post(`/reimbursements/${selectedReimbursementId.value}/upload-receipt`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: 'Receipt uploaded successfully',
      life: 3000
    })

    closeUploadModal()
    fetchReimbursements()
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Failed to upload receipt'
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

// Approve
const approveReimbursement = async (item) => {
  confirmDialog.title = 'Confirm Approval'
  confirmDialog.message = 'Are you sure you want to approve this reimbursement?'
  confirmDialog.icon = 'pi pi-check-circle'
  confirmDialog.type = 'success'
  confirmDialog.confirmLabel = 'Approve'
  confirmDialog.cancelLabel = 'Cancel'
  confirmDialog.currentLeaveId = item.id

  confirmDialog.leaveDetails = {
    reimbursements: item.user?.name || 'Reimbursement',
    type: item.type || '-',
    dates: `${formatDate(item.date)}`,
    amount: `${formatCurrency(item.amount)}`,
    reason: item.reason || 'No reason provided',
    type: item.type_label || item.type,
  }

  confirmDialog.onConfirm = async () => {
    try {
      await api.put(`/reimbursements/${item.id}/approve`)
      toast.add({
        severity: 'success',
        summary: 'Approved',
        detail: 'Reimbursement has been approved',
        life: 3000
      })
      fetchReimbursements()
    } catch (error) {
      console.error('Error approving reimbursement:', error)
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to approve reimbursement',
        life: 3000
      })
    }
  }

  confirmDialog.onCancel = () => {
    console.log('Approval cancelled')
  }

  confirmDialog.visible = true
}

const rejectReimbursement = async (id) => {
  confirm.require({
    message: 'Are you sure you want to reject this reimbursement?',
    header: 'Confirm Rejection',
    icon: 'pi pi-times-circle',
    rejectLabel: 'Cancel',
    acceptLabel: 'Reject',
    accept: async () => {
      try {
        await api.put(`/reimbursements/${id}/reject`, { reason: 'Rejected by Finance' })
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Reimbursement rejected',
          life: 3000
        })
        fetchReimbursements()
      } catch (error) {
        toast.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to reject reimbursement',
          life: 3000
        })
      }
    }
  })
}

const markAsPaid = async (id) => {
  confirm.require({
    message: 'Are you sure you want to mark this reimbursement as paid?',
    header: 'Confirm Payment',
    icon: 'pi pi-dollar',
    accept: async () => {
      try {
        await api.put(`/reimbursements/${id}/mark-paid`)
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Reimbursement marked as paid',
          life: 3000
        })
        fetchReimbursements()
      } catch (error) {
        toast.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to mark as paid',
          life: 3000
        })
      }
    }
  })
}

const closeModal = () => {
  showAddModal.value = false
  resetForm()
}

const closeUploadModal = () => {
  showUploadModal.value = false
  selectedReimbursementId.value = null
  if (newReceiptInput.value) {
    newReceiptInput.value.value = ''
  }
}

const resetForm = () => {
  Object.assign(reimbursementForm, {
    type: 'transportation',
    date: dayjs().format('YYYY-MM-DD'),
    amount: '',
    description: '',
    receipt: null
  })
  if (receiptInput.value) {
    receiptInput.value.value = ''
  }
}

const formatDate = (date) => {
  return dayjs(date).format('MMM D, YYYY')
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('id-ID').format(amount)
}

const getStatusClass = (status) => {
  const classes = {
    pending: 'status-pending',
    approved: 'status-approved',
    rejected: 'status-rejected',
    paid: 'status-paid'
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}

// Lifecycle
onMounted(() => {
  fetchReimbursements()
})
</script>
