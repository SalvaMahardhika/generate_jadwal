<template>
  <SidebarAdmin>
    <div class="container-fluid px-0">
      
      <!-- Page Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4 pb-2 border-bottom">
        <div>
          <h5 class="fw-bold text-dark mb-1">Manajemen Ruangan & Laboratorium</h5>
          <p class="text-secondary small mb-0">Kelola master ruangan kelas reguler, laboratorium, aula, dan fasilitas khusus beserta izin multi-kelas.</p>
        </div>

        <div>
          <button 
            type="button" 
            class="btn btn-primary rounded-3 py-2 px-3 small fw-medium d-flex align-items-center gap-2"
            @click="openCreateModal"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Ruangan</span>
          </button>
        </div>
      </div>

      <!-- Alert Pesan Sukses -->
      <div v-if="roomStore.successMessage" class="alert alert-success border-0 rounded-3 py-2 px-3 small d-flex align-items-center justify-content-between mb-3" role="alert">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-check-circle-fill"></i>
          <span>{{ roomStore.successMessage }}</span>
        </div>
        <button type="button" class="btn-close small" @click="roomStore.successMessage = null"></button>
      </div>

      <!-- Alert Pesan Error -->
      <div v-if="roomStore.errorMessage" class="alert alert-danger border-0 rounded-3 py-2 px-3 small d-flex align-items-center justify-content-between mb-3" role="alert">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <span>{{ roomStore.errorMessage }}</span>
        </div>
        <button type="button" class="btn-close small" @click="roomStore.errorMessage = null"></button>
      </div>

      <!-- Filter Bar -->
      <div class="card border rounded-3 p-3 bg-white mb-4 shadow-sm">
        <div class="row g-2 align-items-center">
          <div class="col-12 col-md-4">
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-light border-end-0 text-muted">
                <i class="bi bi-search"></i>
              </span>
              <input 
                type="text" 
                class="form-control bg-light border-start-0 shadow-none ps-0" 
                placeholder="Cari kode, nama, atau lokasi ruangan..." 
                v-model="roomStore.filters.search"
                @input="handleSearch"
              >
            </div>
          </div>

          <div class="col-6 col-md-2">
            <select 
              class="form-select form-select-sm bg-light shadow-none" 
              v-model="roomStore.filters.room_type"
              @change="roomStore.fetchRooms()"
            >
              <option value="">Semua Tipe</option>
              <option value="kelas">Ruang Kelas</option>
              <option value="laboratorium">Laboratorium</option>
              <option value="khusus">Ruang Khusus</option>
              <option value="outdoor">Outdoor / Lapangan</option>
            </select>
          </div>

          <div class="col-6 col-md-3">
            <select 
              class="form-select form-select-sm bg-light shadow-none" 
              v-model="roomStore.filters.allow_multiclass"
              @change="roomStore.fetchRooms()"
            >
              <option value="">Semua Kebijakan Kelas</option>
              <option value="true">Multi-Kelas Diizinkan</option>
              <option value="false">Eksklusif (1 Kelas)</option>
            </select>
          </div>

          <div class="col-6 col-md-2">
            <select 
              class="form-select form-select-sm bg-light shadow-none" 
              v-model="roomStore.filters.status"
              @change="roomStore.fetchRooms()"
            >
              <option value="">Semua Status</option>
              <option value="active">Aktif</option>
              <option value="inactive">Nonaktif</option>
            </select>
          </div>

          <div class="col-6 col-md-1 text-end">
            <button 
              type="button" 
              class="btn btn-outline-secondary btn-sm w-100 shadow-none" 
              title="Reset Filter"
              @click="roomStore.resetFilters()"
            >
              <i class="bi bi-arrow-counterclockwise"></i>
            </button>
          </div>
        </div>
      </div>

      <!-- Table Component -->
      <div class="card border rounded-3 bg-white overflow-hidden shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light border-bottom">
              <tr>
                <th scope="col" class="py-3 px-3 text-muted fw-semibold small" style="width: 50px;">#</th>
                <th scope="col" class="py-3 px-3 text-muted fw-semibold small">Kode & Nama Ruangan</th>
                <th scope="col" class="py-3 px-3 text-muted fw-semibold small">Tipe Ruangan</th>
                <th scope="col" class="py-3 px-3 text-muted fw-semibold small">Kapasitas & Lokasi</th>
                <th scope="col" class="py-3 px-3 text-muted fw-semibold small">Kebijakan Multi-Kelas</th>
                <th scope="col" class="py-3 px-3 text-muted fw-semibold small">Status</th>
                <th scope="col" class="py-3 px-3 text-muted fw-semibold small text-end" style="width: 100px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="roomStore.isLoading">
                <td colspan="7" class="text-center py-5 text-muted small">
                  <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                  Memuat data ruangan...
                </td>
              </tr>

              <tr v-else-if="roomStore.rooms.length === 0">
                <td colspan="7" class="text-center py-5 text-muted small">
                  <i class="bi bi-door-closed fs-3 d-block mb-2 text-secondary opacity-50"></i>
                  Tidak ada data ruangan yang sesuai kriteria pencarian.
                </td>
              </tr>

              <tr v-else v-for="(room, index) in roomStore.rooms" :key="room.id">
                <td class="px-3 small text-secondary">{{ index + 1 }}</td>
                <td class="px-3">
                  <div class="fw-bold text-dark small">{{ room.room_name }}</div>
                  <small class="text-muted fs-8 font-monospace">{{ room.room_code }}</small>
                </td>
                <td class="px-3 small">
                  <span 
                    class="badge text-capitalize px-2 py-1 fs-8 fw-semibold"
                    :class="getRoomTypeBadgeClass(room.room_type)"
                  >
                    {{ getRoomTypeLabel(room.room_type) }}
                  </span>
                </td>
                <td class="px-3 small">
                  <div class="text-dark">
                    <i class="bi bi-people me-1 text-muted"></i>
                    <span>{{ room.capacity ? `${room.capacity} Siswa` : '-' }}</span>
                  </div>
                  <small class="text-muted fs-8" v-if="room.location">
                    <i class="bi bi-geo-alt me-1"></i>{{ room.location }}
                  </small>
                </td>
                <td class="px-3 small">
                  <span 
                    v-if="room.allow_multiclass" 
                    class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-8 fw-semibold d-inline-flex align-items-center gap-1"
                    title="Dapat dipakai oleh 2 kelas atau lebih sekaligus pada jam yang sama"
                  >
                    <i class="bi bi-check-circle-fill"></i> Multi-Kelas Diizinkan
                  </span>
                  <span 
                    v-else 
                    class="badge bg-light text-secondary border px-2 py-1 fs-8 fw-medium d-inline-flex align-items-center gap-1"
                    title="Hanya dapat dipakai oleh 1 kelas per jam"
                  >
                    <i class="bi bi-shield-lock-fill"></i> Eksklusif (1 Kelas)
                  </span>
                </td>
                <td class="px-3 small">
                  <span 
                    class="badge rounded-pill px-2.5 py-1 fs-8"
                    :class="room.status === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle'"
                  >
                    {{ room.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td class="px-3 text-end">
                  <div class="d-flex justify-content-end gap-1">
                    <button 
                      type="button" 
                      class="btn btn-light btn-sm text-secondary border-0 rounded-2 px-2 py-1"
                      title="Edit Ruangan"
                      @click="openEditModal(room)"
                    >
                      <i class="bi bi-pencil-square fs-7"></i>
                    </button>
                    <button 
                      type="button" 
                      class="btn btn-light btn-sm text-danger border-0 rounded-2 px-2 py-1"
                      title="Hapus Ruangan"
                      @click="openDeleteModal(room)"
                    >
                      <i class="bi bi-trash fs-7"></i>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- Modal Form (Tambah / Edit Ruangan) -->
    <Teleport to="body">
      <div v-if="showFormModal" class="modal-backdrop fade show"></div>
      <div v-if="showFormModal" class="modal fade show d-block" tabindex="-1" @click.self="showFormModal = false">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            
            <div class="modal-header border-bottom px-4 py-3">
              <div>
                <h6 class="modal-title fw-bold text-dark mb-0">
                  {{ isEditing ? 'Edit Data Ruangan' : 'Tambah Ruangan Baru' }}
                </h6>
                <small class="text-secondary fs-8">Atur identitas ruangan, kapasitas, dan izin multi-kelas.</small>
              </div>
              <button type="button" class="btn-close small shadow-none" @click="showFormModal = false" :disabled="roomStore.isSaving"></button>
            </div>

            <form @submit.prevent="submitForm">
              <div class="modal-body p-4">
                
                <!-- Kode Ruangan & Tipe -->
                <div class="row g-3 mb-3">
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-medium text-dark small">Kode Ruangan <span class="text-danger">*</span></label>
                    <input 
                      type="text" 
                      class="form-control form-control-sm rounded-3 shadow-none text-uppercase"
                      :class="{ 'is-invalid': formErrors.room_code }"
                      placeholder="Contoh: LAB-KOM-1"
                      v-model="form.room_code"
                      required
                    >
                    <div v-if="formErrors.room_code" class="invalid-feedback small">{{ formErrors.room_code[0] }}</div>
                  </div>

                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-medium text-dark small">Tipe Ruangan <span class="text-danger">*</span></label>
                    <select 
                      class="form-select form-select-sm rounded-3 shadow-none"
                      :class="{ 'is-invalid': formErrors.room_type }"
                      v-model="form.room_type"
                      required
                    >
                      <option value="kelas">Ruang Kelas</option>
                      <option value="laboratorium">Laboratorium</option>
                      <option value="khusus">Ruang Khusus / Aula</option>
                      <option value="outdoor">Outdoor / Lapangan</option>
                    </select>
                    <div v-if="formErrors.room_type" class="invalid-feedback small">{{ formErrors.room_type[0] }}</div>
                  </div>
                </div>

                <!-- Nama Ruangan -->
                <div class="mb-3">
                  <label class="form-label fw-medium text-dark small">Nama Ruangan <span class="text-danger">*</span></label>
                  <input 
                    type="text" 
                    class="form-control form-control-sm rounded-3 shadow-none"
                    :class="{ 'is-invalid': formErrors.room_name }"
                    placeholder="Contoh: Laboratorium Komputer 1, Ruang Kelas X-A"
                    v-model="form.room_name"
                    required
                  >
                  <div v-if="formErrors.room_name" class="invalid-feedback small">{{ formErrors.room_name[0] }}</div>
                </div>

                <!-- Kapasitas & Lokasi -->
                <div class="row g-3 mb-3">
                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-medium text-dark small">Kapasitas Siswa</label>
                    <input 
                      type="number" 
                      class="form-control form-control-sm rounded-3 shadow-none"
                      :class="{ 'is-invalid': formErrors.capacity }"
                      placeholder="Contoh: 36"
                      v-model.number="form.capacity"
                      min="1"
                    >
                    <div v-if="formErrors.capacity" class="invalid-feedback small">{{ formErrors.capacity[0] }}</div>
                  </div>

                  <div class="col-12 col-sm-6">
                    <label class="form-label fw-medium text-dark small">Lokasi / Gedung</label>
                    <input 
                      type="text" 
                      class="form-control form-control-sm rounded-3 shadow-none"
                      :class="{ 'is-invalid': formErrors.location }"
                      placeholder="Contoh: Gedung B Lt. 2"
                      v-model="form.location"
                    >
                    <div v-if="formErrors.location" class="invalid-feedback small">{{ formErrors.location[0] }}</div>
                  </div>
                </div>

                <!-- Checkbox Multi-Kelas Sekaligus (Fitur Utama) -->
                <div class="p-3 bg-light rounded-3 border mb-3">
                  <div class="form-check form-switch mb-1">
                    <input 
                      class="form-check-input shadow-none cursor-pointer" 
                      type="checkbox" 
                      id="allow_multiclass_switch"
                      v-model="form.allow_multiclass"
                    >
                    <label class="form-check-label small fw-semibold text-dark cursor-pointer" for="allow_multiclass_switch">
                      Izinkan Penggunaan Multi-Kelas Sekaligus
                    </label>
                  </div>
                  <small class="text-muted fs-8 d-block ms-4">
                    Jika dicentang, ruangan ini dapat ditempati oleh <strong>2 kelas atau lebih sekaligus</strong> dalam waktu yang sama tanpa dianggap bentrok (cocok untuk Aula, Lapangan Olahraga, Ruang Doa/Ibadah).
                  </small>
                </div>

                <!-- Status Aktif / Nonaktif -->
                <div class="mb-2">
                  <label class="form-label fw-medium text-dark small">Status Operasional</label>
                  <select class="form-select form-select-sm rounded-3 shadow-none" v-model="form.status">
                    <option value="active">Aktif (Dapat Digunakan dalam Penjadwalan)</option>
                    <option value="inactive">Nonaktif (Sedang Renovasi / Tidak Digunakan)</option>
                  </select>
                </div>

              </div>

              <div class="modal-footer border-top px-4 py-3 bg-light">
                <button 
                  type="button" 
                  class="btn btn-light rounded-3 py-1.5 px-3 small fw-medium border shadow-none" 
                  @click="showFormModal = false"
                  :disabled="roomStore.isSaving"
                >
                  Batal
                </button>
                <button 
                  type="submit" 
                  class="btn btn-primary rounded-3 py-1.5 px-3 small fw-semibold shadow-none d-flex align-items-center gap-1.5"
                  :disabled="roomStore.isSaving"
                >
                  <span v-if="!roomStore.isSaving">Simpan</span>
                  <span v-else class="spinner-border spinner-border-sm" role="status"></span>
                </button>
              </div>
            </form>

          </div>
        </div>
      </div>
    </Teleport>

    <!-- Modal Konfirmasi Hapus -->
    <Teleport to="body">
      <div v-if="showDeleteModal" class="modal-backdrop fade show"></div>
      <div v-if="showDeleteModal" class="modal fade show d-block" tabindex="-1" @click.self="showDeleteModal = false">
        <div class="modal-dialog modal-dialog-centered modal-sm">
          <div class="modal-content border-0 shadow-sm rounded-4 overflow-hidden bg-white text-center p-3">
            <div class="p-3">
              <div class="bg-danger-subtle text-danger rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-3" style="width: 52px; height: 52px;">
                <i class="bi bi-trash3-fill fs-5"></i>
              </div>
              <h6 class="fw-bold text-dark mb-1">Hapus Ruangan?</h6>
              <p class="text-secondary fs-8 mb-3">
                Apakah Anda yakin ingin menghapus <strong>{{ selectedRoom?.room_name }}</strong>? Data yang terhubung tidak dapat dihapus jika masih ada jadwal.
              </p>
              <div class="d-flex gap-2 justify-content-center">
                <button type="button" class="btn btn-light btn-sm rounded-3 px-3 border shadow-none" @click="showDeleteModal = false">
                  Batal
                </button>
                <button type="button" class="btn btn-danger btn-sm rounded-3 px-3 shadow-none" @click="confirmDelete" :disabled="roomStore.isSaving">
                  Hapus
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

  </SidebarAdmin>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import SidebarAdmin from '../../layouts/SidebarAdmin.vue';
import { useRoomStore } from '../../stores/room';
import type { Room, RoomPayload, RoomType } from '../../types/room';

const roomStore = useRoomStore();

const showFormModal = ref<boolean>(false);
const showDeleteModal = ref<boolean>(false);
const isEditing = ref<boolean>(false);
const selectedRoom = ref<Room | null>(null);
const formErrors = ref<Record<string, string[]>>({});

const form = reactive<RoomPayload>({
  room_code: '',
  room_name: '',
  room_type: 'kelas',
  capacity: null,
  location: '',
  allow_multiclass: false,
  status: 'active',
});

let searchTimeout: any = null;
const handleSearch = () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    roomStore.fetchRooms();
  }, 300);
};

const getRoomTypeLabel = (type: RoomType): string => {
  const map: Record<RoomType, string> = {
    kelas: 'Ruang Kelas',
    laboratorium: 'Laboratorium',
    khusus: 'Ruang Khusus',
    outdoor: 'Outdoor',
  };
  return map[type] || type;
};

const getRoomTypeBadgeClass = (type: RoomType): string => {
  const map: Record<RoomType, string> = {
    kelas: 'bg-primary-subtle text-primary border border-primary-subtle',
    laboratorium: 'bg-info-subtle text-info-emphasis border border-info-subtle',
    khusus: 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
    outdoor: 'bg-success-subtle text-success border border-success-subtle',
  };
  return map[type] || 'bg-light text-secondary border';
};

const openCreateModal = () => {
  isEditing.value = false;
  selectedRoom.value = null;
  formErrors.value = {};
  form.room_code = '';
  form.room_name = '';
  form.room_type = 'kelas';
  form.capacity = null;
  form.location = '';
  form.allow_multiclass = false;
  form.status = 'active';
  showFormModal.value = true;
};

const openEditModal = (room: Room) => {
  isEditing.value = true;
  selectedRoom.value = room;
  formErrors.value = {};
  form.room_code = room.room_code;
  form.room_name = room.room_name;
  form.room_type = room.room_type;
  form.capacity = room.capacity ?? null;
  form.location = room.location ?? '';
  form.allow_multiclass = Boolean(room.allow_multiclass);
  form.status = room.status;
  showFormModal.value = true;
};

const openDeleteModal = (room: Room) => {
  selectedRoom.value = room;
  showDeleteModal.value = true;
};

const submitForm = async () => {
  formErrors.value = {};
  let res;
  if (isEditing.value && selectedRoom.value) {
    res = await roomStore.updateRoom(selectedRoom.value.id, form);
  } else {
    res = await roomStore.createRoom(form);
  }

  if (res.success) {
    showFormModal.value = false;
  } else if (res.errors) {
    formErrors.value = res.errors;
  }
};

const confirmDelete = async () => {
  if (selectedRoom.value) {
    const res = await roomStore.deleteRoom(selectedRoom.value.id);
    if (res.success) {
      showDeleteModal.value = false;
      selectedRoom.value = null;
    }
  }
};

onMounted(() => {
  roomStore.fetchRooms();
});
</script>

<style scoped>
.fs-7 { font-size: 0.875rem; }
.fs-8 { font-size: 0.78rem; }
.cursor-pointer { cursor: pointer; }
</style>
