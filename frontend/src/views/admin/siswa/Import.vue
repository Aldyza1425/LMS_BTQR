<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/api'
import { useToast } from '@/composables/useToast'

const router = useRouter()
const { success, error: showError } = useToast()

// Steps Guide Collapsible
const showGuide = ref(true)

// File Upload State
const isDragging = ref(false)
const selectedFile = ref<File | null>(null)
const isParsing = ref(false)

// Parsed Preview State
const previewData = ref<any[]>([])
const totalRows = ref(0)
const validCount = ref(0)
const invalidCount = ref(0)
const hasParsed = ref(false)

// Filter & Submit State
const filterType = ref<'all' | 'valid' | 'invalid'>('all')
const isImporting = ref(false)

// Handle File Selection
const handleFileChange = (e: Event) => {
  const target = e.target as HTMLInputElement
  const file = target.files?.[0]
  if (file) {
    selectedFile.value = file
    parsePreview()
  }
}

const handleDrop = (e: DragEvent) => {
  isDragging.value = false
  const file = e.dataTransfer?.files?.[0]
  if (file) {
    if (file.name.endsWith('.csv') || file.name.endsWith('.xls') || file.name.endsWith('.xlsx') || file.type.includes('excel') || file.type.includes('spreadsheet') || file.type.includes('csv') || file.type.includes('text')) {
      selectedFile.value = file
      parsePreview()
    } else {
      showError('Format file tidak didukung. Harap unggah file berkestensi .csv atau .xls')
    }
  }
}

// Download Template
const isDownloadingTemplate = ref(false)
const downloadTemplate = async () => {
  isDownloadingTemplate.value = true
  try {
    const response = await api.get('/admin/siswa/import-template', { responseType: 'blob' })
    const url = URL.createObjectURL(new Blob([response.data], { type: 'text/csv' }))
    const a = document.createElement('a')
    a.href = url
    a.download = 'Template_Import_Siswa_BTQR.csv'
    a.click()
    URL.revokeObjectURL(url)
    success('Template CSV berhasil diunduh!')
  } catch (e) {
    showError('Gagal mengunduh template CSV.')
  } finally {
    isDownloadingTemplate.value = false
  }
}

// Parse Preview
const parsePreview = async () => {
  if (!selectedFile.value) return
  isParsing.value = true
  hasParsed.value = false

  const formData = new FormData()
  formData.append('file', selectedFile.value)

  try {
    const res = await api.post('/admin/siswa/import-preview', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })

    if (res.data.success) {
      previewData.value = res.data.rows
      totalRows.value = res.data.total_rows
      validCount.value = res.data.valid_count
      invalidCount.value = res.data.invalid_count
      hasParsed.value = true
      success(`File berhasil dibaca! ${validCount.value} data valid ditemukan.`)
    }
  } catch (err: any) {
    showError(err.response?.data?.message || 'Gagal membaca isi file CSV.')
    previewData.value = []
    hasParsed.value = false
  } finally {
    isParsing.value = false
  }
}

// Filtered Preview Data
const filteredData = computed(() => {
  if (filterType.value === 'valid') return previewData.value.filter(r => r.is_valid)
  if (filterType.value === 'invalid') return previewData.value.filter(r => !r.is_valid)
  return previewData.value
})

// Process Bulk Import
const processImport = async () => {
  const validRows = previewData.value.filter(r => r.is_valid)
  if (validRows.length === 0) {
    showError('Tidak ada data valid yang siap di-import.')
    return
  }

  isImporting.value = true
  try {
    const payload = {
      students: validRows.map(r => ({
        name: r.name,
        email: r.email,
        phone: r.phone,
        domisili: r.domisili,
        password: r.password
      }))
    }

    const res = await api.post('/admin/siswa/import-process', payload)
    if (res.data.success) {
      success(res.data.message)
      setTimeout(() => {
        router.push({ name: 'admin.siswa' })
      }, 1500)
    }
  } catch (err: any) {
    showError(err.response?.data?.message || 'Gagal melakukan impor data siswa.')
  } finally {
    isImporting.value = false
  }
}

const resetFile = () => {
  selectedFile.value = null
  previewData.value = []
  hasParsed.value = false
}

const copyText = (text: string, label: string) => {
  navigator.clipboard.writeText(text)
  success(`Berhasil menyalin "${label}" ke clipboard!`)
}
</script>

<template>
  <div class="space-y-8 max-w-6xl mx-auto pb-12 animate-in fade-in slide-in-from-bottom-4 duration-700">

    <!-- Header Navigation -->
    <div>
      <div class="flex items-center gap-2 text-sm text-gray-500 mb-1">
        <button @click="router.push({ name: 'admin.siswa' })" class="hover:text-[#006D3E] font-medium flex items-center gap-1 cursor-pointer">
          <span class="material-symbols-outlined text-base">arrow_back</span>
          Manajemen Siswa
        </button>
        <span>/</span>
        <span class="font-bold text-gray-800">Bulk Import</span>
      </div>
      <h2 class="text-3xl font-headline font-extrabold text-gray-900 tracking-tight">Bulk Import Data Siswa</h2>
      <p class="text-gray-500 font-medium mt-0.5">Impor akun siswa secara sekaligus dari Google Form atau file CSV.</p>
    </div>

    <!-- Section 1: Guide / Accordion -->
    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-xl space-y-6">
      <div class="flex items-center justify-between cursor-pointer" @click="showGuide = !showGuide">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#006D3E] flex items-center justify-center border border-[#006D3E]/20">
            <span class="material-symbols-outlined">integration_instructions</span>
          </div>
          <div>
            <h3 class="font-extrabold text-base tracking-wide text-gray-900">Panduan & Template Google Form</h3>
            <p class="text-xs text-gray-500">Klik tombol "Salin" pada tiap pertanyaan untuk langsung dipaste ke Google Form Anda.</p>
          </div>
        </div>
        <span class="material-symbols-outlined text-gray-400 transition-transform duration-300" :class="showGuide ? 'rotate-180' : ''">expand_more</span>
      </div>

      <!-- Collapsible Body -->
      <div v-if="showGuide" class="pt-4 border-t border-gray-100 space-y-6">
        <!-- 3 Step Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="bg-emerald-50/50 border border-emerald-100 p-4 rounded-xl space-y-2">
            <div class="flex items-center gap-2">
              <div class="w-7 h-7 rounded-lg bg-[#006D3E] text-white font-black text-xs flex items-center justify-center shadow-sm">1</div>
              <h4 class="font-bold text-sm text-gray-900">Buat Pertanyaan Form</h4>
            </div>
            <p class="text-xs text-gray-600 leading-relaxed">
              Salin judul pertanyaan dari tabel di bawah ini lalu tempel ke Google Form Anda.
            </p>
          </div>

          <div class="bg-emerald-50/50 border border-emerald-100 p-4 rounded-xl space-y-2">
            <div class="flex items-center gap-2">
              <div class="w-7 h-7 rounded-lg bg-[#006D3E] text-white font-black text-xs flex items-center justify-center shadow-sm">2</div>
              <h4 class="font-bold text-sm text-gray-900">Download File CSV</h4>
            </div>
            <p class="text-xs text-gray-600 leading-relaxed">
              Buka tab Respon &gt; Lihat di Sheets &gt; Klik <b class="text-gray-900">File &gt; Download &gt; Comma-separated values (.csv)</b>.
            </p>
          </div>

          <div class="bg-emerald-50/50 border border-emerald-100 p-4 rounded-xl space-y-2">
            <div class="flex items-center gap-2">
              <div class="w-7 h-7 rounded-lg bg-[#006D3E] text-white font-black text-xs flex items-center justify-center shadow-sm">3</div>
              <h4 class="font-bold text-sm text-gray-900">Upload & Impor</h4>
            </div>
            <p class="text-xs text-gray-600 leading-relaxed">
              Tarik file CSV ke kotak pengunggah di bawah. Sistem akan memvalidasi data secara otomatis.
            </p>
          </div>
        </div>

        <!-- Copyable Questions Section -->
        <div class="bg-white rounded-xl p-5 text-gray-900 space-y-4 shadow-lg">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div>
              <h4 class="font-black text-sm text-gray-900 flex items-center gap-2">
                <span class="material-symbols-outlined text-[#006D3E] text-base">content_copy</span>
                Daftar Pertanyaan Siap Salin (Copy to Clipboard)
              </h4>
              <p class="text-xs text-gray-500">Klik tombol "Salin" untuk menyalin judul ke Google Form Anda, atau unduh langsung file CSV template.</p>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto">
              <button
                @click="downloadTemplate"
                :disabled="isDownloadingTemplate"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-50 text-[#006D3E] border border-[#006D3E]/30 hover:bg-emerald-100 rounded-lg text-xs font-bold transition-all cursor-pointer disabled:opacity-50 shadow-sm"
              >
                <span v-if="isDownloadingTemplate" class="animate-spin h-3.5 w-3.5 border-2 border-[#006D3E] border-t-transparent rounded-full"></span>
                <span v-else class="material-symbols-outlined text-sm">download</span>
                Unduh File CSV
              </button>

              <a
                href="https://forms.google.com/create"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 rounded-lg text-xs font-bold transition-all cursor-pointer"
              >
                <span class="material-symbols-outlined text-sm">open_in_new</span> Buka Google Form
              </a>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

            <!-- Item 1: Nama Lengkap -->
            <div class="border border-gray-200 rounded-lg p-3 flex items-center justify-between bg-gray-50/50 hover:bg-emerald-50/30 transition-colors">
              <div>
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-gray-900">Nama Lengkap</span>
                  <span class="px-2 py-0.5 bg-red-100 text-red-700 font-black text-[9px] uppercase rounded">Wajib</span>
                </div>
                <p class="text-[11px] text-gray-500 mt-0.5">Tipe: Jawaban Singkat (Short Answer)</p>
              </div>
              <button
                @click="copyText('Nama Lengkap', 'Nama Lengkap')"
                class="px-3 py-1.5 bg-[#006D3E] hover:bg-[#005530] text-white rounded-md text-xs font-bold transition-all flex items-center gap-1 cursor-pointer active:scale-95 shadow-sm"
              >
                <span class="material-symbols-outlined text-sm">content_copy</span> Salin
              </button>
            </div>

            <!-- Item 2: Email -->
            <div class="border border-emerald-200 rounded-lg p-3 flex items-center justify-between bg-emerald-50/40 hover:bg-emerald-50/70 transition-colors">
              <div>
                <div class="flex items-center gap-2">
                  <span class="text-xs font-black text-[#006D3E]">Email</span>
                  <span class="px-2 py-0.5 bg-[#006D3E] text-white font-black text-[9px] uppercase rounded">Otomatis @btqr.com</span>
                </div>
                <p class="text-[11px] text-gray-500 mt-0.5">Contoh: faqihsofyan0@gmail.com (Otomatis jadi <b>faqihsofyan0@btqr.com</b>)</p>
              </div>
              <button
                @click="copyText('Email', 'Email')"
                class="px-3 py-1.5 bg-[#006D3E] hover:bg-[#005530] text-white rounded-md text-xs font-bold transition-all flex items-center gap-1 cursor-pointer active:scale-95 shadow-sm"
              >
                <span class="material-symbols-outlined text-sm">content_copy</span> Salin
              </button>
            </div>

            <!-- Item 3: No Telepon -->
            <div class="border border-gray-200 rounded-lg p-3 flex items-center justify-between bg-gray-50/50 hover:bg-emerald-50/30 transition-colors">
              <div>
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-gray-900">No Telepon</span>
                  <span class="px-2 py-0.5 bg-gray-200 text-gray-700 font-black text-[9px] uppercase rounded">Opsional</span>
                </div>
                <p class="text-[11px] text-gray-500 mt-0.5">Tipe: Jawaban Singkat (No. WhatsApp)</p>
              </div>
              <button
                @click="copyText('No Telepon', 'No Telepon')"
                class="px-3 py-1.5 bg-[#006D3E] hover:bg-[#005530] text-white rounded-md text-xs font-bold transition-all flex items-center gap-1 cursor-pointer active:scale-95 shadow-sm"
              >
                <span class="material-symbols-outlined text-sm">content_copy</span> Salin
              </button>
            </div>

            <!-- Item 4: Domisili -->
            <div class="border border-gray-200 rounded-lg p-3 flex items-center justify-between bg-gray-50/50 hover:bg-emerald-50/30 transition-colors">
              <div>
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-gray-900">Domisili</span>
                  <span class="px-2 py-0.5 bg-gray-200 text-gray-700 font-black text-[9px] uppercase rounded">Opsional</span>
                </div>
                <p class="text-[11px] text-gray-500 mt-0.5">Tipe: Jawaban Singkat (Kota / Kabupaten)</p>
              </div>
              <button
                @click="copyText('Domisili', 'Domisili')"
                class="px-3 py-1.5 bg-[#006D3E] hover:bg-[#005530] text-white rounded-md text-xs font-bold transition-all flex items-center gap-1 cursor-pointer active:scale-95 shadow-sm"
              >
                <span class="material-symbols-outlined text-sm">content_copy</span> Salin
              </button>
            </div>

            <!-- Item 5: Password Initial -->
            <div class="border border-gray-200 rounded-lg p-3 flex items-center justify-between bg-gray-50/50 hover:bg-emerald-50/30 transition-colors">
              <div>
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-gray-900">Password Initial</span>
                  <span class="px-2 py-0.5 bg-gray-200 text-gray-700 font-black text-[9px] uppercase rounded">Opsional</span>
                </div>
                <p class="text-[11px] text-gray-500 mt-0.5">Jika kosong, otomatis dibuatkan <b class="text-[#006D3E]">btqr123</b></p>
              </div>
              <button
                @click="copyText('Password Initial', 'Password Initial')"
                class="px-3 py-1.5 bg-[#006D3E] hover:bg-[#005530] text-white rounded-md text-xs font-bold transition-all flex items-center gap-1 cursor-pointer active:scale-95 shadow-sm"
              >
                <span class="material-symbols-outlined text-sm">content_copy</span> Salin
              </button>
            </div>

          </div>
        </div>
      </div>
    </div>

    <!-- Section 2: Drag & Drop Zone -->
    <div class="bg-white rounded-2xl p-8 border border-gray-100 shadow-xl space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-lg font-bold text-gray-900">Unggah File Respon Google Form</h3>
          <p class="text-xs text-gray-500 mt-0.5">Format file yang didukung: <b>.csv</b> (Ukuran maksimal 5MB)</p>
        </div>

        <button
          v-if="selectedFile"
          @click="resetFile"
          class="text-xs font-bold text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 px-3.5 py-2 rounded-lg transition-colors cursor-pointer flex items-center gap-1"
        >
          <span class="material-symbols-outlined text-sm">delete</span>
          Ganti File
        </button>
      </div>

      <!-- Dropzone -->
      <div
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="handleDrop"
        class="border-2 border-dashed rounded-2xl p-10 text-center transition-all duration-300 relative group flex flex-col items-center justify-center gap-4 cursor-pointer"
        :class="[
          isDragging ? 'border-[#006D3E] bg-emerald-50/50 scale-[0.99]' : 'border-gray-200 hover:border-[#006D3E]/50 hover:bg-gray-50/50',
          selectedFile ? 'border-emerald-500 bg-emerald-50/20' : ''
        ]"
      >
        <input
          type="file"
          accept=".csv,text/csv"
          @change="handleFileChange"
          class="absolute inset-0 opacity-0 cursor-pointer w-full h-full"
        />

        <div
          class="w-16 h-16 rounded-2xl flex items-center justify-center transition-transform group-hover:scale-110 shadow-sm"
          :class="selectedFile ? 'bg-emerald-500 text-white' : 'bg-emerald-50 text-[#006D3E]'"
        >
          <span class="material-symbols-outlined text-3xl">
            {{ selectedFile ? 'task_check' : 'cloud_upload' }}
          </span>
        </div>

        <div v-if="!selectedFile" class="space-y-1">
          <p class="text-sm font-bold text-gray-800">
            Tarik & Lepas file <span class="text-[#006D3E]">.CSV</span> di sini, atau <span class="text-[#006D3E] underline">Cari File</span>
          </p>
          <p class="text-xs text-gray-400">Pastikan file berisi header kolom Nama, Email, Telepon, dan Domisili.</p>
        </div>

        <div v-else class="space-y-1">
          <p class="text-sm font-extrabold text-gray-900">{{ selectedFile.name }}</p>
          <p class="text-xs text-emerald-600 font-bold">
            {{ (selectedFile.size / 1024).toFixed(1) }} KB • File Siap Di-scan
          </p>
        </div>
      </div>
    </div>

    <!-- Section 3: Parsing Spinner & Preview Table -->
    <div v-if="isParsing" class="bg-white rounded-2xl p-12 text-center border border-gray-100 shadow-xl space-y-4">
      <div class="animate-spin h-10 w-10 border-4 border-[#006D3E] border-t-transparent rounded-full mx-auto"></div>
      <p class="text-sm font-bold text-gray-800">Memeriksa & memvalidasi isi file CSV...</p>
    </div>

    <div v-else-if="hasParsed" class="bg-white rounded-2xl border border-gray-100 shadow-xl overflow-hidden space-y-6 p-6 sm:p-8">

      <!-- Stats Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gray-50/80 border border-gray-100 rounded-2xl p-5 flex items-center justify-between shadow-xs">
          <div>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Total Data Diolah</p>
            <p class="text-2xl font-black text-gray-900 mt-1">{{ totalRows }} <span class="text-xs font-semibold text-gray-400">baris</span></p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-gray-200/50 text-gray-600 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-2xl">table_chart</span>
          </div>
        </div>

        <div class="bg-emerald-50/70 border border-emerald-100 rounded-2xl p-5 flex items-center justify-between shadow-xs">
          <div>
            <p class="text-[10px] font-black text-emerald-800 uppercase tracking-widest">Valid (Siap Import)</p>
            <p class="text-2xl font-black text-emerald-800 mt-1">{{ validCount }} <span class="text-xs font-semibold text-emerald-600">baris</span></p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-sm shrink-0">
            <span class="material-symbols-outlined text-2xl">check_circle</span>
          </div>
        </div>

        <div class="bg-red-50/70 border border-red-100 rounded-2xl p-5 flex items-center justify-between shadow-xs">
          <div>
            <p class="text-[10px] font-black text-red-600 uppercase tracking-widest">Invalid / Duplikat</p>
            <p class="text-2xl font-black text-red-600 mt-1">{{ invalidCount }} <span class="text-xs font-semibold text-red-400">baris</span></p>
          </div>
          <div class="w-12 h-12 rounded-xl bg-red-500 text-white flex items-center justify-center shadow-sm shrink-0">
            <span class="material-symbols-outlined text-2xl">warning</span>
          </div>
        </div>
      </div>

      <!-- Controls & Filter Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pt-4 border-t border-gray-100">
        <div class="flex items-center gap-2 flex-wrap">
          <span class="text-xs font-bold text-gray-400 uppercase tracking-wider mr-1">Filter Tampilan:</span>
          <button
            @click="filterType = 'all'"
            class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
            :class="filterType === 'all' ? 'bg-gray-900 text-white shadow-md' : 'bg-gray-100/80 text-gray-600 hover:bg-gray-200'"
          >
            Semua ({{ totalRows }})
          </button>
          <button
            @click="filterType = 'valid'"
            class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
            :class="filterType === 'valid' ? 'bg-emerald-600 text-white shadow-md' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'"
          >
            Hanya Valid ({{ validCount }})
          </button>
          <button
            @click="filterType = 'invalid'"
            class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
            :class="filterType === 'invalid' ? 'bg-red-600 text-white shadow-md' : 'bg-red-50 text-red-700 hover:bg-red-100'"
          >
            Hanya Invalid ({{ invalidCount }})
          </button>
        </div>

        <button
          @click="processImport"
          :disabled="validCount === 0 || isImporting"
          class="inline-flex items-center justify-center gap-2 px-6 py-3.5 bg-[#006D3E] hover:bg-[#005530] text-white rounded-xl font-bold text-xs tracking-wide transition-all shadow-lg shadow-[#006D3E]/20 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shrink-0"
        >
          <span v-if="isImporting" class="animate-spin h-4 w-4 border-2 border-white border-t-transparent rounded-full"></span>
          <span v-else class="material-symbols-outlined text-lg">person_add</span>
          <span>{{ isImporting ? 'Mengimpor Data...' : `Proses Import (${validCount} Siswa)` }}</span>
        </button>
      </div>

      <!-- Preview Table -->
      <div class="overflow-x-auto rounded-2xl border border-gray-100 shadow-xs">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-gray-50/80 text-gray-500 font-bold uppercase tracking-wider border-b border-gray-100">
              <th class="px-5 py-4 text-center w-12">NO</th>
              <th class="px-5 py-4">NAMA LENGKAP</th>
              <th class="px-5 py-4">EMAIL (@BTQR.COM)</th>
              <th class="px-5 py-4">NO. TELEPON</th>
              <th class="px-5 py-4">DOMISILI</th>
              <th class="px-5 py-4">PASSWORD INITIAL</th>
              <th class="px-5 py-4 text-center">STATUS VALIDASI</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 font-medium">
            <tr v-if="filteredData.length === 0">
              <td colspan="7" class="px-5 py-12 text-center text-gray-400 italic">
                Tidak ada data pada filter ini.
              </td>
            </tr>

            <tr
              v-for="row in filteredData"
              :key="row.row_num"
              class="hover:bg-gray-50/80 transition-colors"
              :class="!row.is_valid ? 'bg-red-50/20' : ''"
            >
              <td class="px-5 py-4 text-center text-gray-400 font-bold">{{ row.row_num }}</td>
              <td class="px-5 py-4 font-bold text-gray-900">{{ row.name || '-' }}</td>
              <td class="px-5 py-4">
                <div class="font-bold text-[#006D3E] font-mono text-sm">{{ row.email || '-' }}</div>
                <div v-if="row.raw_email && row.raw_email !== row.email" class="text-[10px] text-gray-400 font-normal mt-0.5">
                  Asal: <span class="font-mono">{{ row.raw_email }}</span>
                </div>
              </td>
              <td class="px-5 py-4 text-gray-600 font-mono text-sm">{{ row.phone || '-' }}</td>
              <td class="px-5 py-4 text-gray-600 capitalize">{{ row.domisili || '-' }}</td>
              <td class="px-5 py-4">
                <code class="px-2.5 py-1 bg-emerald-50 text-[#006D3E] rounded-md font-mono font-bold text-xs border border-emerald-100/80">
                  {{ row.password }}
                </code>
              </td>
              <td class="px-5 py-4 text-center">
                <span
                  v-if="row.is_valid"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60"
                >
                  <span class="material-symbols-outlined text-sm text-emerald-600">check_circle</span>
                  Valid
                </span>
                <div v-else class="inline-flex flex-col gap-1 items-center">
                  <span
                    v-for="(err, eIdx) in row.errors"
                    :key="eIdx"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200/60"
                  >
                    <span class="material-symbols-outlined text-sm text-red-600">error</span>
                    {{ err }}
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
