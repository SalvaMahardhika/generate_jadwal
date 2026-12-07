<template>
  <SidebarAdmin>
    <div class="container-fluid px-0">
      
      <!-- PAGE TITLE -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4 pb-2 border-bottom">
        <div>
          <h5 class="fw-bold text-dark mb-1">Wizard Auto-Generate & Editor Jadwal</h5>
          <p class="text-secondary small mb-0">Kelola penyusunan jadwal pelajaran otomatis (Staging / Draft).</p>
        </div>
      </div>

      <!-- ALERTS -->
      <div v-if="wizardStore.successMessage" class="alert alert-success border-0 rounded-3 py-2 px-3 small d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-check-circle-fill"></i>
          <span>{{ wizardStore.successMessage }}</span>
        </div>
        <button type="button" class="btn-close small" @click="wizardStore.successMessage = null"></button>
      </div>

      <div v-if="wizardStore.errorMessage" class="alert alert-danger border-0 rounded-3 py-2 px-3 small d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <span>{{ wizardStore.errorMessage }}</span>
        </div>
        <button type="button" class="btn-close small" @click="wizardStore.errorMessage = null"></button>
      </div>

      <!-- HEADER CONTROLLER -->
      <WizardHeader 
        v-model:viewMode="wizardStore.viewMode"
        v-model:selectedAcademicYearId="wizardStore.selectedAcademicYearId"
        v-model:selectedClassId="wizardStore.selectedClassId"
        v-model:selectedTeacherId="wizardStore.selectedTeacherId"
        v-model:selectedRoomId="wizardStore.selectedRoomId"
        v-model:schedulerDriver="wizardStore.schedulerDriver"
        :academicYears="academicYearsList"
        :classes="classesList"
        :teachers="teachersList"
        :rooms="roomsList"
        :isProcessing="wizardStore.isProcessing"
        @generate="handleGenerate"
        @reset="handleReset"
        @publish="handlePublish"
      />

      <!-- WORKSPACE VIEWS -->
      <div class="row g-3" v-if="wizardStore.viewMode === 'class'">
        <div class="col-12 col-xl-9">
          <ClassMatrixView 
            :timeSlots="wizardStore.timeSlots"
            :schedules="wizardStore.classMatrix?.schedules || {}"
            :isLoading="wizardStore.isLoading"
            @cellClick="openAssignModal"
          />
        </div>
        <div class="col-12 col-xl-3">
          <JpBalanceSidebar 
            :balances="wizardStore.classMatrix?.balance || []"
          />
        </div>
      </div>

      <div v-else-if="wizardStore.viewMode === 'teacher'">
        <TeacherMatrixView 
          :teacherName="wizardStore.teacherMatrix?.teacher?.name"
          :totalAssignedJp="wizardStore.teacherMatrix?.total_assigned_jp || 0"
          :timeSlots="wizardStore.timeSlots"
          :schedules="wizardStore.teacherMatrix?.schedules || {}"
          :isLoading="wizardStore.isLoading"
        />
      </div>

      <div v-else-if="wizardStore.viewMode === 'room'">
        <RoomMatrixView 
          :room="wizardStore.roomMatrix?.room"
          :timeSlots="wizardStore.timeSlots"
          :schedulesBySlot="wizardStore.roomMatrix?.schedules_by_slot || {}"
          :totalAssignedJp="wizardStore.roomMatrix?.total_assigned_jp || 0"
          :isLoading="wizardStore.isLoading"
          @cellClick="openAssignModal"
        />
      </div>

      <div v-else-if="wizardStore.viewMode === 'master'">
        <AllClassesMatrixView 
          :classes="wizardStore.masterMatrix?.classes || classesList"
          :timeSlots="wizardStore.timeSlots"
          :matrix="wizardStore.masterMatrix?.matrix || {}"
          :isLoading="wizardStore.isLoading"
          @cellClick="openAssignModal"
        />
      </div>

    </div>

    <!-- MODAL EDIT SLOT -->
    <AssignSlotModal 
      :show="showModal"
      :classId="activeClassId"
      :timeSlot="activeSlot"
      :currentSchedule="activeSchedule"
      :availableSubjects="availableClassSubjects"
      :isProcessing="wizardStore.isProcessing"
      @close="showModal = false"
      @save="handleSaveSlot"
      @clear="handleClearSlot"
    />

    <!-- MODAL PENGATURAN KEGIATAN RUTIN & STATIS SEBELUM GENERATE (ALUR 1) -->
    <RoutineActivityModal 
      :show="showRoutineModal"
      :academicYearId="wizardStore.selectedAcademicYearId"
      :rooms="roomsList"
      :grades="gradesList"
      :classes="classesList"
      :isProcessing="wizardStore.isProcessing"
      @close="showRoutineModal = false"
      @proceed="handleProceedGenerate"
    />

    <!-- MODAL KONFIRMASI TIMPA JADWAL RESMI SAAT PUBLISH -->
    <div 
      v-if="showOverwritePublishModal" 
      class="modal fade show d-block" 
      tabindex="-1" 
      style="background-color: rgba(15, 23, 42, 0.45); backdrop-filter: blur(3px);"
    >
      <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-body p-4 text-center">
            <div class="mb-3">
              <div class="mx-auto rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                <i class="bi bi-exclamation-triangle-fill fs-2"></i>
              </div>
            </div>

            <h5 class="fw-bold text-dark mb-2">Timpa Jadwal Resmi?</h5>
            <p class="text-secondary small mb-4">
              Saat ini sudah terdapat <strong>jadwal pelajaran aktif</strong> pada halaman <strong>Jadwal Resmi</strong>. 
              Apakah Anda yakin ingin menggantinya dengan jadwal baru dari Wizard ini?
              <br><span class="text-muted mt-1 d-inline-block">(Draft jadwal di Wizard Anda akan tetap tersimpan dan tidak hilang).</span>
            </p>

            <div class="d-flex align-items-center justify-content-center gap-2">
              <button 
                type="button" 
                class="btn btn-light rounded-3 px-4 fw-semibold text-secondary shadow-none border"
                @click="showOverwritePublishModal = false"
                :disabled="wizardStore.isProcessing"
              >
                Batal
              </button>
              <button 
                type="button" 
                class="btn btn-primary rounded-3 px-4 fw-semibold shadow-none d-flex align-items-center gap-2"
                @click="confirmOverwritePublish"
                :disabled="wizardStore.isProcessing"
              >
                <span v-if="wizardStore.isProcessing" class="spinner-border spinner-border-sm" role="status"></span>
                <span>Ya, Timpa Jadwal Resmi</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </SidebarAdmin>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, computed } from 'vue';
import SidebarAdmin from '../../layouts/SidebarAdmin.vue';
import WizardHeader from './components/wizard/WizardHeader.vue';
import JpBalanceSidebar from './components/wizard/JpBalanceSidebar.vue';
import ClassMatrixView from './components/wizard/ClassMatrixView.vue';
import TeacherMatrixView from './components/wizard/TeacherMatrixView.vue';
import RoomMatrixView from './components/wizard/RoomMatrixView.vue';
import AllClassesMatrixView from './components/wizard/AllClassesMatrixView.vue';
import AssignSlotModal from './components/wizard/AssignSlotModal.vue';
import RoutineActivityModal from './components/wizard/RoutineActivityModal.vue';

import { useWizardStore } from '../../stores/wizard';
import api from '../../services/api';
import type { AcademicYear } from '../../types/academicYear';
import type { ClassItem, TeacherOption } from '../../types/class';
import type { Room } from '../../types/room';
import type { Grade } from '../../types/grade';
import type { TimeSlot, ScheduleItem, ClassSubjectTeacherDetail } from '../../types/wizard';

const wizardStore = useWizardStore();

const academicYearsList = ref<AcademicYear[]>([]);
const classesList = ref<ClassItem[]>([]);
const teachersList = ref<TeacherOption[]>([]);
const roomsList = ref<Room[]>([]);
const gradesList = ref<Grade[]>([]);
const classSubjectsMap = ref<ClassSubjectTeacherDetail[]>([]);

const showModal = ref(false);
const showRoutineModal = ref(false);
const pendingGenerateClassId = ref<number | null>(null);
const activeSlot = ref<TimeSlot | null>(null);
const activeSchedule = ref<ScheduleItem | null>(null);
const activeClassId = ref<number | null>(null);

const showOverwritePublishModal = ref(false);
const existingPublishedCount = ref(0);
const pendingPublishClassId = ref<number | null>(null);

const isInitializing = ref(true);

const availableClassSubjects = computed(() => classSubjectsMap.value);

const fetchDropdowns = async () => {
  try {
    const [ayRes, clsRes, tchrRes, rmRes, grdRes] = await Promise.all([
      api.get('/academic-years'),
      api.get('/classes'),
      api.get('/teachers'),
      api.get('/rooms'),
      api.get('/grades'),
    ]);

    if (ayRes.data?.status === 'success') {
      academicYearsList.value = ayRes.data.data || [];
      if (!wizardStore.selectedAcademicYearId) {
        const activeAy = academicYearsList.value.find(a => a.is_active);
        if (activeAy) {
          wizardStore.selectedAcademicYearId = activeAy.id;
        } else if (academicYearsList.value.length > 0) {
          wizardStore.selectedAcademicYearId = academicYearsList.value[0].id;
        }
      }
    }

    if (clsRes.data?.status === 'success') {
      classesList.value = clsRes.data.data || [];
      if (classesList.value.length > 0 && !wizardStore.selectedClassId) {
        wizardStore.selectedClassId = classesList.value[0].id;
      }
    }

    if (tchrRes.data?.status === 'success') {
      teachersList.value = tchrRes.data.data || [];
      if (teachersList.value.length > 0 && !wizardStore.selectedTeacherId) {
        wizardStore.selectedTeacherId = teachersList.value[0].id;
      }
    }

    if (rmRes.data?.status === 'success') {
      roomsList.value = rmRes.data.data || [];
      if (roomsList.value.length > 0 && !wizardStore.selectedRoomId) {
        wizardStore.selectedRoomId = roomsList.value[0].id;
      }
    }

    if (grdRes.data?.status === 'success') {
      gradesList.value = grdRes.data.data || [];
    }
  } catch (err) {
    console.error('Gagal memuat opsi dropdown:', err);
  }
};

const fetchClassSubjects = async (classId: number) => {
  try {
    const res = await api.get(`/classes/${classId}/subjects`);
    if (res.data?.status === 'success') {
      const rawSubjects = res.data.data.subjects || [];
      const list: ClassSubjectTeacherDetail[] = [];
      rawSubjects.forEach((cs: any) => {
        if (cs.class_subject_teachers && cs.class_subject_teachers.length > 0) {
          cs.class_subject_teachers.forEach((cst: any) => {
            list.push({
              id: cst.id,
              class_subject_id: cs.id,
              teacher_id: cst.teacher_id,
              jp: cst.jp,
              class_subject: cs,
              teacher: cst.teacher
            });
          });
        }
      });
      classSubjectsMap.value = list;
    }
  } catch (err) {
    console.error('Gagal memuat mapel kelas:', err);
  }
};

watch(() => wizardStore.viewMode, () => {
  if (isInitializing.value) return;
  wizardStore.refreshCurrentView();
});

watch(() => wizardStore.selectedAcademicYearId, () => {
  if (isInitializing.value) return;
  wizardStore.refreshCurrentView();
});

watch(() => wizardStore.selectedClassId, async (newId) => {
  if (isInitializing.value || !newId) return;
  await fetchClassSubjects(newId);
  if (wizardStore.viewMode === 'class') {
    wizardStore.fetchClassMatrix(newId);
  }
});

watch(() => wizardStore.selectedTeacherId, (newId) => {
  if (isInitializing.value || !newId) return;
  if (wizardStore.viewMode === 'teacher') {
    wizardStore.fetchTeacherMatrix(newId);
  }
});

watch(() => wizardStore.selectedRoomId, (newId) => {
  if (isInitializing.value || !newId) return;
  if (wizardStore.viewMode === 'room') {
    wizardStore.fetchRoomMatrix(newId);
  }
});

onMounted(async () => {
  isInitializing.value = true;
  wizardStore.scheduleSource = 'draft'; // Pastikan Wizard selalu membaca tabel staging (schedules)

  await fetchDropdowns();

  if (wizardStore.selectedClassId) {
    await fetchClassSubjects(wizardStore.selectedClassId);
  }

  await wizardStore.refreshCurrentView();

  isInitializing.value = false;
});

const openAssignModal = async (payload: { slot: TimeSlot; schedule: ScheduleItem | null; classId?: number }) => {
  const targetClassId = payload.classId || wizardStore.selectedClassId;
  activeClassId.value = targetClassId;
  activeSlot.value = payload.slot;
  activeSchedule.value = payload.schedule;

  if (targetClassId) {
    await fetchClassSubjects(targetClassId);
  }

  showModal.value = true;
};

const handleSaveSlot = async (data: { 
  class_subject_teacher_id: number | null; 
  custom_activity: string | null; 
  is_locked: boolean; 
  apply_to_all_classes: boolean 
}) => {
  const targetClassId = activeClassId.value || wizardStore.selectedClassId;
  if (!activeSlot.value || !targetClassId || !wizardStore.selectedAcademicYearId) return;

  await wizardStore.manualAssign({
    academic_year_id: wizardStore.selectedAcademicYearId,
    class_id: targetClassId,
    time_slot_id: activeSlot.value.id,
    class_subject_teacher_id: data.class_subject_teacher_id,
    custom_activity: data.custom_activity,
    is_locked: data.is_locked,
    apply_to_all_classes: data.apply_to_all_classes,
  });

  showModal.value = false;
};

const handleClearSlot = async (payload?: { clear_all_classes?: boolean }) => {
  const targetClassId = activeClassId.value || wizardStore.selectedClassId;
  if (!activeSlot.value || !targetClassId || !wizardStore.selectedAcademicYearId) return;

  await wizardStore.clearSlot({
    academic_year_id: wizardStore.selectedAcademicYearId,
    class_id: targetClassId,
    time_slot_id: activeSlot.value.id,
    clear_all_classes: payload?.clear_all_classes ?? false,
  });

  showModal.value = false;
};

const handleGenerate = () => {
  const targetClassId = wizardStore.viewMode === 'master' ? null : wizardStore.selectedClassId;
  pendingGenerateClassId.value = targetClassId;
  showRoutineModal.value = true;
};

const handleProceedGenerate = async (options?: { allowSaturday?: boolean }) => {
  showRoutineModal.value = false;
  await wizardStore.generateSchedule(pendingGenerateClassId.value, undefined, options?.allowSaturday);
};

const handleReset = () => {
  const isMaster = wizardStore.viewMode === 'master';
  const targetClassId = isMaster ? null : wizardStore.selectedClassId;
  const confirmText = isMaster
    ? 'Apakah Anda yakin ingin mereset SEMUA jadwal? Semua slot termasuk kegiatan rutin dan jadwal yang terkunci akan dihapus.'
    : 'Apakah Anda yakin ingin mereset jadwal kelas ini? Semua slot termasuk yang terkunci akan dihapus.';

  if (window.confirm(confirmText)) {
    wizardStore.resetSchedule(targetClassId, false);
  }
};

const handlePublish = async () => {
  const result = await wizardStore.publishSchedule(null, false);

  if (result?.requiresConfirmation) {
    pendingPublishClassId.value = null;
    existingPublishedCount.value = result.existingCount || 0;
    showOverwritePublishModal.value = true;
  }
};

const confirmOverwritePublish = async () => {
  try {
    await wizardStore.publishSchedule(pendingPublishClassId.value, true);
  } finally {
    showOverwritePublishModal.value = false;
  }
};
</script>

<style scoped>
.bg-warning-subtle {
  background-color: #fef9c3 !important;
}
</style>