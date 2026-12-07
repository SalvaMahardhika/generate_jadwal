<template>
  <Teleport to="body">
    <div v-if="show" class="modal-backdrop fade show"></div>
    <div v-if="show" class="modal fade show d-block" tabindex="-1" @click.self="handleClose">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden bg-white">
          
          <!-- MODAL HEADER -->
          <div class="modal-header border-bottom px-4 py-3 bg-light">
            <div>
              <h5 class="modal-title fw-bold text-dark mb-0">Pengaturan Kegiatan Rutin & Statis</h5>
              <small class="text-secondary fs-8">
                Atur kegiatan non-KBM (Upacara, Senam, Literasi, Pramuka) sebelum jadwal pelajaran di-generate.
              </small>
            </div>
            <button 
              type="button" 
              class="btn-close small shadow-none" 
              @click="handleClose" 
              :disabled="isProcessing || isSaving"
            ></button>
          </div>

          <!-- MODAL BODY -->
          <div class="modal-body p-4">
            
            <!-- ALERTS -->
            <div v-if="errorMessage" class="alert alert-danger border-0 rounded-3 py-2 px-3 small d-flex align-items-center justify-content-between mb-3">
              <span>{{ errorMessage }}</span>
              <button type="button" class="btn-close small" @click="errorMessage = null"></button>
            </div>

            <div v-if="successMessage" class="alert alert-success border-0 rounded-3 py-2 px-3 small d-flex align-items-center justify-content-between mb-3">
              <span>{{ successMessage }}</span>
              <button type="button" class="btn-close small" @click="successMessage = null"></button>
            </div>

            <!-- PRESET CEPAT (TANPA ICON, SESUAI PERMINTAAN) -->
            <div class="p-3 bg-light rounded-3 border mb-3">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fs-8 fw-bold text-uppercase text-secondary">
                  Preset Cepat:
                </span>
                <small class="text-muted fs-8">Klik untuk mengisi formulir otomatis</small>
              </div>
              <div class="d-flex flex-wrap gap-2">
                <button 
                  type="button" 
                  class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1 fs-8 fw-semibold shadow-none bg-white"
                  @click="applyPreset('upacara')"
                >
                  Upacara Bendera (Senin Jam 1)
                </button>
                <button 
                  type="button" 
                  class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1 fs-8 fw-semibold shadow-none bg-white"
                  @click="applyPreset('literasi')"
                >
                  Literasi (Selasa - Kamis Jam 1)
                </button>
                <button 
                  type="button" 
                  class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1 fs-8 fw-semibold shadow-none bg-white"
                  @click="applyPreset('senam')"
                >
                  Senam Pagi (Jumat Jam 1)
                </button>
                <button 
                  type="button" 
                  class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1 fs-8 fw-semibold shadow-none bg-white"
                  @click="applyPreset('pramuka')"
                >
                  Pramuka (Jumat Jam 5 - 6)
                </button>
              </div>
            </div>

            <!-- FORM TAMBAH / EDIT KEGIATAN -->
            <div class="card border rounded-3 p-3 bg-white mb-3 shadow-2xs">
              <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                <span class="fw-bold fs-8 text-dark">
                  {{ editingId ? 'Sunting Kegiatan Statis' : 'Tambah Kegiatan Statis Baru' }}
                </span>
                <button 
                  v-if="editingId" 
                  type="button" 
                  class="btn btn-link btn-sm text-decoration-none text-muted p-0 fs-8"
                  @click="resetForm"
                >
                  Batal Sunting
                </button>
              </div>

              <div class="row g-2.5">
                <!-- Nama Kegiatan -->
                <div class="col-12 col-md-5">
                  <label class="form-label fw-medium text-dark fs-8 mb-1">
                    Nama Kegiatan <span class="text-danger">*</span>
                  </label>
                  <input 
                    type="text" 
                    class="form-control form-control-sm rounded-3 shadow-none"
                    placeholder="Contoh: Upacara Bendera, Literasi, Senam, Pramuka"
                    v-model="form.activity_name"
                  />
                </div>

                <!-- Hari Pelaksanaan -->
                <div class="col-12 col-md-7">
                  <label class="form-label fw-medium text-dark fs-8 mb-1">
                    Hari Pelaksanaan <span class="text-danger">*</span>
                  </label>
                  <div class="d-flex flex-wrap gap-1.5 pt-0.5">
                    <button 
                      v-for="day in dayOptions" 
                      :key="day.value"
                      type="button"
                      class="btn btn-sm rounded-2 py-0.5 px-2 fs-8 fw-medium shadow-none transition-all"
                      :class="form.days.includes(day.value) ? 'btn-primary text-white' : 'btn-light text-secondary border'"
                      @click="toggleDay(day.value)"
                    >
                      {{ day.label }}
                    </button>
                  </div>
                </div>

                <!-- Jam Pelaksanaan -->
                <div class="col-6 col-md-3">
                  <label class="form-label fw-medium text-dark fs-8 mb-1">Dari Jam ke-</label>
                  <select class="form-select form-select-sm rounded-3 shadow-none" v-model.number="form.start_period">
                    <option v-for="p in 12" :key="p" :value="p">Jam {{ p }}</option>
                  </select>
                </div>

                <div class="col-6 col-md-3">
                  <label class="form-label fw-medium text-dark fs-8 mb-1">Sampai Jam ke-</label>
                  <select class="form-select form-select-sm rounded-3 shadow-none" v-model.number="form.end_period">
                    <option v-for="p in 12" :key="p" :value="p" :disabled="p < form.start_period">
                      Jam {{ p }}
                    </option>
                  </select>
                </div>

                <!-- Target Kelas -->
                <div class="col-12 col-md-3">
                  <label class="form-label fw-medium text-dark fs-8 mb-1">Target Kelas</label>
                  <select class="form-select form-select-sm rounded-3 shadow-none" v-model="form.target_type">
                    <option value="all">Semua Kelas</option>
                    <option value="grade">Per Tingkat</option>
                    <option value="classes">Pilih Kelas</option>
                  </select>
                </div>

                <!-- Ruangan (Opsional) -->
                <div class="col-12 col-md-3">
                  <label class="form-label fw-medium text-dark fs-8 mb-1">Ruangan (Opsional)</label>
                  <select class="form-select form-select-sm rounded-3 shadow-none" v-model="form.room_id">
                    <option :value="null">-- Tanpa Ruangan Khusus --</option>
                    <option v-for="r in rooms" :key="r.id" :value="r.id">
                      {{ r.room_name }}
                    </option>
                  </select>
                </div>

                <!-- Pilihan Tingkat jika target_type === 'grade' -->
                <div class="col-12" v-if="form.target_type === 'grade'">
                  <label class="form-label fw-medium text-dark fs-8 mb-1">Pilih Tingkat</label>
                  <select class="form-select form-select-sm rounded-3 shadow-none" v-model="form.grade_id">
                    <option :value="null">-- Pilih Tingkat --</option>
                    <option v-for="g in grades" :key="g.id" :value="g.id">
                      Tingkat {{ g.grade_name }}
                    </option>
                  </select>
                </div>

                <!-- Pilihan Kelas jika target_type === 'classes' -->
                <div class="col-12" v-if="form.target_type === 'classes'">
                  <label class="form-label fw-medium text-dark fs-8 mb-1">Pilih Kelas Spesifik</label>
                  <div class="d-flex flex-wrap gap-1.5 p-2 bg-light rounded-3 border">
                    <button 
                      v-for="cls in classes" 
                      :key="cls.id"
                      type="button"
                      class="btn btn-sm rounded-2 py-0.5 px-2 fs-8 fw-medium shadow-none"
                      :class="form.class_ids.includes(cls.id) ? 'btn-primary text-white' : 'btn-white text-dark border'"
                      @click="toggleClass(cls.id)"
                    >
                      {{ cls.class_name }}
                    </button>
                  </div>
                </div>

                <!-- Tombol Simpan Baris -->
                <div class="col-12 text-end pt-1">
                  <button 
                    type="button" 
                    class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold shadow-none d-inline-flex align-items-center gap-1.5"
                    @click="handleSaveActivity"
                    :disabled="isSaving || !form.activity_name || form.days.length === 0"
                  >
                    <span v-if="isSaving" class="spinner-border spinner-border-sm" role="status"></span>
                    <span>{{ editingId ? 'Perbarui Kegiatan' : 'Tambahkan Kegiatan' }}</span>
                  </button>
                </div>
              </div>
            </div>

            <!-- DAFTAR KEGIATAN STATIS AKTIF -->
            <div class="card border rounded-3 overflow-hidden bg-white">
              <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold fs-8 text-dark">
                  Daftar Kegiatan Statis Terdaftar ({{ activities.length }})
                </span>
                <span class="badge bg-secondary-subtle text-secondary fs-9 fw-normal">
                  Slot otomatis dikunci (Gembok)
                </span>
              </div>

              <!-- LOADING STATE -->
              <div v-if="isLoading" class="p-4 text-center text-muted small">
                <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                Memuat daftar kegiatan statis...
              </div>

              <!-- EMPTY STATE -->
              <div v-else-if="activities.length === 0" class="p-4 text-center text-muted small">
                Belum ada kegiatan rutin yang terdaftar. Gunakan tombol preset cepat di atas atau tambahkan secara manual.
              </div>

              <!-- TABEL DAFTAR KEGIATAN -->
              <div v-else class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0 text-center text-nowrap">
                  <thead class="bg-light">
                    <tr>
                      <th class="py-2 px-2 text-start fs-8 text-secondary">Nama Kegiatan</th>
                      <th class="py-2 px-2 fs-8 text-secondary">Hari</th>
                      <th class="py-2 px-2 fs-8 text-secondary">Jam</th>
                      <th class="py-2 px-2 fs-8 text-secondary">Target</th>
                      <th class="py-2 px-2 fs-8 text-secondary">Ruangan</th>
                      <th class="py-2 px-2 fs-8 text-secondary" style="width: 80px;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="act in activities" :key="act.id">
                      <!-- Nama Kegiatan -->
                      <td class="text-start py-2 px-2 fw-semibold text-dark fs-8">
                        {{ act.activity_name }}
                      </td>

                      <!-- Hari -->
                      <td class="py-2 px-2 fs-8">
                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                          <span 
                            v-for="d in act.days" 
                            :key="d" 
                            class="badge bg-light text-dark border fs-9 text-capitalize"
                          >
                            {{ d }}
                          </span>
                        </div>
                      </td>

                      <!-- Jam -->
                      <td class="py-2 px-2 fs-8 font-monospace">
                        {{ act.start_period === act.end_period ? `Jam ${act.start_period}` : `Jam ${act.start_period} - ${act.end_period}` }}
                      </td>

                      <!-- Target Kelas -->
                      <td class="py-2 px-2 fs-8">
                        <span v-if="act.target_type === 'all'" class="badge bg-primary-subtle text-primary border border-primary-subtle fs-9">
                          Semua Kelas
                        </span>
                        <span v-else-if="act.target_type === 'grade'" class="badge bg-info-subtle text-info border border-info-subtle fs-9">
                          Tingkat {{ act.grade?.grade_name || act.grade_id }}
                        </span>
                        <span v-else class="badge bg-secondary-subtle text-secondary fs-9">
                          {{ (act.class_ids || []).length }} Kelas Terpilih
                        </span>
                      </td>

                      <!-- Ruangan -->
                      <td class="py-2 px-2 fs-8 text-muted">
                        {{ act.room?.room_name || '-' }}
                      </td>

                      <!-- Aksi Edit & Hapus -->
                      <td class="py-2 px-2">
                        <div class="btn-group btn-group-sm">
                          <button 
                            type="button" 
                            class="btn btn-outline-primary btn-sm py-0.5 px-2 fs-9 shadow-none"
                            @click="handleEdit(act)"
                            title="Sunting Kegiatan"
                            :disabled="isSaving"
                          >
                            Edit
                          </button>
                          <button 
                            type="button" 
                            class="btn btn-outline-danger btn-sm py-0.5 px-2 fs-9 shadow-none"
                            @click="handleDelete(act)"
                            title="Hapus Kegiatan"
                            :disabled="isSaving"
                          >
                            Hapus
                          </button>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- PENGATURAN HARI SABTU UNTUK AUTO-GENERATE -->
            <div class="card border rounded-3 p-3 bg-light mt-3">
              <div class="form-check form-switch d-flex align-items-start gap-2 mb-0">
                <input 
                  class="form-check-input ms-0 me-2 cursor-pointer mt-0.5" 
                  type="checkbox" 
                  role="switch" 
                  id="allowSaturdaySwitch"
                  v-model="allowSaturday"
                  style="width: 2.2em; height: 1.2em;"
                />
                <div>
                  <label class="form-check-label fw-bold text-dark fs-8 cursor-pointer mb-0" for="allowSaturdaySwitch">
                    Perbolehkan Mata Pelajaran di Hari Sabtu
                  </label>
                  <div class="text-secondary fs-9 mt-0.5">
                    Mata pelajaran reguler dapat dijadwalkan pada hari Sabtu hanya jika profil waktu memiliki plotting slot hari Sabtu dan kelas tidak memiliki kegiatan rutin/statis pada hari tersebut. Jadwal statis akan selalu diprioritaskan.
                  </div>
                </div>
              </div>
            </div>

          </div>

          <!-- MODAL FOOTER (ALUR 1: LEWATI / TERAPKAN & GENERATE) -->
          <div class="modal-footer px-4 py-3 bg-light border-top d-flex justify-content-between align-items-center">
            <button 
              type="button" 
              class="btn btn-light rounded-3 px-3 fw-semibold text-secondary shadow-none border"
              @click="handleClose"
              :disabled="isProcessing || isSaving"
            >
              Batal
            </button>

            <div class="d-flex align-items-center gap-2">
              <button 
                type="button" 
                class="btn btn-outline-secondary rounded-3 px-3 fw-semibold shadow-none"
                @click="emit('proceed', { allowSaturday })"
                :disabled="isProcessing || isSaving"
              >
                Lewati & Langsung Generate
              </button>

              <button 
                type="button" 
                class="btn btn-primary rounded-3 px-4 fw-semibold shadow-none d-flex align-items-center gap-2"
                @click="handleApplyAndProceed"
                :disabled="isProcessing || isSaving || isApplying"
              >
                <span v-if="isProcessing || isApplying" class="spinner-border spinner-border-sm" role="status"></span>
                <span>Terapkan & Lanjutkan Generate</span>
              </button>
            </div>
          </div>

        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { ref, reactive, watch, onMounted } from 'vue';
import { RoutineActivityService } from '../../../../services/routineActivity.service';
import type { RoutineActivity, RoutineActivityPayload } from '../../../../types/routineActivity';
import type { Room } from '../../../../types/room';
import type { Grade } from '../../../../types/grade';
import type { ClassItem } from '../../../../types/class';

const props = defineProps<{
  show: boolean;
  academicYearId: number | null;
  rooms: Room[];
  grades: Grade[];
  classes: ClassItem[];
  isProcessing: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'proceed', options?: { allowSaturday?: boolean }): void;
}>();

const allowSaturday = ref<boolean>(false);
const activities = ref<RoutineActivity[]>([]);
const isLoading = ref<boolean>(false);
const isSaving = ref<boolean>(false);
const isApplying = ref<boolean>(false);
const errorMessage = ref<string | null>(null);
const successMessage = ref<string | null>(null);

const editingId = ref<number | null>(null);

const handleApplyAndProceed = async () => {
  if (props.academicYearId) {
    try {
      isApplying.value = true;
      await RoutineActivityService.syncAll(props.academicYearId);
    } catch (e: any) {
      console.error('Gagal menyinkronkan kegiatan rutin', e);
    } finally {
      isApplying.value = false;
    }
  }
  emit('proceed', { allowSaturday: allowSaturday.value });
};

const dayOptions = [
  { value: 'senin', label: 'Senin' },
  { value: 'selasa', label: 'Selasa' },
  { value: 'rabu', label: 'Rabu' },
  { value: 'kamis', label: 'Kamis' },
  { value: 'jumat', label: 'Jumat' },
  { value: 'sabtu', label: 'Sabtu' },
];

const form = reactive<{
  activity_name: string;
  days: string[];
  start_period: number;
  end_period: number;
  room_id: number | null;
  target_type: 'all' | 'grade' | 'classes';
  grade_id: number | null;
  class_ids: number[];
  is_locked: boolean;
}>({
  activity_name: '',
  days: ['senin'],
  start_period: 1,
  end_period: 1,
  room_id: null,
  target_type: 'all',
  grade_id: null,
  class_ids: [],
  is_locked: true,
});

const fetchActivities = async () => {
  if (!props.academicYearId) return;
  isLoading.value = true;
  errorMessage.value = null;

  try {
    const res = await RoutineActivityService.getAll(props.academicYearId);
    if (res.status === 'success') {
      activities.value = res.data || [];
    }
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat kegiatan rutin.';
  } finally {
    isLoading.value = false;
  }
};

watch(() => props.show, (newVal) => {
  if (newVal) {
    fetchActivities();
    resetForm();
  }
});

const toggleDay = (day: string) => {
  const idx = form.days.indexOf(day);
  if (idx > -1) {
    if (form.days.length > 1) {
      form.days.splice(idx, 1);
    }
  } else {
    form.days.push(day);
  }
};

const toggleClass = (classId: number) => {
  const idx = form.class_ids.indexOf(classId);
  if (idx > -1) {
    form.class_ids.splice(idx, 1);
  } else {
    form.class_ids.push(classId);
  }
};

const resetForm = () => {
  editingId.value = null;
  form.activity_name = '';
  form.days = ['senin'];
  form.start_period = 1;
  form.end_period = 1;
  form.room_id = null;
  form.target_type = 'all';
  form.grade_id = null;
  form.class_ids = [];
  form.is_locked = true;
};

// Preset Cepat (Tanpa icon, sesuai instruksi: Selasa-Kamis khusus Literasi)
const applyPreset = (type: 'upacara' | 'literasi' | 'senam' | 'pramuka') => {
  resetForm();

  if (type === 'upacara') {
    form.activity_name = 'Upacara Bendera';
    form.days = ['senin'];
    form.start_period = 1;
    form.end_period = 1;
  } else if (type === 'literasi') {
    form.activity_name = 'Literasi';
    form.days = ['selasa', 'rabu', 'kamis'];
    form.start_period = 1;
    form.end_period = 1;
  } else if (type === 'senam') {
    form.activity_name = 'Senam Pagi';
    form.days = ['jumat'];
    form.start_period = 1;
    form.end_period = 1;
  } else if (type === 'pramuka') {
    form.activity_name = 'Pramuka';
    form.days = ['jumat'];
    form.start_period = 5;
    form.end_period = 6;
  }

  // Cari lapangan olahraga jika ada untuk preset upacara / senam
  if (type === 'upacara' || type === 'senam') {
    const fieldRoom = props.rooms.find(r => r.room_type === 'outdoor' || r.room_name.toLowerCase().includes('lapangan'));
    if (fieldRoom) {
      form.room_id = fieldRoom.id;
    }
  }
};

const handleEdit = (act: RoutineActivity) => {
  editingId.value = act.id;
  form.activity_name = act.activity_name;
  form.days = [...act.days];
  form.start_period = act.start_period;
  form.end_period = act.end_period;
  form.room_id = act.room_id ?? null;
  form.target_type = act.target_type || 'all';
  form.grade_id = act.grade_id ?? null;
  form.class_ids = act.class_ids ? [...act.class_ids] : [];
  form.is_locked = act.is_locked ?? true;
};

const handleSaveActivity = async () => {
  if (!props.academicYearId || !form.activity_name || form.days.length === 0) return;

  isSaving.value = true;
  errorMessage.value = null;
  successMessage.value = null;

  const payload: RoutineActivityPayload = {
    academic_year_id: props.academicYearId,
    activity_name: form.activity_name,
    days: form.days,
    start_period: form.start_period,
    end_period: Math.max(form.start_period, form.end_period),
    room_id: form.room_id,
    target_type: form.target_type,
    grade_id: form.target_type === 'grade' ? form.grade_id : null,
    class_ids: form.target_type === 'classes' ? form.class_ids : null,
    is_locked: form.is_locked,
  };

  try {
    if (editingId.value) {
      const res = await RoutineActivityService.update(editingId.value, payload);
      successMessage.value = res.message || 'Kegiatan rutin berhasil diperbarui.';
    } else {
      const res = await RoutineActivityService.create(payload);
      successMessage.value = res.message || 'Kegiatan rutin berhasil ditambahkan.';
    }
    await fetchActivities();
    resetForm();
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Gagal menyimpan kegiatan rutin.';
  } finally {
    isSaving.value = false;
  }
};

const handleDelete = async (act: RoutineActivity) => {
  if (!confirm(`Hapus kegiatan rutin "${act.activity_name}" dari jadwal?`)) return;

  isSaving.value = true;
  errorMessage.value = null;
  successMessage.value = null;

  try {
    const res = await RoutineActivityService.delete(act.id);
    successMessage.value = res.message || 'Kegiatan rutin berhasil dihapus.';
    await fetchActivities();
    if (editingId.value === act.id) {
      resetForm();
    }
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Gagal menghapus kegiatan rutin.';
  } finally {
    isSaving.value = false;
  }
};

const handleClose = () => {
  emit('close');
};
</script>

<style scoped>
.modal-backdrop {
  background-color: rgba(15, 23, 42, 0.45);
  backdrop-filter: blur(3px);
}
.fs-7 { font-size: 0.82rem; }
.fs-8 { font-size: 0.72rem; }
.fs-9 { font-size: 0.65rem; }
.gap-1\.5 { gap: 0.375rem; }
.gap-2\.5 { gap: 0.625rem; }
.shadow-2xs { box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.03); }
.bg-secondary-subtle { background-color: #e2e8f0 !important; color: #475569 !important; }
.bg-primary-subtle { background-color: #e0f2fe !important; color: #0369a1 !important; }
.bg-info-subtle { background-color: #e0e7ff !important; color: #4338ca !important; }
</style>
