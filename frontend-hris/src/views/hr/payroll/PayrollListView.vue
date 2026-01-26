<template>
  <AppLayout>
    <div class="p-6">
      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">
          {{ authStore.user?.role === 'worker' ? 'My Payroll' : 'Payroll Management' }}
        </h1>
        <div class="flex space-x-3">
          <button
            v-if="canCreatePayroll"
            @click="showGenerateModal = true"
            class="btn-primary flex items-center"
          >
            <i class="pi pi-plus mr-2"></i>
            Generate Payroll
          </button>
          <button
            v-if="canCreatePayroll"
            @click="showAddModal = true"
            class="btn-secondary flex items-center"
          >
            <i class="pi pi-file-edit mr-2"></i>
            Manual Entry
          </button>
          <!-- <button
            @click="exportToExcel"
            class="btn-secondary flex items-center"
          >
            <i class="pi pi-file-excel mr-2"></i>
            Export Excel
          </button> -->
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white p-6 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
              <i class="pi pi-money-bill text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm text-gray-600">Total Payroll</p>
              <p class="text-2xl font-bold">{{ formatCurrency(summary.total_net_salary || 0) }}</p>
            </div>
          </div>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-3 rounded-full bg-green-100 text-green-600">
              <i class="pi pi-check-circle text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm text-gray-600">Paid</p>
              <p class="text-2xl font-bold">{{ summary.status_counts?.paid || 0 }}</p>
            </div>
          </div>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
              <i class="pi pi-clock text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm text-gray-600">Pending</p>
              <p class="text-2xl font-bold">{{ summary.status_counts?.pending || 0 }}</p>
            </div>
          </div>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-3 rounded-full bg-red-100 text-red-600">
              <i class="pi pi-times-circle text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm text-gray-600">Draft</p>
              <p class="text-2xl font-bold">{{ summary.status_counts?.draft || 0 }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-lg shadow mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="form-label">Period</label>
            <input
              v-model="filters.month"
              type="month"
              class="form-input"
              @change="fetchPayrolls"
            />
          </div>
          <div>
            <label class="form-label">Status</label>
            <select v-model="filters.status" class="form-input" @change="fetchPayrolls">
              <option value="">All Status</option>
              <option value="draft">Draft</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="paid">Paid</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
          <div v-if="!isWorker">
            <label class="form-label">Employee</label>
            <select v-model="filters.user_id" class="form-input" @change="fetchPayrolls">
              <option value="">All Employees</option>
              <option v-for="user in users" :key="user.id" :value="user.id">
                {{ user.name }}
              </option>
            </select>
          </div>
          <div class="flex items-end">
            <button @click="resetFilters" class="btn-secondary w-full">
              Reset Filters
            </button>
          </div>
        </div>
      </div>

      <!-- Payroll Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="text-center py-8">
          <i class="pi pi-spinner pi-spin text-2xl text-primary-600"></i>
        </div>
        <div v-else-if="payrolls.length === 0" class="text-center py-8 text-gray-500">
          No payroll records found
        </div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th v-if="!isWorker" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Employee
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Payroll #
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Period
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Basic Salary
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Allowances
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Deductions
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Net Salary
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
              <tr v-for="payroll in payrolls" :key="payroll.id" class="hover:bg-gray-50">
                <td v-if="!isWorker" class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="flex-shrink-0 h-10 w-10">
                      <div class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center">
                        <span class="text-primary-600 font-medium">{{ getUserInitials(payroll.user.name) }}</span>
                      </div>
                    </div>
                    <div class="ml-4">
                      <div class="text-sm font-medium text-gray-900">{{ payroll.user.name }}</div>
                      <div class="text-sm text-gray-500">{{ payroll.user.employee?.employee_number }}</div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-900">
                  {{ payroll.payroll_number }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ payroll.period_formatted }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  Rp {{ formatCurrency(payroll.basic_salary) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  Rp {{ formatCurrency(payroll.allowances) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  Rp {{ formatCurrencyIDR(payroll.total_deductions) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="font-bold text-green-700">
                    Rp {{ formatCurrencyIDR(payroll.net_salary) }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getStatusClass(payroll.status)" class="status-badge">
                    {{ payroll.status_label }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <button
                    @click="viewPayroll(payroll.id)"
                    class="text-primary-600 hover:text-primary-900 mr-3"
                    title="View Details"
                  >
                    <i class="pi pi-eye"></i>
                  </button>
                  <button
                    v-if="canEditPayroll(payroll)"
                    @click="editPayroll(payroll)"
                    class="text-yellow-600 hover:text-yellow-900 mr-3"
                    title="Edit"
                  >
                    <i class="pi pi-pencil"></i>
                  </button>
                  <button
                    v-if="canApprovePayroll(payroll)"
                    @click="approvePayroll(payroll)"
                    class="text-green-600 hover:text-green-900 mr-3"
                    title="Approve"
                  >
                    <i class="pi pi-check"></i>
                  </button>
                  <button
                    v-if="canMarkAsPaid(payroll)"
                    @click="markAsPaid(payroll)"
                    class="text-blue-600 hover:text-blue-900 mr-3"
                    title="Mark as Paid"
                  >
                    <i class="pi pi-money-bill"></i>
                  </button>
                  <button
                    v-if="canDeletePayroll(payroll)"
                    @click="deletePayroll(payroll)"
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

    <!-- Add Payroll Modal -->
    <div v-if="showAddModal" class="modal-overlay" @click.self="closeModal">
      <div class="bg-white rounded-lg w-full max-w-4xl max-h-[90vh] overflow-y-auto">
        <div class="p-6">
          <h3 class="text-lg font-semibold mb-4">
            {{ editingPayroll ? 'Edit Payroll' : 'Create New Payroll' }}
          </h3>

          <form @submit.prevent="savePayroll">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
              <div>
                <label class="form-label">Employee *</label>
                <select
                  v-model="payrollForm.user_id"
                  class="form-input"
                  required
                  :disabled="editingPayroll"
                >
                  <option value="">Select Employee</option>
                  <option v-for="user in users" :key="user.id" :value="user.id">
                    {{ user.name }} ({{ user.email }})
                  </option>
                </select>
              </div>
              <div>
                <label class="form-label">Period Start *</label>
                <input
                  v-model="payrollForm.period_start"
                  type="date"
                  class="form-input"
                  required
                />
              </div>
              <div>
                <label class="form-label">Period End *</label>
                <input
                  v-model="payrollForm.period_end"
                  type="date"
                  class="form-input"
                  required
                  :min="payrollForm.period_start"
                />
              </div>
              <div>
                <label class="form-label">Basic Salary *</label>
                <input
                  v-model.number="payrollForm.basic_salary"
                  type="number"
                  class="form-input"
                  required
                  min="0"
                  step="1000"
                />
              </div>
              <div>
                <label class="form-label">Allowances</label>
                <input
                  v-model.number="payrollForm.allowances"
                  type="number"
                  class="form-input"
                  min="0"
                  step="1000"
                />
              </div>
              <div>
                <label class="form-label">Deductions</label>
                <input
                  v-model.number="payrollForm.deductions"
                  type="number"
                  class="form-input"
                  min="0"
                  step="1000"
                />
              </div>
              <div>
                <label class="form-label">Overtime Pay</label>
                <input
                  v-model.number="payrollForm.overtime_pay"
                  type="number"
                  class="form-input"
                  min="0"
                  step="1000"
                />
              </div>
              <div>
                <label class="form-label">Bonus</label>
                <input
                  v-model.number="payrollForm.bonus"
                  type="number"
                  class="form-input"
                  min="0"
                  step="1000"
                />
              </div>
              <div>
                <label class="form-label">Tax</label>
                <input
                  v-model.number="payrollForm.tax"
                  type="number"
                  class="form-input"
                  min="0"
                  step="1000"
                />
              </div>
              <div>
                <label class="form-label">Insurance</label>
                <input
                  v-model.number="payrollForm.insurance"
                  type="number"
                  class="form-input"
                  min="0"
                  step="1000"
                />
              </div>
              <div class="md:col-span-2">
                <label class="form-label">Notes</label>
                <textarea
                  v-model="payrollForm.notes"
                  class="form-input h-24"
                  placeholder="Additional notes..."
                ></textarea>
              </div>
            </div>

            <!-- Salary Summary -->
            <div class="bg-gray-50 p-4 rounded-lg mb-4">
              <h4 class="font-medium text-gray-700 mb-2">Salary Summary</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <div class="flex justify-between mb-1">
                    <span class="text-gray-600">Total Income:</span>
                    <span class="font-medium">Rp {{ formatCurrency(calculateTotalIncome()) }}</span>
                  </div>
                  <div class="flex justify-between mb-1">
                    <span class="text-gray-600">Total Deductions:</span>
                    <span class="font-medium text-red-600">Rp {{ formatCurrency(calculateTotalDeductions()) }}</span>
                  </div>
                  <div class="flex justify-between pt-2 border-t">
                    <span class="text-gray-800 font-semibold">Net Salary:</span>
                    <span class="text-green-700 font-bold">Rp {{ formatCurrency(calculateNetSalary()) }}</span>
                  </div>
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

    <!-- Generate Payroll Modal -->
    <div v-if="showGenerateModal" class="modal-overlay" @click.self="closeModal">
      <div class="bg-white rounded-lg w-full max-w-md">
        <div class="p-6">
          <h3 class="text-lg font-semibold mb-4">Generate Payroll</h3>

          <form @submit.prevent="generatePayroll">
            <div class="space-y-4">
              <div>
                <label class="form-label">Employee *</label>
                <select
                  v-model="generateForm.user_id"
                  class="form-input"
                  required
                >
                  <option value="">Select Employee</option>
                  <option v-for="user in users" :key="user.id" :value="user.id">
                    {{ user.name }} - {{ formatCurrency(user.salary || 0) }}
                  </option>
                </select>
              </div>
              <div>
                <label class="form-label">Period Start *</label>
                <input
                  v-model="generateForm.period_start"
                  type="date"
                  class="form-input"
                  required
                />
              </div>
              <div>
                <label class="form-label">Period End *</label>
                <input
                  v-model="generateForm.period_end"
                  type="date"
                  class="form-input"
                  required
                  :min="generateForm.period_start"
                />
              </div>
              <div class="text-sm text-gray-600">
                <p>System will automatically calculate:</p>
                <ul class="list-disc pl-5 mt-1">
                  <li>Overtime pay from attendance</li>
                  <li>Allowances based on position</li>
                  <li>Tax calculation</li>
                  <li>Insurance deduction</li>
                </ul>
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
                :disabled="generating"
                class="btn-primary"
              >
                {{ generating ? 'Generating...' : 'Generate Payroll' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Payroll Detail Modal -->
    <div v-if="showDetailModal" class="modal-overlay" @click.self="closeDetailModal">
      <div class="bg-white rounded-lg w-full max-w-4xl max-h-[90vh] overflow-y-auto">
        <div class="p-6">
          <div class="flex justify-between items-start mb-6">
            <div>
              <h3 class="text-lg font-semibold">Payroll Details</h3>
              <p class="text-gray-600">{{ selectedPayroll?.payroll_number }}</p>
            </div>
            <div class="flex space-x-2">
              <button
                @click="downloadSlip(selectedPayroll?.id)"
                class="btn-primary flex items-center mr-2"
              >
                <i class="pi pi-download mr-2"></i>
                Download PDF
              </button>

              <!-- <button
                @click="viewSlip(selectedPayroll?.id)"
                class="btn-secondary flex items-center"
              >
                <i class="pi pi-eye mr-2"></i>
                View PDF
              </button> -->
              <button
                @click="closeDetailModal"
                class="text-gray-500 hover:text-gray-700"
              >
                <i class="pi pi-times text-xl"></i>
              </button>
            </div>
          </div>

          <div v-if="selectedPayroll" class="space-y-6">
            <!-- Employee Info -->
            <div class="bg-gray-50 p-4 rounded-lg">
              <h4 class="font-medium text-gray-700 mb-3">Employee Information</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <p class="text-sm text-gray-600">Name</p>
                  <p class="font-medium">{{ selectedPayroll.user.name }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-600">Employee Number</p>
                  <p class="font-medium">{{ selectedPayroll.user.employee?.employee_number || '-' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-600">Period</p>
                  <p class="font-medium">{{ selectedPayroll.period_formatted }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-600">Status</p>
                  <span :class="getStatusClass(selectedPayroll.status)" class="status-badge">
                    {{ selectedPayroll.status_label }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Salary Breakdown -->
            <div>
              <h4 class="font-medium text-gray-700 mb-3">Salary Breakdown</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Income -->
                <div>
                  <h5 class="font-medium text-green-700 mb-2">Income</h5>
                  <div class="space-y-2">
                    <div class="flex justify-between">
                      <span class="text-gray-600">Basic Salary:</span>
                      <span>Rp {{ formatCurrency(selectedPayroll.basic_salary) }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Allowances:</span>
                      <span>Rp {{ formatCurrency(selectedPayroll.allowances) }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Overtime Pay:</span>
                      <span>Rp {{ formatCurrency(selectedPayroll.overtime_pay) }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Bonus:</span>
                      <span>Rp {{ formatCurrency(selectedPayroll.bonus) }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t">
                      <span class="font-medium">Total Income:</span>
                      <span class="font-bold">Rp {{ formatCurrency(selectedPayroll.total_income) }}</span>
                    </div>
                  </div>
                </div>

                <!-- Deductions -->
                <div>
                  <h5 class="font-medium text-red-700 mb-2">Deductions</h5>
                  <div class="space-y-2">
                    <div class="flex justify-between">
                      <span class="text-gray-600">Deductions:</span>
                      <span class="text-red-600">Rp {{ formatCurrency(selectedPayroll.deductions) }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Tax:</span>
                      <span class="text-red-600">Rp {{ formatCurrency(selectedPayroll.tax) }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-gray-600">Insurance:</span>
                      <span class="text-red-600">Rp {{ formatCurrency(selectedPayroll.insurance) }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t">
                      <span class="font-medium">Total Deductions:</span>
                      <span class="font-bold text-red-600">Rp {{ formatCurrency(selectedPayroll.total_deductions) }}</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Net Salary -->
              <div class="mt-6 bg-green-50 p-4 rounded-lg">
                <div class="flex justify-between items-center">
                  <div>
                    <p class="text-lg font-bold text-green-800">NET SALARY</p>
                    <p class="text-sm text-green-600">After all deductions</p>
                  </div>
                  <div class="text-right">
                    <p class="text-2xl font-bold text-green-800">
                      Rp {{ formatCurrency(selectedPayroll.net_salary) }}
                    </p>
                    <p v-if="selectedPayroll.payment_date" class="text-sm text-gray-600">
                      Paid on: {{ formatDate(selectedPayroll.payment_date) }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Notes -->
            <div v-if="selectedPayroll.notes">
              <h4 class="font-medium text-gray-700 mb-2">Notes</h4>
              <p class="text-gray-600 bg-gray-50 p-3 rounded">{{ selectedPayroll.notes }}</p>
            </div>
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
      :payroll-details="confirmDialog.payrollDetails"
      @confirm="confirmDialog.onConfirm"
      @cancel="confirmDialog.onCancel"
      @close="confirmDialog.visible = false"
    />
  </AppLayout>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth.store'
import CustomConfirm from '@/components/customconfirm/PayrollConfirm.vue'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import AppLayout from '@/components/layout/AppLayout.vue'
import api from '@/services/api'
import dayjs from 'dayjs'
import 'dayjs/locale/id'

dayjs.locale('id')

const authStore = useAuthStore()
const toast = useToast()
const confirm = useConfirm()

// State
const loading = ref(false)
const saving = ref(false)
const generating = ref(false)
const showAddModal = ref(false)
const showGenerateModal = ref(false)
const showDetailModal = ref(false)
const payrolls = ref([])
const users = ref([])
const selectedPayroll = ref(null)
const editingPayroll = ref(null)
const summary = ref({})

// Filters
const filters = reactive({
  month: dayjs().format('YYYY-MM'),
  status: '',
  user_id: ''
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

// Forms
const payrollForm = reactive({
  user_id: '',
  period_start: dayjs().startOf('month').format('YYYY-MM-DD'),
  period_end: dayjs().endOf('month').format('YYYY-MM-DD'),
  basic_salary: 0,
  allowances: 0,
  deductions: 0,
  overtime_pay: 0,
  bonus: 0,
  tax: 0,
  insurance: 0,
  notes: ''
})

const generateForm = reactive({
  user_id: '',
  period_start: dayjs().startOf('month').format('YYYY-MM-DD'),
  period_end: dayjs().endOf('month').format('YYYY-MM-DD')
})

// Computed
const isWorker = computed(() => authStore.isWorker)
const canCreatePayroll = computed(() =>
  authStore.isHR ||
  authStore.isFinance ||
  authStore.isSuperAdmin
)

// Methods
const fetchPayrolls = async () => {
  loading.value = true
  try {
    let url = isWorker.value ? '/payrolls/my-payrolls' : '/payrolls'
    let params = {
      page: pagination.current_page,
      per_page: pagination.per_page,
      ...filters
    }

    const response = await api.get(url, { params })

    if (isWorker.value) {
      payrolls.value = response.data.data || []
    } else {
      payrolls.value = response.data.data || []
      Object.assign(pagination, response.data.meta || {})
    }

    // Fetch summary jika bukan worker
    if (!isWorker.value) {
      await fetchSummary()
    }

  } catch (error) {
    console.error('Error fetching payrolls:', error)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to load payrolls',
      life: 3000
    })
  } finally {
    loading.value = false
  }
}

const fetchSummary = async () => {
  try {
    const response = await api.get('/payrolls/summary', {
      params: { month: filters.month }
    })
    summary.value = response.data.data || {}
  } catch (error) {
    console.error('Error fetching summary:', error)
  }
}

const fetchUsers = async () => {
  try {
    const response = await api.get('/users')
    users.value = response.data.data || []
  } catch (error) {
    console.error('Error fetching users:', error)
  }
}

const savePayroll = async () => {
  saving.value = true
  try {
    const url = editingPayroll.value
      ? `/payrolls/${editingPayroll.value.id}`
      : '/payrolls'

    const method = editingPayroll.value ? 'put' : 'post'

    await api[method](url, payrollForm)

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: `Payroll ${editingPayroll.value ? 'updated' : 'created'} successfully`,
      life: 3000
    })

    closeModal()
    fetchPayrolls()
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Failed to save payroll'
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

const generatePayroll = async () => {
  generating.value = true
  try {
    await api.post(`/payrolls/generate/${generateForm.user_id}`, {
      period_start: generateForm.period_start,
      period_end: generateForm.period_end
    })

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: 'Payroll generated successfully',
      life: 3000
    })

    closeModal()
    fetchPayrolls()
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Failed to generate payroll'
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: errorMessage,
      life: 3000
    })
  } finally {
    generating.value = false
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
  payrollDetails: null,
  onConfirm: () => {},
  onCancel: () => {},
  currentPayrollId: null
})

const approvePayroll = async (payroll) => {
  confirmDialog.title = 'Approve Payroll'
  confirmDialog.message = 'Are you sure you want to approve this payroll?'
  confirmDialog.icon = 'pi pi-check-circle'
  confirmDialog.type = 'success'
  confirmDialog.confirmLabel = 'Approve'
  confirmDialog.cancelLabel = 'Cancel'
  confirmDialog.currentPayrollId = payroll.id

  console.log('Approving payroll ID:', payroll.id)

  confirmDialog.payrollDetails = {
    payroll_number: payroll.payroll_number ?? '-',
    employee_name: payroll.user?.name ?? '-',
    period: payroll.period_formatted ?? '-',
    net_salary: payroll.net_salary ?? 0
  }

  confirmDialog.onConfirm = async () => {
    try {
      await api.put(`/payrolls/${payroll.id}/approve`)
      toast.add({
        severity: 'success',
        summary: 'Approved',
        detail: 'Payroll approved successfully',
        life: 3000
      })
      fetchPayrolls()
    } catch (error) {
      console.error('Error approving payroll:', error)
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to approve payroll',
        life: 3000
      })
    }
  }

  confirmDialog.onCancel = () => {
    console.log('Approval cancelled')
  }

  confirmDialog.visible = true
}

const markAsPaid = async (payroll) => {
  confirmDialog.title = 'Confirm Payment'
  confirmDialog.message = 'Are you sure you want to mark this payroll as paid?'
  confirmDialog.icon = 'pi pi-money-bill'
  confirmDialog.type = 'info'
  confirmDialog.confirmLabel = 'Pay'
  confirmDialog.cancelLabel = 'Cancel'
  confirmDialog.currentPayrollId = payroll.id

  confirmDialog.payrollDetails = {
    payroll_number: payroll.payroll_number ?? '-',
    employee_name: payroll.user?.name ?? '-',
    period: payroll.period_formatted ?? '-',
    net_salary: payroll.net_salary ?? 0
  }

  confirmDialog.onConfirm = async () => {
    try {
      await api.put(`/payrolls/${payroll.id}/mark-paid`)
      toast.add({
        severity: 'success',
        summary: 'Success',
        detail: 'Payroll marked as paid successfully',
        life: 3000
      })
      fetchPayrolls()
    } catch (error) {
      console.error('Error marking as paid:', error)
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to mark as paid',
        life: 3000
      })
    }
  }

  confirmDialog.onCancel = () => {
    console.log('Mark as paid cancelled')
  }

  confirmDialog.visible = true
}

const deletePayroll = async (payroll) => {
  confirmDialog.title = 'Confirm Delete'
  confirmDialog.message = 'Are you sure you want to delete this payroll? This action cannot be undone.'
  confirmDialog.icon = 'pi pi-trash'
  confirmDialog.type = 'danger'
  confirmDialog.confirmLabel = 'Delete'
  confirmDialog.cancelLabel = 'Cancel'
  confirmDialog.currentPayrollId = payroll.id

  confirmDialog.payrollDetails = {
    payroll_number: payroll.payroll_number ?? '-',
    employee_name: payroll.user?.name ?? '-',
    period: payroll.period_formatted ?? '-',
    net_salary: payroll.net_salary ?? 0
  }

  confirmDialog.onConfirm = async () => {
    try {
      await api.delete(`/payrolls/${payroll.id}`)
      toast.add({
        severity: 'success',
        summary: 'Deleted',
        detail: 'Payroll deleted successfully',
        life: 3000
      })
      fetchPayrolls()
    } catch (error) {
      console.error('Error deleting payroll:', error)
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to delete payroll',
        life: 3000
      })
    }
  }

  confirmDialog.onCancel = () => {
    console.log('Delete cancelled')
  }

  confirmDialog.visible = true
}

const viewPayroll = async (id) => {
  try {
    const response = await api.get(`/payrolls/${id}`)
    selectedPayroll.value = response.data.data
    showDetailModal.value = true
  } catch (error) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to load payroll details',
      life: 3000
    })
  }
}

const editPayroll = (payroll) => {
  editingPayroll.value = payroll
  Object.assign(payrollForm, {
    user_id: payroll.user_id,
    period_start: payroll.period_start,
    period_end: payroll.period_end,
    basic_salary: payroll.basic_salary,
    allowances: payroll.allowances,
    deductions: payroll.deductions,
    overtime_pay: payroll.overtime_pay,
    bonus: payroll.bonus,
    tax: payroll.tax,
    insurance: payroll.insurance,
    notes: payroll.notes || ''
  })
  showAddModal.value = true
}

const downloadSlip = async (id) => {
  try {
    // Langsung redirect ke endpoint PDF
    const pdfUrl = `${import.meta.env.VITE_API_URL}/payrolls/${id}/slip-pdf`;

    // Buat anchor element untuk download
    const link = document.createElement('a');
    link.href = pdfUrl;
    link.target = '_blank';

    // Tambahkan token ke header menggunakan fetch
    const token = localStorage.getItem('auth_token');

    fetch(pdfUrl, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/pdf'
      }
    })
    .then(response => {
      if (!response.ok) {
        throw new Error('Failed to download PDF');
      }
      return response.blob();
    })
    .then(blob => {
      // Create blob URL
      const url = window.URL.createObjectURL(blob);

      // Create temporary link
      const a = document.createElement('a');
      a.style.display = 'none';
      a.href = url;
      a.download = `payroll-slip-${id}.pdf`;

      // Append to body, click and remove
      document.body.appendChild(a);
      a.click();
      window.URL.revokeObjectURL(url);
      document.body.removeChild(a);

      toast.add({
        severity: 'success',
        summary: 'Success',
        detail: 'Payroll slip downloaded successfully',
        life: 3000
      });
    })
    .catch(error => {
      console.error('Download error:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to download payroll slip',
        life: 3000
      });

      // Fallback: open in new tab
      window.open(pdfUrl, '_blank');
    });

  } catch (error) {
    console.error('Error downloading slip:', error);
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to download payroll slip',
      life: 3000
    });
  }
};

// Method untuk view PDF di browser
const viewSlip = (id) => {
  const pdfUrl = `${import.meta.env.VITE_API_URL}/payrolls/${id}/slip-view`;
  window.open(pdfUrl, '_blank');
};

const canEditPayroll = (payroll) => {
  if (!canCreatePayroll.value) return false
  return payroll.status === 'draft' || payroll.status === 'pending'
}

const canApprovePayroll = (payroll) => {
  if (!authStore.isHR && !authStore.isSuperAdmin) return false
  return payroll.status === 'pending'
}

const canMarkAsPaid = (payroll) => {
  if (!authStore.isFinance && !authStore.isSuperAdmin) return false
  return payroll.status === 'approved'
}

const canDeletePayroll = (payroll) => {
  if (!canCreatePayroll.value) return false
  return payroll.status === 'draft'
}

const closeModal = () => {
  showAddModal.value = false
  showGenerateModal.value = false
  editingPayroll.value = null
  resetPayrollForm()
  resetGenerateForm()
}

const closeDetailModal = () => {
  showDetailModal.value = false
  selectedPayroll.value = null
}

const resetPayrollForm = () => {
  Object.assign(payrollForm, {
    user_id: '',
    period_start: dayjs().startOf('month').format('YYYY-MM-DD'),
    period_end: dayjs().endOf('month').format('YYYY-MM-DD'),
    basic_salary: 0,
    allowances: 0,
    deductions: 0,
    overtime_pay: 0,
    bonus: 0,
    tax: 0,
    insurance: 0,
    notes: ''
  })
}

const resetGenerateForm = () => {
  Object.assign(generateForm, {
    user_id: '',
    period_start: dayjs().startOf('month').format('YYYY-MM-DD'),
    period_end: dayjs().endOf('month').format('YYYY-MM-DD')
  })
}

const resetFilters = () => {
  Object.assign(filters, {
    month: dayjs().format('YYYY-MM'),
    status: '',
    user_id: ''
  })
  fetchPayrolls()
}

const changePage = (page) => {
  if (page >= 1 && page <= pagination.last_page) {
    pagination.current_page = page
    fetchPayrolls()
  }
}

const exportToExcel = () => {
  toast.add({
    severity: 'info',
    summary: 'Info',
    detail: 'Export to Excel feature would be implemented here',
    life: 3000
  })
}

const calculateTotalIncome = () => {
  return (payrollForm.basic_salary || 0) +
         (payrollForm.allowances || 0) +
         (payrollForm.overtime_pay || 0) +
         (payrollForm.bonus || 0)
}

const calculateTotalDeductions = () => {
  return (payrollForm.deductions || 0) +
         (payrollForm.tax || 0) +
         (payrollForm.insurance || 0)
}

const calculateNetSalary = () => {
  return calculateTotalIncome() - calculateTotalDeductions()
}

const formatCurrency = (amount) => {
  if (!amount && amount !== 0) return '0'
  return new Intl.NumberFormat('id-ID').format(amount)
}

const formatCurrencyIDR = (amount) => {
  if (amount == null) return '0'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0
  }).format(amount)
}

const formatDate = (date) => {
  if (!date) return '-'
  return dayjs(date).format('DD MMM YYYY')
}

const getStatusClass = (status) => {
  const classes = {
    draft: 'bg-gray-100 text-gray-800',
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-blue-100 text-blue-800',
    paid: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-800'
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}

const getUserInitials = (name) => {
  if (!name) return ''
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

// Lifecycle
onMounted(() => {
  fetchPayrolls()
  if (!isWorker.value) {
    fetchUsers()
  }
})
</script>
