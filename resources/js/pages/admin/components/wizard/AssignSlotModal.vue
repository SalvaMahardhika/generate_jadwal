<template>
  <Teleport to="body">
    <div v-if="show" class="modal-backdrop fade show"></div>
    <div v-if="show" class="modal fade show d-block" tabindex="-1" @click.self="handleClose">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-sm rounded-4 overflow-hidden bg-white">
          
          <!-- MODAL HEADER -->
          <div class="modal-header border-bottom px-4 py-3">
            <div>
              <h6 class="modal-title fw-bold text-dark mb-0">Atur Slot Jadwal</h6>
              <small class="text-muted fs-8" v-if="timeSlot">
                {{ capitalize(timeSlot.day) }} • Jam ke-{{ timeSlot.period_number }} 
                ({{ formatTime(timeSlot.start_time) }} - {{ formatTime(timeSlot.end_time) }})
              </small>
            </div>
            <button 
              type="button" 
              class="btn-close small shadow-none" 
              @click="handleClose" 
              :disabled="isProcessing"
            ></button>
          </div>

          <!-- MODAL BODY -->
          <div class="modal-body p-4">
            
            <!-- Navigasi Tipe Isian (Mapel vs Rutin) -->
            <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-3">
              <li class="nav-item" v-if="!isEditingRoutine">
                <button 
                  type="button" 
                  class="nav-link py-1.5 px-3 fs-8 fw-semibold rounded-2 transition-all"
                  :class="{ 'active bg-white text-primary shadow-sm': slotType === 'subject' }"
                  @click="switchSlotType('subject')"
                >
                  <i class="bi bi-journal-bookmark me-1"></i> Mata Pelajaran
                </button>
              </li>
              <li class="nav-item" v-if="!isEditingSubject">
                <button 
                  type="button" 
                  class="nav-link py-1.5 px-3 fs-8 fw-semibold rounded-2 transition-all"
                  :class="{ 'active bg-white text-primary shadow-sm': slotType === 'routine' }"
                  @click="switchSlotType('routine')"
                >
                  <i class="bi bi-flag me-1"></i> Kegiatan Rutin / Non-KBM
                </button>
              </li>
            </ul>

            <!-- OPSI A: MATA PELAJARAN -->
            <div v-if="slotType === 'subject'">
              <div class="mb-3">
                <label class="form-label fw-medium text-dark small" :class="{ 'opacity-50': isAllSubjectsFull }">
                  Mata Pelajaran & Guru Pengampu <span class="text-danger">*</span>
                </label>
                <select 
                  class="form-select form-select-sm rounded-3 shadow-none border-secondary-subtle transition-all"
                  :class="{ 'opacity-50 bg-light': isAllSubjectsFull }"
                  v-model="form.class_subject_teacher_id"
                  :disabled="isAllSubjectsFull"
                >
                  <option :value="null">
                    {{ isAllSubjectsFull ? '-- Semua mata pelajaran sudah terplot 100% --' : '-- Pilih Mata Pelajaran --' }}
                  </option>
                  <option 
                    v-for="cst in selectableSubjects" 
                    :key="cst.id" 
                    :value="cst.id"
                  >
                    {{ cst.subjectName }} — {{ cst.teacherName }} 
                    ({{ cst.assignedJp }}/{{ cst.maxJp }} JP)
                  </option>
                </select>
                <small v-if="isAllSubjectsFull" class="d-block text-muted fs-8 mt-1">
                  <i class="bi bi-check-circle-fill text-success me-1"></i>
                  Seluruh alokasi JP mata pelajaran pada kelas ini sudah terpenuhi.
                </small>
              </div>

              <!-- Pilihan / Pengalihan Ruangan KBM -->
              <div class="mb-3">
                <label class="form-label fw-medium text-dark small">
                  Ruangan / Fasilitas KBM (Pengalihan Ruangan)
                </label>
                <select 
                  class="form-select form-select-sm rounded-3 shadow-none border-secondary-subtle"
                  v-model="form.room_id"
                >
                  <option :value="null">-- Ruang Kelas Reguler (Tanpa Lab Khusus) --</option>
                  <option v-for="room in roomStore.rooms" :key="room.id" :value="room.id">
                    {{ room.room_name }} ({{ room.room_code }}) {{ room.allow_multiclass ? '• Multi-Kelas' : '• Eksklusif' }}
                  </option>
                </select>
                <small class="text-muted fs-8 d-block mt-1">
                  Otomatis terisi ruangan bawaan mapel. Anda dapat mengalihkan ruangan ini untuk sesi jadwal terkait.
                </small>
              </div>
            </div>

            <!-- OPSI B: KEGIATAN RUTIN -->
            <div v-else>
              <div class="mb-3">
                <label class="form-label fw-medium text-dark small">Nama Kegiatan Rutin <span class="text-danger">*</span></label>
                <input 
                  type="text" 
                  class="form-control form-control-sm rounded-3 shadow-none border-secondary-subtle"
                  placeholder="Contoh: Upacara Bendera, Senam Pagi, Ishoma, Dhuha"
                  v-model="form.custom_activity"
                >
              </div>
            </div>

            <!-- TOGGLE KUNCI SLOT -->
            <div class="form-check form-switch p-2.5 bg-light rounded-3 border mb-2">
              <input 
                class="form-check-input shadow-none ms-0 me-2 cursor-pointer" 
                type="checkbox" 
                id="lock_switch"
                v-model="form.is_locked"
              >
              <label class="form-check-label small fw-medium text-dark cursor-pointer" for="lock_switch">
                <i class="bi bi-lock-fill text-warning me-1"></i>
                Kunci Slot Ini (Gembok)
              </label>
              <small class="d-block text-muted fs-8 ms-4">
                Slot yang dikunci tidak akan diubah atau digeser saat Auto-Generate jadwal.
              </small>
            </div>

            <!-- TOGGLE TERAPKAN UNTUK SEMUA KELAS DALAM PROFIL WAKTU INI -->
            <div v-if="slotType === 'routine'" class="form-check form-switch p-2.5 bg-light rounded-3 border mb-2">
              <input 
                class="form-check-input shadow-none ms-0 me-2 cursor-pointer" 
                type="checkbox" 
                id="apply_all_switch"
                v-model="form.apply_to_all_classes"
              >
              <label class="form-check-label small fw-medium text-dark cursor-pointer" for="apply_all_switch">
                <i class="bi bi-grid-fill text-primary me-1"></i>
                Terapkan ke Semua Kelas pada Profil Waktu Ini
              </label>
              <small class="d-block text-muted fs-8 ms-4">
                Kegiatan ini akan diselaraskan pada jam dan hari yang sama untuk seluruh kelas yang menggunakan Profil Waktu ini.
              </small>
            </div>

          </div>

          <!-- MODAL FOOTER -->
          <div class="modal-footer border-top px-4 py-3 bg-light d-flex justify-content-between align-items-center">
            
            <!-- Pilihan Kosongkan Slot -->
            <div v-if="currentSchedule" class="position-relative">
              <button 
                type="button" 
                class="btn btn-outline-danger rounded-3 py-1.5 px-3 small fw-medium shadow-none d-flex align-items-center gap-1"
                @click="slotType === 'routine' ? (showClearMenu = !showClearMenu) : handleClear(false)"
                :disabled="isProcessing"
              >
                <i class="bi bi-trash me-1"></i> Kosongkan Slot
                <i v-if="slotType === 'routine'" class="bi bi-chevron-up fs-9 ms-1"></i>
              </button>

              <!-- Dropdown Kosongkan Slot (Hanya untuk Kegiatan Rutin) -->
              <div 
                v-if="showClearMenu && slotType === 'routine'" 
                class="position-absolute bottom-100 start-0 mb-1 bg-white border rounded-3 shadow-sm p-1" 
                style="min-width: 220px; z-index: 1050;"
              >
                <button 
                  type="button" 
                  class="btn btn-light btn-sm w-100 text-start fs-8 py-1.5 px-2 rounded-2 mb-1 border-0"
                  @click="handleClear(false)"
                >
                  <i class="bi bi-door-open me-1.5 text-muted"></i> Hanya untuk Kelas Ini
                </button>
                <button 
                  type="button" 
                  class="btn btn-light btn-sm w-100 text-start fs-8 py-1.5 px-2 rounded-2 border-0 text-danger"
                  @click="handleClear(true)"
                >
                  <i class="bi bi-grid-fill me-1.5"></i> Semua Kelas di Profil Waktu Ini
                </button>
              </div>
            </div>

            <!-- Tombol Aksi Batal & Simpan -->
            <div class="ms-auto d-flex gap-2">
              <button 
                type="button" 
                class="btn btn-light rounded-3 py-1.5 px-3 small fw-medium border shadow-none" 
                @click="handleClose"
                :disabled="isProcessing"
              >
                Batal
              </button>
              <button 
                type="button" 
                class="btn btn-primary rounded-3 py-1.5 px-3 small fw-semibold shadow-none d-flex align-items-center gap-1.5"
                @click="handleSave"
                :disabled="isSaveDisabled"
              >
                <span v-if="!isProcessing">Simpan</span>
                <span v-else class="spinner-border spinner-border-sm" role="status"></span>
              </button>
            </div>

          </div>

        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { ref, reactive, watch, computed, onMounted } from 'vue';
import { useWizardStore } from '../../../../stores/wizard';
import { useRoomStore } from '../../../../stores/room';
import type { TimeSlot, ScheduleItem, ClassSubjectTeacherDetail } from '../../../../types/wizard';

const wizardStore = useWizardStore();
const roomStore = useRoomStore();

const props = defineProps<{
  show: boolean;
  classId?: number | null;
  timeSlot: TimeSlot | null;
  currentSchedule: ScheduleItem | null;
  availableSubjects: ClassSubjectTeacherDetail[];
  isProcessing: boolean;
}>();

const emit = defineEmits(['close', 'save', 'clear']);

const slotType = ref<'subject' | 'routine'>('subject');
const showClearMenu = ref(false);

const form = reactive({
  class_subject_teacher_id: null as number | null,
  room_id: null as number | null,
  custom_activity: '',
  is_locked: false,
  apply_to_all_classes: false,
});

// Deteksi apakah slot yang diedit adalah Kegiatan Rutin
const isEditingRoutine = computed(() => {
  return !!(
    props.currentSchedule &&
    props.currentSchedule.custom_activity &&
    props.currentSchedule.custom_activity.trim() !== ''
  );
});

// Deteksi apakah slot yang diedit adalah Mata Pelajaran
const isEditingSubject = computed(() => {
  return !!(
    props.currentSchedule &&
    props.currentSchedule.class_subject_teacher_id !== null &&
    props.currentSchedule.class_subject_teacher_id !== undefined &&
    !isEditingRoutine.value
  );
});

// Perhitungan Kuota Saldo JP yang presisi dan realtime
const availableSubjectsWithQuota = computed(() => {
  let allScheduleValues: ScheduleItem[] = [];

  if (wizardStore.viewMode === 'master' && wizardStore.masterMatrix?.matrix) {
    Object.values(wizardStore.masterMatrix.matrix).forEach((classSlots) => {
      if (classSlots && typeof classSlots === 'object') {
        Object.values(classSlots).forEach((sched) => {
          if (sched) allScheduleValues.push(sched as ScheduleItem);
        });
      }
    });
  } else if (wizardStore.classMatrix?.schedules) {
    allScheduleValues = Object.values(wizardStore.classMatrix.schedules);
  } else if (wizardStore.masterMatrix?.matrix) {
    Object.values(wizardStore.masterMatrix.matrix).forEach((classSlots) => {
      if (classSlots && typeof classSlots === 'object') {
        Object.values(classSlots).forEach((sched) => {
          if (sched) allScheduleValues.push(sched as ScheduleItem);
        });
      }
    });
  }

  const targetClassId = props.classId || props.currentSchedule?.class_id || wizardStore.selectedClassId;

  return props.availableSubjects.map((cst) => {
    const maxJp = (cst.jp !== undefined && cst.jp !== null && Number(cst.jp) > 0)
      ? Number(cst.jp)
      : (cst.class_subject?.total_jp || 0);

    const totalAssignedJp = allScheduleValues.filter((sched) => {
      const isSameTeacher = Number(sched.class_subject_teacher_id) === Number(cst.id);
      const isSameClass = targetClassId ? Number(sched.class_id) === Number(targetClassId) : true;
      return isSameTeacher && isSameClass;
    }).length;

    const otherSlotsCount = allScheduleValues.filter((sched) => {
      const isSameTeacher = Number(sched.class_subject_teacher_id) === Number(cst.id);
      const isSameClass = targetClassId ? Number(sched.class_id) === Number(targetClassId) : true;
      const isDifferentSlot = Number(sched.time_slot_id) !== Number(props.timeSlot?.id);
      return isSameTeacher && isSameClass && isDifferentSlot;
    }).length;

    const isFull = otherSlotsCount >= maxJp;

    return {
      ...cst,
      subjectName: cst.class_subject?.subject?.subject_name ?? '-',
      teacherName: cst.teacher?.name ?? '-',
      assignedJp: totalAssignedJp,
      maxJp,
      isFull,
    };
  });
});

const selectableSubjects = computed(() => {
  return availableSubjectsWithQuota.value.filter(
    (cst) => !cst.isFull || Number(cst.id) === Number(props.currentSchedule?.class_subject_teacher_id)
  );
});

const isAllSubjectsFull = computed(() => {
  return selectableSubjects.value.length === 0;
});

const isSaveDisabled = computed(() => {
  if (props.isProcessing) return true;
  if (slotType.value === 'subject') {
    return isAllSubjectsFull.value || !form.class_subject_teacher_id;
  }
  return !form.custom_activity || form.custom_activity.trim() === '';
});

const switchSlotType = (type: 'subject' | 'routine') => {
  slotType.value = type;
  showClearMenu.value = false;
  if (type === 'routine') {
    form.is_locked = true;
    form.apply_to_all_classes = false;
    form.room_id = null;
  } else {
    form.apply_to_all_classes = false;
  }
};

// Ketika mapel dipilih, otomatis sesuaikan default ruangan dari mapel tersebut jika belum ada
watch(() => form.class_subject_teacher_id, (newCstId) => {
  if (newCstId && !props.currentSchedule?.room_id) {
    const selected = props.availableSubjects.find(s => s.id === newCstId);
    if (selected?.class_subject?.room_id) {
      form.room_id = selected.class_subject.room_id;
    }
  }
});

watch(() => props.show, (newVal) => {
  if (newVal) {
    showClearMenu.value = false;
    if (roomStore.rooms.length === 0) {
      roomStore.fetchRooms();
    }

    if (isEditingRoutine.value) {
      slotType.value = 'routine';
      form.custom_activity = props.currentSchedule?.custom_activity || '';
      form.class_subject_teacher_id = null;
      form.room_id = null;
      form.is_locked = props.currentSchedule?.is_locked ?? true;
      form.apply_to_all_classes = (props.currentSchedule as any)?.apply_to_all_classes ?? false;
    } else {
      slotType.value = 'subject';
      form.class_subject_teacher_id = props.currentSchedule?.class_subject_teacher_id || null;
      form.room_id = props.currentSchedule?.room_id || null;
      form.custom_activity = '';
      form.is_locked = props.currentSchedule?.is_locked || false;
      form.apply_to_all_classes = false;

      // Jika mapel sudah ada tapi room_id belum ada pada schedule, cek default dari class_subject
      if (form.class_subject_teacher_id && !form.room_id) {
        const found = props.availableSubjects.find(s => s.id === form.class_subject_teacher_id);
        if (found?.class_subject?.room_id) {
          form.room_id = found.class_subject.room_id;
        }
      }
    }
  }
});

const handleClose = () => {
  showClearMenu.value = false;
  emit('close');
};

const handleSave = () => {
  if (isSaveDisabled.value) return;
  showClearMenu.value = false;
  const isApplyAll = slotType.value === 'routine' ? form.apply_to_all_classes : false;
  emit('save', {
    class_subject_teacher_id: slotType.value === 'subject' ? form.class_subject_teacher_id : null,
    room_id: slotType.value === 'subject' ? form.room_id : null,
    custom_activity: slotType.value === 'routine' ? (form.custom_activity.trim() || null) : null,
    is_locked: form.is_locked,
    apply_to_all_classes: isApplyAll,
    apply_to_all_profiles: isApplyAll,
  });
};

const handleClear = (clearAllClasses: boolean = false) => {
  showClearMenu.value = false;
  const forceClearAll = slotType.value === 'subject' ? false : clearAllClasses;
  emit('clear', { 
    clear_all_classes: forceClearAll,
    clear_all_profiles: forceClearAll,
  });
};

const capitalize = (str: string) => (str ? str.charAt(0).toUpperCase() + str.slice(1) : '');

const formatTime = (timeStr?: string | null) => {
  if (!timeStr) return '--:--';
  return timeStr.length >= 5 ? timeStr.substring(0, 5) : timeStr;
};

onMounted(() => {
  if (roomStore.rooms.length === 0) {
    roomStore.fetchRooms();
  }
});
</script>

<style scoped>
.cursor-pointer {
  cursor: pointer;
}
.fs-8 {
  font-size: 0.72rem;
}
.fs-9 {
  font-size: 0.65rem;
}
.transition-all {
  transition: all 0.2s ease-in-out;
}
</style>
