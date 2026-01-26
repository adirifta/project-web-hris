<template>
  <AppLayout>
    <div class="p-6">
      <!-- Today's Status -->
      <div class="mb-8">
        <h3 class="text-lg font-semibold mb-4">Kehadiran Hari Ini</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Check In Card -->
          <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm text-gray-600">Check In</p>
                <p class="text-2xl font-bold">{{ todayStatus.check_in_time || '--:--' }}</p>
                <p class="text-xs text-gray-500 mt-1" v-if="currentTime">
                  Waktu sekarang: {{ currentTime }}
                </p>
                <p v-if="todayAttendance?.late_minutes" class="text-xs mt-1">
                  <span :class="todayAttendance.late_minutes > 0 ? 'text-red-600' : 'text-green-600'">
                    {{ getLateStatusText(todayAttendance.late_minutes) }}
                  </span>
                </p>
              </div>
              <div>
                <button
                  v-if="!todayStatus.has_checked_in"
                  @click="checkIn"
                  :disabled="loading"
                  class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 disabled:opacity-50 flex items-center"
                >
                  <i class="pi pi-sign-in mr-2"></i>
                  Check In
                </button>
                <span v-else class="text-green-600 font-medium flex items-center">
                  <i class="pi pi-check-circle mr-2"></i> Sudah Check In
                </span>
              </div>
            </div>
          </div>

          <!-- Check Out Card -->
          <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm text-gray-600">Check Out</p>
                <p class="text-2xl font-bold">{{ todayStatus.check_out_time || '--:--' }}</p>
                <p v-if="todayAttendance?.overtime_minutes" class="text-xs text-blue-600 mt-1">
                  Lembur: {{ todayAttendance.overtime_minutes }} menit
                </p>
              </div>
              <div>
                <button
                  v-if="todayStatus.has_checked_in && !todayStatus.has_checked_out"
                  @click="checkOut"
                  :disabled="loading"
                  class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 disabled:opacity-50 flex items-center"
                >
                  <i class="pi pi-sign-out mr-2"></i>
                  Check Out
                </button>
                <span v-else-if="todayStatus.has_checked_out" class="text-green-600 font-medium flex items-center">
                  <i class="pi pi-check-circle mr-2"></i> Sudah Check Out
                </span>
                <span v-else class="text-gray-500 text-sm">
                  Check in terlebih dahulu
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Status Hari Ini -->
        <div class="mt-4 flex items-center justify-between">
          <div>
            <span :class="getStatusClass(todayStatus.status)" class="px-3 py-2 rounded-lg text-sm font-medium">
              Status Hari Ini: {{ getStatusText(todayStatus.status) }}
            </span>
            <span v-if="todayAttendance?.late_minutes"
                  :class="getLateMinutesClass(todayAttendance.late_minutes)"
                  class="ml-3 px-3 py-2 rounded-lg text-sm font-medium">
              {{ getLateMinutesText(todayAttendance.late_minutes) }}
            </span>
          </div>
          <div class="text-sm text-gray-600">
            <i class="pi pi-clock mr-1"></i> Waktu Indonesia Barat (WIB)
          </div>
        </div>
      </div>

      <!-- Riwayat Kehadiran -->
      <div>
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-semibold">Riwayat Kehadiran</h3>
          <div class="flex space-x-2">
            <input
              v-model="filters.month"
              type="month"
              class="px-3 py-2 border rounded-lg"
              @change="fetchAttendance"
              :max="maxMonth"
            />
          </div>
        </div>

        <div v-if="loadingHistory" class="text-center py-8">
          <i class="pi pi-spinner pi-spin text-2xl text-primary-600"></i>
          <p class="mt-2 text-gray-600">Memuat riwayat kehadiran...</p>
        </div>

        <div v-else>
          <div v-if="attendanceHistory.length === 0" class="text-center py-8 text-gray-500">
            Tidak ada data kehadiran untuk bulan ini
          </div>

          <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
              <thead class="bg-gray-50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Tanggal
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
                    Terlambat
                  </th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Lembur
                  </th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="record in attendanceHistory" :key="record.id" class="hover:bg-gray-50">
                  <td class="px-6 py-4 whitespace-nowrap">
                    {{ formatDate(record.date) }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    {{ record.check_in || '--:--' }}
                    <span v-if="record.notes" class="block text-xs text-gray-500 mt-1">
                      {{ record.notes }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    {{ record.check_out || '--:--' }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span :class="getStatusClass(record.status)" class="px-3 py-1 rounded-full text-xs font-medium">
                      {{ getStatusText(record.status) }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-center">
                    <span v-if="record.late_minutes !== null && record.late_minutes !== undefined"
                          :class="getLateMinutesCellClass(record.late_minutes)"
                          class="px-2 py-1 rounded text-xs font-medium">
                      {{ getLateMinutesDisplay(record.late_minutes) }}
                    </span>
                    <span v-else class="text-gray-500">-</span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-center">
                    <span v-if="record.overtime_minutes !== null && record.overtime_minutes !== undefined && record.overtime_minutes > 0"
                          class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-medium">
                      {{ record.overtime_minutes }} menit
                    </span>
                    <span v-else class="text-gray-500">-</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Ringkasan -->
          <div class="mt-8 grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-green-50 p-4 rounded-lg">
              <p class="text-sm text-green-600">Hadir</p>
              <p class="text-2xl font-bold text-green-700">{{ summary.total_present || 0 }}</p>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg">
              <p class="text-sm text-yellow-600">Terlambat</p>
              <p class="text-2xl font-bold text-yellow-700">{{ summary.total_late || 0 }}</p>
            </div>
            <div class="bg-red-50 p-4 rounded-lg">
              <p class="text-sm text-red-600">Absen</p>
              <p class="text-2xl font-bold text-red-700">{{ summary.total_absent || 0 }}</p>
            </div>
            <div class="bg-blue-50 p-4 rounded-lg">
              <p class="text-sm text-blue-600">Cuti/Izin</p>
              <p class="text-2xl font-bold text-blue-700">{{ summary.total_leave || 0 }}</p>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg">
              <p class="text-sm text-purple-600">Total Lembur</p>
              <p class="text-2xl font-bold text-purple-700">{{ formatMinutes(summary.total_overtime_minutes) || 0 }}</p>
            </div>
          </div>

          <!-- Detail Ringkasan -->
          <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-4 rounded-lg shadow">
              <h4 class="font-medium text-gray-700 mb-3">Rincian Kehadiran</h4>
              <div class="space-y-2">
                <div class="flex justify-between">
                  <span class="text-gray-600">Total Hari Hadir:</span>
                  <span class="font-medium">{{ summary.total_present || 0 }} hari</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">Total Hari Terlambat:</span>
                  <span class="font-medium">{{ summary.total_late || 0 }} hari</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">Total Menit Terlambat:</span>
                  <span class="font-medium">{{ formatMinutes(summary.total_late_minutes) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">Total Menit Lembur:</span>
                  <span class="font-medium text-blue-600">{{ formatMinutes(summary.total_overtime_minutes) }}</span>
                </div>
              </div>
            </div>

            <div class="bg-white p-4 rounded-lg shadow">
              <h4 class="font-medium text-gray-700 mb-3">Statistik Bulan Ini</h4>
              <div class="space-y-2">
                <div class="flex justify-between">
                  <span class="text-gray-600">Persentase Hadir:</span>
                  <span class="font-medium">{{ calculateAttendancePercentage() }}%</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">Rata-rata Lembur/Hari:</span>
                  <span class="font-medium">
                    {{ calculateAverageOvertime() }}
                  </span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">Total Hari Kerja:</span>
                  <span class="font-medium">
                    {{ (summary.total_present || 0) + (summary.total_late || 0) + (summary.total_absent || 0) }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted, computed, onUnmounted } from 'vue'
import { useToast } from 'primevue/usetoast'
import api from '@/services/api'
import AppLayout from '@/components/layout/AppLayout.vue'
import dayjs from 'dayjs'
import 'dayjs/locale/id'
import utc from 'dayjs/plugin/utc'
import timezone from 'dayjs/plugin/timezone'

// Setup dayjs dengan plugin timezone dan locale Indonesia
dayjs.extend(utc)
dayjs.extend(timezone)
dayjs.locale('id')

const toast = useToast()
const loading = ref(false)
const loadingHistory = ref(false)
const currentTime = ref('')
const timeInterval = ref(null)
const todayStatus = ref({
  has_checked_in: false,
  has_checked_out: false,
  check_in_time: null,
  check_out_time: null,
  status: null
})
const todayAttendance = ref(null)
const attendanceHistory = ref([])
const summary = ref({})
const filters = ref({
  month: dayjs().tz('Asia/Jakarta').format('YYYY-MM')
})

// Computed untuk max month (bulan sekarang)
const maxMonth = computed(() => {
  return dayjs().tz('Asia/Jakarta').format('YYYY-MM')
})

// Update waktu realtime
const updateCurrentTime = () => {
  currentTime.value = dayjs().tz('Asia/Jakarta').format('HH:mm:ss')
}

const fetchTodayStatus = async () => {
  try {
    const response = await api.get('/attendance/today-status')
    todayStatus.value = response.data.data
    todayAttendance.value = response.data.data.attendance || null

    console.log('Status Hari Ini:', response.data.data)
    console.log('Today Attendance:', todayAttendance.value)
  } catch (error) {
    console.error('Error fetching today status:', error)
  }
}

const fetchAttendance = async () => {
  loadingHistory.value = true
  try {
    const response = await api.get('/attendance/my-attendance', {
      params: filters.value
    })

    attendanceHistory.value = response.data.data.attendances || []
    summary.value = response.data.data.summary || {}

    console.log('Attendance History:', attendanceHistory.value)
    console.log('Summary:', summary.value)

  } catch (error) {
    console.error('Error fetching attendance:', error)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'Gagal memuat riwayat kehadiran',
      life: 3000
    })
  } finally {
    loadingHistory.value = false
  }
}

const checkIn = async () => {
  loading.value = true
  try {
    const response = await api.post('/attendance/check-in', {
      notes: `Check in pada ${dayjs().tz('Asia/Jakarta').format('HH:mm:ss')}`
    })

    toast.add({
      severity: 'success',
      summary: 'Berhasil',
      detail: 'Berhasil check in',
      life: 3000
    })

    // Update status segera
    await fetchTodayStatus()
    await fetchAttendance()
  } catch (error) {
    const errorMsg = error.response?.data?.message ||
                    error.response?.data?.errors?.attendance?.[0] ||
                    'Gagal check in'
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: errorMsg,
      life: 3000
    })
  } finally {
    loading.value = false
  }
}

const checkOut = async () => {
  loading.value = true
  try {
    const response = await api.post('/attendance/check-out')

    toast.add({
      severity: 'success',
      summary: 'Berhasil',
      detail: 'Berhasil check out',
      life: 3000
    })

    // Update status segera
    await fetchTodayStatus()
    await fetchAttendance()
  } catch (error) {
    const errorMsg = error.response?.data?.message ||
                    error.response?.data?.errors?.attendance?.[0] ||
                    'Gagal check out'
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: errorMsg,
      life: 3000
    })
  } finally {
    loading.value = false
  }
}

const formatDate = (date) => {
  if (!date) return '-'
  return dayjs(date).tz('Asia/Jakarta').format('DD MMM YYYY')
}

const formatMinutes = (minutes) => {
  if (!minutes && minutes !== 0) return '0 menit'
  if (minutes < 0) {
    return `${Math.abs(minutes)} menit terlambat`
  }
  return `${minutes} menit`
}

const getStatusClass = (status) => {
  const classes = {
    present: 'bg-green-100 text-green-800 border border-green-200',
    late: 'bg-yellow-100 text-yellow-800 border border-yellow-200',
    absent: 'bg-red-100 text-red-800 border border-red-200',
    leave: 'bg-blue-100 text-blue-800 border border-blue-200',
    holiday: 'bg-purple-100 text-purple-800 border border-purple-200'
  }
  return classes[status] || 'bg-gray-100 text-gray-800 border border-gray-200'
}

const getStatusText = (status) => {
  const texts = {
    present: 'Hadir',
    late: 'Terlambat',
    absent: 'Absen',
    leave: 'Cuti/Izin',
    holiday: 'Libur'
  }
  return texts[status] || status || 'Belum ada status'
}

const getLateStatusText = (lateMinutes) => {
  if (lateMinutes === null || lateMinutes === undefined) return ''
  if (lateMinutes > 0) {
    return `Terlambat ${lateMinutes} menit`
  } else if (lateMinutes < 0) {
    return `Terlambat ${Math.abs(lateMinutes)} menit`
  } else {
    return 'Tepat waktu'
  }
}

const getLateMinutesText = (lateMinutes) => {
  if (lateMinutes === null || lateMinutes === undefined) return ''
  if (lateMinutes > 0) {
    return `Terlambat ${lateMinutes} menit`
  } else if (lateMinutes < 0) {
    return `Terlambat ${Math.abs(lateMinutes)} menit`
  } else {
    return 'Tepat waktu'
  }
}

const getLateMinutesClass = (lateMinutes) => {
  if (lateMinutes === null || lateMinutes === undefined) return ''
  if (lateMinutes > 0) {
    return 'bg-red-100 text-red-800 border border-red-200'
  } else if (lateMinutes < 0) {
    return 'bg-green-100 text-green-800 border border-green-200'
  } else {
    return 'bg-gray-100 text-gray-800 border border-gray-200'
  }
}

const getLateMinutesCellClass = (lateMinutes) => {
  if (lateMinutes === null || lateMinutes === undefined) return ''
  if (lateMinutes > 0) {
    return 'bg-red-50 text-red-700'
  } else if (lateMinutes < 0) {
    return 'bg-green-50 text-green-700'
  } else {
    return 'bg-gray-50 text-gray-700'
  }
}

const getLateMinutesDisplay = (lateMinutes) => {
  if (lateMinutes === null || lateMinutes === undefined) return '-'
  if (lateMinutes > 0) {
    return `${lateMinutes} menit`
  } else if (lateMinutes < 0) {
    return `${Math.abs(lateMinutes)} menit terlambat`
  } else {
    return 'Tepat waktu'
  }
}

const calculateAttendancePercentage = () => {
  const present = summary.total_present || 0
  const late = summary.total_late || 0
  const total = present + late + (summary.total_absent || 0)

  if (total === 0) return 0
  return Math.round(((present + late) / total) * 100)
}

const calculateAverageOvertime = () => {
  const overtime = summary.total_overtime_minutes || 0
  const workingDays = (summary.total_present || 0) + (summary.total_late || 0)

  if (workingDays === 0) return '0 menit/hari'

  const average = Math.round(overtime / workingDays)
  return `${average} menit/hari`
}

// Lifecycle
onMounted(() => {
  // Setup interval untuk update waktu
  updateCurrentTime()
  timeInterval.value = setInterval(updateCurrentTime, 1000)

  // Fetch data
  fetchTodayStatus()
  fetchAttendance()
})

onUnmounted(() => {
  // Clear interval saat component unmount
  if (timeInterval.value) {
    clearInterval(timeInterval.value)
  }
})
</script>
