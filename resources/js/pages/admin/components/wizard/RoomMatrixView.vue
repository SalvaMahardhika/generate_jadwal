<template>
  <div class="card border rounded-3 bg-white overflow-hidden shadow-sm">
    <!-- CARD HEADER: DETAIL RUANGAN -->
    <div class="card-header bg-light border-bottom p-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <h6 class="fw-bold text-dark mb-0 fs-7">
            <i class="bi bi-door-open-fill text-primary me-1.5"></i>
            {{ room?.room_name || 'Matriks Jadwal Ruangan' }}
            <span v-if="room?.room_code" class="text-muted fw-normal">({{ room.room_code }})</span>
          </h6>
          <span 
            v-if="room?.allow_multiclass" 
            class="badge bg-info-subtle text-info border border-info-subtle fs-9 fw-semibold"
            title="Dapat digunakan lebih dari 1 kelas bersamaan dalam 1 waktu"
          >
            <i class="bi bi-people-fill me-1"></i>Multi-Kelas
          </span>
          <span 
            v-else-if="room" 
            class="badge bg-secondary-subtle text-secondary fs-9 fw-normal"
            title="Eksklusif: Hanya 1 kelas per slot waktu"
          >
            <i class="bi bi-person-x-fill me-1"></i>Eksklusif (1 Kelas)
          </span>
        </div>
        <div class="text-secondary fs-8" v-if="room">
          <span class="me-3"><i class="bi bi-tag me-1"></i>Tipe: <strong>{{ formatRoomType(room.room_type) }}</strong></span>
          <span class="me-3" v-if="room.capacity"><i class="bi bi-people me-1"></i>Kapasitas: <strong>{{ room.capacity }} Siswa</strong></span>
          <span v-if="room.location"><i class="bi bi-geo-alt me-1"></i>Lokasi: <strong>{{ room.location }}</strong></span>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary px-3 py-1.5 rounded-pill fs-8">
          Total {{ totalAssignedJp }} JP Terpakai
        </span>
      </div>
    </div>

    <!-- TABEL MATRIKS RUANGAN -->
    <div class="table-responsive">
      <table class="table table-bordered align-middle mb-0 text-center text-nowrap">
        <thead class="bg-light">
          <tr>
            <th scope="col" class="py-2.5 px-3 text-muted fw-semibold small" style="width: 110px;">Jam</th>
            <th 
              v-for="day in days" 
              :key="day" 
              scope="col" 
              class="py-2.5 px-3 text-dark fw-bold small text-uppercase"
            >
              {{ day }}
            </th>
          </tr>
        </thead>
        <tbody>
          <!-- LOADING STATE -->
          <tr v-if="isLoading">
            <td :colspan="days.length + 1" class="py-5 text-muted small">
              <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
              Memuat matriks jadwal ruangan...
            </td>
          </tr>

          <!-- NO ROOM SELECTED -->
          <tr v-else-if="!room">
            <td :colspan="days.length + 1" class="py-5 text-muted small">
              <i class="bi bi-door-open fs-2 d-block mb-2 text-secondary opacity-50"></i>
              Silakan pilih ruangan terlebih dahulu untuk melihat jadwal penggunaan ruangan.
            </td>
          </tr>

          <!-- MATRIX ROWS -->
          <tr v-else v-for="periodNumber in periodNumbers" :key="periodNumber">
            <!-- Kolom Waktu -->
            <td class="bg-light fw-bold text-secondary small py-2 px-2 align-middle">
              <div>Jam {{ periodNumber }}</div>
              <small class="text-muted fs-8 font-monospace fw-normal" v-if="getTimeLabel(periodNumber)">
                {{ getTimeLabel(periodNumber) }}
              </small>
            </td>

            <!-- Kolom Sel Hari -->
            <td 
              v-for="day in days" 
              :key="`${day}-${periodNumber}`"
              class="slot-cell py-1.5 px-1.5 align-middle position-relative"
              :class="{ 'bg-break': isBreakSlot(day, periodNumber) }"
            >
              <!-- Sel Istirahat -->
              <span v-if="isBreakSlot(day, periodNumber)" class="badge bg-secondary-subtle text-secondary fs-8 fw-normal">
                ISTIRAHAT
              </span>

              <!-- Sel Berisi Jadwal Ruangan (Bisa 1 atau Lebih bila Multi-Kelas) -->
              <div 
                v-else-if="getSchedules(day, periodNumber).length > 0" 
                class="d-flex flex-column gap-1.5"
              >
                <div 
                  v-for="sched in getSchedules(day, periodNumber)" 
                  :key="sched.id"
                  class="schedule-card p-2 rounded-2 text-start position-relative transition-all"
                  :class="[
                    isPublished ? 'published-card' : 'cursor-pointer hover-shadow',
                    getSchedules(day, periodNumber).length > 1 ? 'border-primary-subtle' : ''
                  ]"
                  @click="handleCardClick(day, periodNumber, sched)"
                >
                  <!-- Lock Icon (Staging only) -->
                  <i 
                    v-if="!isPublished && sched.is_locked" 
                    class="bi bi-lock-fill position-absolute top-0 end-0 m-1 text-warning fs-8"
                    title="Slot Dikunci"
                  ></i>

                  <!-- Badge Kelas -->
                  <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                    <span class="badge bg-primary text-white fs-9 fw-semibold text-truncate">
                      <i class="bi bi-building me-0.5"></i>{{ sched.class?.class_name || 'Kelas' }}
                    </span>
                    <span 
                      v-if="getSchedules(day, periodNumber).length > 1" 
                      class="badge bg-info-subtle text-info border border-info-subtle fs-9 py-0 px-1"
                      title="Menggunakan ruangan bersama kelas lain"
                    >
                      Multi
                    </span>
                  </div>

                  <!-- Kegiatan Rutin -->
                  <div v-if="sched.custom_activity" class="fw-bold text-dark fs-8">
                    <i class="bi bi-flag-fill text-primary me-1"></i>
                    {{ sched.custom_activity }}
                  </div>

                  <!-- Mapel & Guru -->
                  <div v-else-if="sched.class_subject_teacher">
                    <div class="d-flex align-items-center gap-1 mb-0.5">
                      <span 
                        class="color-dot rounded-circle flex-shrink-0"
                        :style="{ backgroundColor: sched.class_subject_teacher?.class_subject?.subject?.color_code || '#cbd5e1' }"
                      ></span>
                      <span class="fw-bold text-dark fs-8 text-truncate">
                        {{ sched.class_subject_teacher?.class_subject?.subject?.subject_name }}
                      </span>
                    </div>
                    <small class="text-muted d-block fs-8 text-truncate">
                      {{ sched.class_subject_teacher?.teacher?.name }}
                    </small>
                  </div>
                </div>
              </div>

              <!-- Sel Kosong -->
              <span v-else class="text-muted fs-8 opacity-50">-</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- LEGENDA MATA PELAJARAN (JIKA ADA JADWAL) -->
    <div v-if="legendItems.length > 0" class="card-footer bg-light border-top p-3">
      <h6 class="fs-8 fw-bold text-uppercase text-secondary mb-2">
        <i class="bi bi-palette me-1.5"></i>Daftar Mata Pelajaran di Ruangan Ini:
      </h6>
      <div class="d-flex flex-wrap gap-2">
        <div 
          v-for="(item, idx) in legendItems" 
          :key="idx"
          class="d-flex align-items-center gap-1.5 bg-white border rounded-2 px-2.5 py-1 shadow-2xs"
        >
          <span 
            class="legend-swatch rounded-circle flex-shrink-0"
            :style="{ backgroundColor: item.colorHex }"
          ></span>
          <span class="fs-8 fw-semibold text-dark">{{ item.subjectName }}</span>
          <span class="fs-8 text-muted">• {{ item.teacherName }}</span>
          <span class="badge bg-primary-subtle text-primary fs-8 rounded-pill ms-1">{{ item.jpCount }} JP</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import type { TimeSlot, ScheduleItem } from '../../../../types/wizard';
import type { Room } from '../../../../types/room';

const props = withDefaults(
  defineProps<{
    room?: Room | null;
    timeSlots: TimeSlot[];
    schedulesBySlot: Record<number, ScheduleItem[]>;
    totalAssignedJp: number;
    isLoading: boolean;
    isPublished?: boolean;
  }>(),
  {
    isPublished: false,
  }
);

const emit = defineEmits<{
  (e: 'cellClick', payload: { slot: TimeSlot; schedule: ScheduleItem | null; classId?: number }): void;
}>();

const days = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

const periodNumbers = computed(() => {
  const periods = new Set<number>();
  props.timeSlots.forEach(slot => periods.add(slot.period_number));
  return Array.from(periods).sort((a, b) => a - b);
});

const getSlot = (day: string, periodNumber: number): TimeSlot | undefined => {
  return props.timeSlots.find(
    slot => slot.day.toLowerCase() === day.toLowerCase() && slot.period_number === periodNumber
  );
};

const isBreakSlot = (day: string, periodNumber: number): boolean => {
  const slot = getSlot(day, periodNumber);
  return slot ? slot.is_break : false;
};

const getTimeLabel = (periodNumber: number): string => {
  const slot = props.timeSlots.find(s => s.period_number === periodNumber);
  if (!slot) return '';
  return `${slot.start_time.substring(0, 5)} - ${slot.end_time.substring(0, 5)}`;
};

const getSchedules = (day: string, periodNumber: number): ScheduleItem[] => {
  const slot = getSlot(day, periodNumber);
  if (!slot || !props.schedulesBySlot) return [];
  return props.schedulesBySlot[slot.id] || [];
};

const handleCardClick = (day: string, periodNumber: number, sched: ScheduleItem) => {
  if (props.isPublished) return;
  const slot = getSlot(day, periodNumber);
  if (slot && !slot.is_break) {
    emit('cellClick', {
      slot,
      schedule: sched,
      classId: sched.class_id,
    });
  }
};

const formatRoomType = (type?: string): string => {
  switch (type) {
    case 'theory':
      return 'Kelas Teori / Biasa';
    case 'lab':
      return 'Laboratorium';
    case 'hall':
      return 'Aula / Hall';
    case 'field':
      return 'Lapangan Olahraga';
    default:
      return type || 'Lainnya';
  }
};

const legendItems = computed(() => {
  const map = new Map<string, { subjectName: string; teacherName: string; colorHex: string; jpCount: number }>();
  
  if (!props.schedulesBySlot) return [];

  Object.values(props.schedulesBySlot).forEach(list => {
    list.forEach(sched => {
      const cst = sched.class_subject_teacher;
      if (cst) {
        const sub = cst.class_subject?.subject;
        const subjectName = sub?.subject_name || 'Mapel';
        const teacherName = cst.teacher?.name || '-';
        const colorHex = sub?.color_code || '#cbd5e1';
        const key = `${subjectName}-${teacherName}`;

        if (map.has(key)) {
          map.get(key)!.jpCount += 1;
        } else {
          map.set(key, { subjectName, teacherName, colorHex, jpCount: 1 });
        }
      }
    });
  });

  return Array.from(map.values());
});
</script>

<style scoped>
.slot-cell {
  height: 75px;
  min-width: 130px;
  vertical-align: middle;
}
.bg-break {
  background-color: #f1f5f9 !important;
  cursor: not-allowed;
}
.schedule-card {
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
}
.schedule-card.border-primary-subtle {
  background-color: #f0fdf4;
  border-color: #bbf7d0;
}
.cursor-pointer {
  cursor: pointer;
}
.hover-shadow:hover {
  background-color: #eff6ff;
  border-color: #93c5fd;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}
.published-card {
  background-color: #f8fafc;
}
.color-dot {
  width: 8px;
  height: 8px;
}
.legend-swatch {
  width: 10px;
  height: 10px;
}
.fs-7 { font-size: 0.82rem; }
.fs-8 { font-size: 0.72rem; }
.fs-9 { font-size: 0.65rem; }
.bg-secondary-subtle { background-color: #e2e8f0 !important; color: #475569 !important; }
</style>
