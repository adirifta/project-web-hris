<template>
  <div v-if="visible" class="fixed inset-0 z-[9999] overflow-y-auto">
    <!-- Overlay -->
    <div
      class="fixed inset-0 bg-black bg-opacity-50 transition-opacity"
      @click="onCancel"
    ></div>

    <!-- Dialog Container -->
    <div class="flex min-h-full items-center justify-center p-4">
      <!-- Dialog -->
      <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-white">
          <div class="flex items-center">
            <i :class="icon" class="text-xl mr-3" :style="{ color: iconColor }"></i>
            <h3 class="text-lg font-semibold text-gray-900">
              {{ title }}
            </h3>
          </div>
        </div>

        <!-- Message -->
        <div class="px-6 py-5">
          <div class="flex items-start">
            <div class="ml-3">
              <p class="text-gray-700 text-sm leading-relaxed">
                {{ message }}
              </p>

              <!-- Leave Request Details (jika ada) -->
              <div v-if="leaveDetails" class="mt-4 p-3 bg-gray-50 rounded-lg">
                <div class="space-y-2">
                  <!-- Employee Info -->
                  <div class="flex justify-between items-center">
                    <span class="text-sm font-medium text-gray-700">Employee:</span>
                    <span class="text-sm text-gray-900">{{ leaveDetails.employee }}</span>
                  </div>

                  <!-- Leave Type -->
                  <div class="flex justify-between items-center">
                    <span class="text-sm font-medium text-gray-700">Leave Type:</span>
                    <span class="text-sm text-gray-900">{{ leaveDetails.type }}</span>
                  </div>

                  <!-- Duration -->
                  <div class="flex justify-between items-center">
                    <span class="text-sm font-medium text-gray-700">Duration:</span>
                    <span :class="statusClasses" class="px-2 py-1 rounded-full text-xs font-medium">
                      {{ leaveDetails.days }} day(s)
                    </span>
                  </div>

                  <!-- Dates -->
                  <div class="flex justify-between items-center">
                    <span class="text-sm font-medium text-gray-700">Dates:</span>
                    <span class="text-sm text-gray-900">{{ leaveDetails.dates }}</span>
                  </div>

                  <!-- Reason -->
                  <div class="mt-2 pt-2 border-t border-gray-200">
                    <span class="text-sm font-medium text-gray-700 block mb-1">Reason:</span>
                    <p class="text-sm text-gray-600 bg-white p-2 rounded border border-gray-200">
                      {{ leaveDetails.reason }}
                    </p>
                  </div>
                </div>
              </div>

              <!-- Fallback jika tidak ada details -->
              <div v-else class="mt-4 p-3 bg-yellow-50 rounded-lg">
                <p class="text-sm text-yellow-700">
                  <i class="pi pi-info-circle mr-1"></i>
                  No leave details available
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end space-x-3">
          <button
            v-if="showCancel"
            @click="onCancel"
            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2 transition-colors"
          >
            {{ cancelLabel }}
          </button>
          <button
            @click="onConfirm"
            :class="confirmButtonClasses"
            class="px-4 py-2 text-sm font-medium rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors"
          >
            {{ confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  visible: Boolean,
  title: String,
  message: String,
  icon: {
    type: String,
    default: 'pi pi-exclamation-triangle'
  },
  type: {
    type: String,
    default: 'warning' // warning, danger, success, info
  },
  confirmLabel: {
    type: String,
    default: 'Confirm'
  },
  cancelLabel: {
    type: String,
    default: 'Cancel'
  },
  showCancel: {
    type: Boolean,
    default: true
  },
  leaveDetails: {
    type: Object,
    default: null
  }
})

const emit = defineEmits(['confirm', 'cancel', 'close'])

const iconColor = computed(() => {
  const colors = {
    warning: '#f59e0b',
    danger: '#ef4444',
    success: '#10b981',
    info: '#3b82f6'
  }
  return colors[props.type] || colors.warning
})

const confirmButtonClasses = computed(() => {
  const base = 'text-white focus:ring-offset-2'
  const colors = {
    warning: 'bg-yellow-600 hover:bg-yellow-700 focus:ring-yellow-500',
    danger: 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
    success: 'bg-green-600 hover:bg-green-700 focus:ring-green-500',
    info: 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-500'
  }
  return `${base} ${colors[props.type] || colors.warning}`
})

const statusClasses = computed(() => {
  const classes = {
    warning: 'bg-yellow-100 text-yellow-800',
    danger: 'bg-red-100 text-red-800',
    success: 'bg-green-100 text-green-800',
    info: 'bg-blue-100 text-blue-800'
  }
  return classes[props.type] || classes.warning
})

const onConfirm = () => {
  emit('confirm')
  emit('close')
}

const onCancel = () => {
  emit('cancel')
  emit('close')
}
</script>
