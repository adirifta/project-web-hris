<template>
  <AppLayout>
    <div class="p-6">
      <!-- Header -->
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Attendance Report</h1>
        <p class="text-gray-600 mt-2">Monitor attendance for all employees</p>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-lg shadow mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label class="form-label">Date</label>
            <input
              v-model="filters.date"
              type="date"
              class="form-input"
              @change="fetchAttendance"
            />
          </div>
          <div>
            <label class="form-label">Department</label>
            <select v-model="filters.department_id" class="form-input" @change="fetchAttendance">
              <option value="">All Departments</option>
              <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                {{ dept.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="form-label">Status</label>
            <select v-model="filters.status" class="form-input" @change="fetchAttendance">
              <option value="">All Status</option>
              <option value="present">Present</option>
              <option value="late">Late</option>
              <option value="absent">Absent</option>
              <option value="leave">Leave</option>
              <option value="holiday">Holiday</option>
            </select>
          </div>
          <div>
            <label class="form-label">Employee</label>
            <select v-model="filters.user_id" class="form-input" @change="fetchAttendance">
              <option value="">All Employees</option>
              <option v-for="user in users" :key="user.id" :value="user.id">
                {{ user.name }} ({{ user.employee?.employee_number }})
              </option>
            </select>
          </div>
        </div>

        <!-- Additional Filters -->
        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="form-label">Month</label>
            <input
              v-model="filters.month"
              type="month"
              class="form-input"
              @change="fetchAttendance"
            />
          </div>
          <div>
            <label class="form-label">Start Date</label>
            <input
              v-model="filters.start_date"
              type="date"
              class="form-input"
              @change="fetchAttendance"
            />
          </div>
          <div>
            <label class="form-label">End Date</label>
            <input
              v-model="filters.end_date"
              type="date"
              class="form-input"
              @change="fetchAttendance"
            />
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="mt-4 flex justify-between items-center">
          <div class="flex space-x-2">
            <button
              @click="resetFilters"
              class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300"
            >
              Reset Filters
            </button>
            <!-- <button
              @click="exportToExcel"
              :disabled="loading || attendances.length === 0"
              class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 disabled:opacity-50"
            >
              <i class="pi pi-file-excel mr-2"></i>
              Export Excel
            </button>
            <button
              @click="exportToPDF"
              :disabled="loading || attendances.length === 0"
              class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 disabled:opacity-50"
            >
              <i class="pi pi-file-pdf mr-2"></i>
              Export PDF
            </button> -->
          </div>

          <div class="text-sm text-gray-600">
            Showing {{ attendances.length }} records
          </div>
        </div>
      </div>

      <!-- Statistics Cards -->
      <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white p-4 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-2 rounded-full bg-green-100 text-green-600 mr-3">
              <i class="pi pi-check-circle"></i>
            </div>
            <div>
              <p class="text-sm text-gray-600">Present</p>
              <p class="text-xl font-bold">{{ statistics.present || 0 }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white p-4 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-2 rounded-full bg-yellow-100 text-yellow-600 mr-3">
              <i class="pi pi-clock"></i>
            </div>
            <div>
              <p class="text-sm text-gray-600">Late</p>
              <p class="text-xl font-bold">{{ statistics.late || 0 }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white p-4 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-2 rounded-full bg-red-100 text-red-600 mr-3">
              <i class="pi pi-times-circle"></i>
            </div>
            <div>
              <p class="text-sm text-gray-600">Absent</p>
              <p class="text-xl font-bold">{{ statistics.absent || 0 }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white p-4 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-2 rounded-full bg-blue-100 text-blue-600 mr-3">
              <i class="pi pi-calendar-times"></i>
            </div>
            <div>
              <p class="text-sm text-gray-600">Leave</p>
              <p class="text-xl font-bold">{{ statistics.leave || 0 }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white p-4 rounded-lg shadow">
          <div class="flex items-center">
            <div class="p-2 rounded-full bg-purple-100 text-purple-600 mr-3">
              <i class="pi pi-chart-bar"></i>
            </div>
            <div>
              <p class="text-sm text-gray-600">Total</p>
              <p class="text-xl font-bold">{{ statistics.total || 0 }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Attendance Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div v-if="loading" class="text-center py-8">
          <i class="pi pi-spinner pi-spin text-2xl text-primary-600"></i>
          <p class="mt-2 text-gray-600">Loading attendance data...</p>
        </div>

        <div v-else-if="attendances.length === 0" class="text-center py-8 text-gray-500">
          No attendance records found for the selected filters
        </div>

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Employee
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Department
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Date
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Check In
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Check Out
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Status
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Late (min)
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Overtime (min)
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Notes
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="record in attendances" :key="record.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="flex-shrink-0 h-10 w-10">
                      <div class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center">
                        <span class="text-primary-600 font-medium">
                          {{ getUserInitials(record.user?.name) }}
                        </span>
                      </div>
                    </div>
                    <div class="ml-4">
                      <div class="text-sm font-medium text-gray-900">
                        {{ record.user?.name }}
                      </div>
                      <div class="text-sm text-gray-500">
                        {{ record.user?.employee }}
                      </div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">{{ record.user?.department || '-' }}</div>
                  <div class="text-xs text-gray-500">{{ record.user?.position || '-' }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">{{ formatDate(record.date) }}</div>
                  <div class="text-xs text-gray-500">{{ getDayName(record.date) }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">{{ record.check_in || '--:--' }}</div>
                  <div v-if="record.late_minutes > 0" class="text-xs text-red-600">
                    {{ record.late_minutes }}m late
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">{{ record.check_out || '--:--' }}</div>
                  <div v-if="record.overtime_minutes > 0" class="text-xs text-blue-600">
                    {{ record.overtime_minutes }}m OT
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getStatusClass(record.status)" class="px-2 py-1 rounded-full text-xs font-medium">
                    {{ getStatusLabel(record.status) }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center">
                  <span v-if="record.late_minutes > 0" class="text-red-600 font-medium">
                    {{ record.late_minutes }}
                  </span>
                  <span v-else class="text-gray-500">-</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-center">
                  <span v-if="record.overtime_minutes > 0" class="text-blue-600 font-medium">
                    {{ record.overtime_minutes }}
                  </span>
                  <span v-else class="text-gray-500">-</span>
                </td>
                <td class="px-6 py-4">
                  <div class="max-w-xs truncate" :title="record.notes">
                    {{ record.notes || '-' }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <!-- <button
                    @click="editAttendance(record)"
                    class="text-primary-600 hover:text-primary-900 mr-3"
                    title="Edit"
                  >
                    <i class="pi pi-pencil"></i>
                  </button> -->
                  <button
                    @click="viewDetails(record)"
                    class="text-gray-600 hover:text-gray-900"
                    title="View Details"
                  >
                    <i class="pi pi-eye"></i>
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
              Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }} records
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

      <!-- Edit Attendance Modal -->
      <div v-if="showEditModal" class="modal-overlay" @click.self="closeEditModal">
        <div class="bg-white rounded-lg w-full max-w-md">
          <div class="p-6">
            <h3 class="text-lg font-semibold mb-4">Edit Attendance Record</h3>

            <div class="mb-4">
              <p class="text-sm text-gray-600">Employee: {{ editingAttendance.user?.name }}</p>
              <p class="text-sm text-gray-600">Date: {{ formatDate(editingAttendance.date) }}</p>
            </div>

            <form @submit.prevent="updateAttendance">
              <div class="space-y-4">
                <div>
                  <label class="form-label">Check In Time</label>
                  <input
                    v-model="attendanceForm.check_in"
                    type="time"
                    class="form-input"
                  />
                </div>

                <div>
                  <label class="form-label">Check Out Time</label>
                  <input
                    v-model="attendanceForm.check_out"
                    type="time"
                    class="form-input"
                  />
                </div>

                <div>
                  <label class="form-label">Status</label>
                  <select v-model="attendanceForm.status" class="form-input">
                    <option value="present">Present</option>
                    <option value="late">Late</option>
                    <option value="absent">Absent</option>
                    <option value="leave">Leave</option>
                    <option value="holiday">Holiday</option>
                  </select>
                </div>

                <div>
                  <label class="form-label">Late Minutes</label>
                  <input
                    v-model.number="attendanceForm.late_minutes"
                    type="number"
                    class="form-input"
                    min="0"
                  />
                </div>

                <div>
                  <label class="form-label">Overtime Minutes</label>
                  <input
                    v-model.number="attendanceForm.overtime_minutes"
                    type="number"
                    class="form-input"
                    min="0"
                  />
                </div>

                <div>
                  <label class="form-label">Notes</label>
                  <textarea
                    v-model="attendanceForm.notes"
                    class="form-input h-24"
                    placeholder="Add notes..."
                  ></textarea>
                </div>
              </div>

              <div class="flex justify-end space-x-3 pt-6 border-t mt-6">
                <button
                  type="button"
                  @click="closeEditModal"
                  class="btn-secondary"
                >
                  Cancel
                </button>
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
      </div>

      <!-- View Details Modal -->
      <div v-if="showDetailsModal" class="modal-overlay" @click.self="closeDetailsModal">
        <div class="bg-white rounded-lg w-full max-w-lg">
          <div class="p-6">
            <div class="flex justify-between items-center mb-4">
              <h3 class="text-lg font-semibold">Attendance Details</h3>
              <button @click="closeDetailsModal" class="text-gray-400 hover:text-gray-600">
                <i class="pi pi-times text-lg"></i>
              </button>
            </div>

            <div class="space-y-4">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="form-label text-gray-500">Employee</label>
                  <p class="font-medium">{{ selectedAttendance.user?.name }}</p>
                  <p class="text-sm text-gray-600">{{ selectedAttendance.user?.employee?.employee_number }}</p>
                </div>
                <div>
                  <label class="form-label text-gray-500">Department</label>
                  <p class="font-medium">{{ selectedAttendance.user?.department?.name || '-' }}</p>
                  <p class="text-sm text-gray-600">{{ selectedAttendance.user?.position?.name || '-' }}</p>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="form-label text-gray-500">Date</label>
                  <p class="font-medium">{{ formatDate(selectedAttendance.date) }}</p>
                  <p class="text-sm text-gray-600">{{ getDayName(selectedAttendance.date) }}</p>
                </div>
                <div>
                  <label class="form-label text-gray-500">Status</label>
                  <p>
                    <span :class="getStatusClass(selectedAttendance.status)" class="px-2 py-1 rounded-full text-xs font-medium">
                      {{ getStatusLabel(selectedAttendance.status) }}
                    </span>
                  </p>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="form-label text-gray-500">Check In</label>
                  <p class="font-medium">{{ selectedAttendance.check_in || '--:--' }}</p>
                  <p v-if="selectedAttendance.late_minutes > 0" class="text-sm text-red-600">
                    {{ selectedAttendance.late_minutes }} minutes late
                  </p>
                </div>
                <div>
                  <label class="form-label text-gray-500">Check Out</label>
                  <p class="font-medium">{{ selectedAttendance.check_out || '--:--' }}</p>
                  <p v-if="selectedAttendance.overtime_minutes > 0" class="text-sm text-blue-600">
                    {{ selectedAttendance.overtime_minutes }} minutes overtime
                  </p>
                </div>
              </div>

              <div>
                <label class="form-label text-gray-500">Total Working Hours</label>
                <p class="font-medium">{{ calculateWorkingHours(selectedAttendance) }}</p>
              </div>

              <div v-if="selectedAttendance.notes">
                <label class="form-label text-gray-500">Notes</label>
                <p class="bg-gray-50 p-3 rounded">{{ selectedAttendance.notes }}</p>
              </div>

              <div>
                <label class="form-label text-gray-500">Record Created</label>
                <p class="text-sm">{{ formatDateTime(selectedAttendance.created_at) }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import api from '@/services/api'
import AppLayout from '@/components/layout/AppLayout.vue'
import dayjs from 'dayjs'

const toast = useToast()
const confirm = useConfirm()

// State
const loading = ref(false)
const saving = ref(false)
const showEditModal = ref(false)
const showDetailsModal = ref(false)

// Data
const attendances = ref([])
const departments = ref([])
const users = ref([])
const statistics = ref({})

// Filters
const filters = ref({
  date: dayjs().format('YYYY-MM-DD'),
  department_id: '',
  status: '',
  user_id: '',
  month: '',
  start_date: '',
  end_date: '',
  per_page: 20
})

// Pagination
const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 0,
  from: 0,
  to: 0
})

// Forms
const editingAttendance = ref({})
const selectedAttendance = ref({})
const attendanceForm = ref({
  check_in: '',
  check_out: '',
  status: 'present',
  late_minutes: 0,
  overtime_minutes: 0,
  notes: ''
})

// Methods
const fetchAttendance = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.value.current_page,
      ...filters.value
    }

    // Remove empty filters
    Object.keys(params).forEach(key => {
      if (params[key] === '') {
        delete params[key]
      }
    })

    const response = await api.get('/attendance', { params })
    attendances.value = response.data.data
    Object.assign(pagination.value, response.data.meta)

    // Calculate statistics
    calculateStatistics()

  } catch (error) {
    console.error('Error fetching attendance:', error)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to load attendance data',
      life: 3000
    })
  } finally {
    loading.value = false
  }
}

const fetchDepartments = async () => {
  try {
    const response = await api.get('/departments')
    departments.value = response.data.data
  } catch (error) {
    console.error('Error fetching departments:', error)
  }
}

const fetchUsers = async () => {
  try {
    const response = await api.get('/users')
    users.value = response.data.data
  } catch (error) {
    console.error('Error fetching users:', error)
  }
}

const calculateStatistics = () => {
  const stats = {
    present: 0,
    late: 0,
    absent: 0,
    leave: 0,
    total: attendances.value.length
  }

  attendances.value.forEach(record => {
    if (record.status === 'present') stats.present++
    else if (record.status === 'late') stats.late++
    else if (record.status === 'absent') stats.absent++
    else if (record.status === 'leave') stats.leave++
  })

  statistics.value = stats
}

const resetFilters = () => {
  filters.value = {
    date: dayjs().format('YYYY-MM-DD'),
    department_id: '',
    status: '',
    user_id: '',
    month: '',
    start_date: '',
    end_date: '',
    per_page: 20
  }
  fetchAttendance()
}

const exportToExcel = () => {
  toast.add({
    severity: 'info',
    summary: 'Info',
    detail: 'Export to Excel feature coming soon',
    life: 3000
  })
}

const exportToPDF = () => {
  toast.add({
    severity: 'info',
    summary: 'Info',
    detail: 'Export to PDF feature coming soon',
    life: 3000
  })
}

const editAttendance = (record) => {
  editingAttendance.value = { ...record }
  attendanceForm.value = {
    check_in: record.check_in_raw || record.check_in || '',
    check_out: record.check_out_raw || record.check_out || '',
    status: record.status,
    late_minutes: record.late_minutes || 0,
    overtime_minutes: record.overtime_minutes || 0,
    notes: record.notes || ''
  }
  showEditModal.value = true
}

const updateAttendance = async () => {
  saving.value = true
  try {
    const response = await api.put(`/attendance/${editingAttendance.value.id}`, attendanceForm.value)

    toast.add({
      severity: 'success',
      summary: 'Success',
      detail: 'Attendance record updated successfully',
      life: 3000
    })

    closeEditModal()
    fetchAttendance()
  } catch (error) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Failed to update attendance record',
      life: 3000
    })
  } finally {
    saving.value = false
  }
}

const viewDetails = (record) => {
  selectedAttendance.value = { ...record }
  showDetailsModal.value = true
}

const closeEditModal = () => {
  showEditModal.value = false
  editingAttendance.value = {}
  attendanceForm.value = {
    check_in: '',
    check_out: '',
    status: 'present',
    late_minutes: 0,
    overtime_minutes: 0,
    notes: ''
  }
}

const closeDetailsModal = () => {
  showDetailsModal.value = false
  selectedAttendance.value = {}
}

const changePage = (page) => {
  if (page >= 1 && page <= pagination.value.last_page) {
    pagination.value.current_page = page
    fetchAttendance()
  }
}

const formatDate = (date) => {
  if (!date) return '-'
  return dayjs(date).format('DD MMM YYYY')
}

const formatDateTime = (datetime) => {
  if (!datetime) return '-'
  return dayjs(datetime).format('DD MMM YYYY HH:mm')
}

const getDayName = (date) => {
  if (!date) return ''
  return dayjs(date).format('dddd')
}

const getUserInitials = (name) => {
  if (!name) return 'U'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

const getStatusClass = (status) => {
  const classes = {
    present: 'bg-green-100 text-green-800',
    late: 'bg-yellow-100 text-yellow-800',
    absent: 'bg-red-100 text-red-800',
    leave: 'bg-blue-100 text-blue-800',
    holiday: 'bg-purple-100 text-purple-800'
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}

const getStatusLabel = (status) => {
  const labels = {
    present: 'Present',
    late: 'Late',
    absent: 'Absent',
    leave: 'Leave',
    holiday: 'Holiday'
  }
  return labels[status] || status
}

const calculateWorkingHours = (attendance) => {
  if (!attendance.check_in || !attendance.check_out) return '-'

  const checkIn = dayjs(attendance.check_in, 'HH:mm')
  const checkOut = dayjs(attendance.check_out, 'HH:mm')

  const hours = checkOut.diff(checkIn, 'hour')
  const minutes = checkOut.diff(checkIn, 'minute') % 60

  return `${hours}h ${minutes}m`
}

// Lifecycle
onMounted(() => {
  fetchAttendance()
  fetchDepartments()
  fetchUsers()
})
</script>
