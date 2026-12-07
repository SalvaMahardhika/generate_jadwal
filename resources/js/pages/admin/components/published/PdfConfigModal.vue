<template>
  <div
    v-if="show"
    class="modal fade show d-block"
    tabindex="-1"
    style="background-color: rgba(15, 23, 42, 0.45); backdrop-filter: blur(3px);"
  >
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
        <!-- HEADER MODAL -->
        <div class="modal-header bg-light border-bottom px-4 py-3">
          <div>
            <h5 class="modal-title fw-bold text-dark mb-0 fs-6">
              <i class="bi bi-sliders2 text-primary me-2"></i>Konfigurasi Dokumen PDF Jadwal Resmi
            </h5>
            <small class="text-secondary">Atur kop surat, warna sel, orientasi kertas, dan blok tanda tangan.</small>
          </div>
          <button type="button" class="btn-close shadow-none" @click="$emit('close')" :disabled="isSaving"></button>
        </div>

        <!-- BODY MODAL -->
        <div class="modal-body p-4">
          <div v-if="isLoading" class="text-center py-5 text-muted small">
            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
            Memuat konfigurasi PDF...
          </div>

          <template v-else>
            <div v-if="errorMessage" class="alert alert-danger border-0 rounded-3 py-2 px-3 small mb-3">
              <i class="bi bi-exclamation-triangle-fill me-1.5"></i>{{ errorMessage }}
            </div>

            <!-- NAV TABS -->
            <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 border mb-4" role="tablist">
              <li class="nav-item" role="presentation">
                <button
                  type="button"
                  class="nav-link btn-sm fw-semibold py-2 rounded-2"
                  :class="activeTab === 'header' ? 'active shadow-sm' : 'text-secondary'"
                  @click="activeTab = 'header'"
                >
                  <i class="bi bi-file-earmark-text me-1.5"></i>Kop & Kertas
                </button>
              </li>
              <li class="nav-item" role="presentation">
                <button
                  type="button"
                  class="nav-link btn-sm fw-semibold py-2 rounded-2"
                  :class="activeTab === 'colors' ? 'active shadow-sm' : 'text-secondary'"
                  @click="activeTab = 'colors'"
                >
                  <i class="bi bi-palette me-1.5"></i>Warna & Konten Sel
                </button>
              </li>
              <li class="nav-item" role="presentation">
                <button
                  type="button"
                  class="nav-link btn-sm fw-semibold py-2 rounded-2"
                  :class="activeTab === 'signatures' ? 'active shadow-sm' : 'text-secondary'"
                  @click="activeTab = 'signatures'"
                >
                  <i class="bi bi-pen me-1.5"></i>Tanda Tangan
                </button>
              </li>
            </ul>

            <!-- TAB 1: KOP SURAT & KERTAS -->
            <div v-if="activeTab === 'header'" class="d-flex flex-column gap-3">
              <div class="form-check form-switch">
                <input
                  id="pdfShowHeader"
                  v-model="form.show_header"
                  class="form-check-input"
                  type="checkbox"
                />
                <label class="form-check-label fw-semibold small text-dark" for="pdfShowHeader">
                  Tampilkan Kop Surat Sekolah di bagian atas dokumen
                </label>
              </div>

              <div v-if="form.show_header" class="row g-3 bg-light p-3 rounded-3 border">
                <div class="col-12">
                  <label class="form-label small fw-semibold text-secondary mb-1">Nama Instansi / Dinas (Baris 1)</label>
                  <input
                    v-model="form.institution_name"
                    type="text"
                    class="form-control form-control-sm"
                    placeholder="Contoh: PEMERINTAH PROVINSI JAWA BARAT / DINAS PENDIDIKAN"
                  />
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold text-secondary mb-1">Nama Sekolah <span class="text-danger">*</span></label>
                  <input
                    v-model="form.school_name"
                    type="text"
                    class="form-control form-control-sm"
                    placeholder="Contoh: SMK NEGERI 1 CONTOH"
                    required
                  />
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold text-secondary mb-1">Alamat & Kontak Sekolah</label>
                  <input
                    v-model="form.school_address"
                    type="text"
                    class="form-control form-control-sm"
                    placeholder="Contoh: Jl. Pendidikan No. 1, Telp. (021) 123456"
                  />
                </div>
              </div>

              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label small fw-semibold text-secondary mb-1">Judul Dokumen <span class="text-danger">*</span></label>
                  <input
                    v-model="form.document_title"
                    type="text"
                    class="form-control form-control-sm"
                    placeholder="JADWAL PELAJARAN SEKOLAH RESMI"
                    required
                  />
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary mb-1">Ukuran Kertas</label>
                  <select v-model="form.paper_size" class="form-select form-select-sm">
                    <option value="a4">A4 (210 x 297 mm)</option>
                    <option value="f4">F4 / Folio (215 x 330 mm)</option>
                    <option value="letter">Letter</option>
                    <option value="legal">Legal</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary mb-1">Orientasi Halaman</label>
                  <select v-model="form.orientation" class="form-select form-select-sm">
                    <option value="landscape">Landscape (Mendatar — Disarankan)</option>
                    <option value="portrait">Portrait (Tegak)</option>
                  </select>
                </div>
              </div>
            </div>

            <!-- TAB 2: WARNA & KONTEN SEL -->
            <div v-else-if="activeTab === 'colors'" class="d-flex flex-column gap-3">
              <div class="row g-2 bg-light p-3 rounded-3 border">
                <div class="col-md-4">
                  <div class="form-check form-switch">
                    <input id="pdfUseColors" v-model="form.use_subject_colors" class="form-check-input" type="checkbox" />
                    <label class="form-check-label small fw-semibold text-dark" for="pdfUseColors">
                      Warna Sel Mapel (Excel)
                    </label>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-check form-switch">
                    <input id="pdfShowTeacher" v-model="form.show_teacher" class="form-check-input" type="checkbox" />
                    <label class="form-check-label small fw-semibold text-dark" for="pdfShowTeacher">
                      Tampilkan Nama Guru
                    </label>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-check form-switch">
                    <input id="pdfShowRoom" v-model="form.show_room" class="form-check-input" type="checkbox" />
                    <label class="form-check-label small fw-semibold text-dark" for="pdfShowRoom">
                      Tampilkan Ruangan
                    </label>
                  </div>
                </div>
              </div>

              <div class="row g-3">
                <div class="col-6 col-md-3">
                  <label class="form-label small fw-semibold text-secondary mb-1">Header Tabel</label>
                  <div class="input-group input-group-sm">
                    <input v-model="form.header_bg_color" type="color" class="form-control form-control-color" />
                    <input v-model="form.header_bg_color" type="text" class="form-control font-monospace" maxlength="7" />
                  </div>
                </div>
                <div class="col-6 col-md-3">
                  <label class="form-label small fw-semibold text-secondary mb-1">Teks Header</label>
                  <div class="input-group input-group-sm">
                    <input v-model="form.header_text_color" type="color" class="form-control form-control-color" />
                    <input v-model="form.header_text_color" type="text" class="form-control font-monospace" maxlength="7" />
                  </div>
                </div>
                <div class="col-6 col-md-3">
                  <label class="form-label small fw-semibold text-secondary mb-1">Sel Istirahat</label>
                  <div class="input-group input-group-sm">
                    <input v-model="form.break_bg_color" type="color" class="form-control form-control-color" />
                    <input v-model="form.break_bg_color" type="text" class="form-control font-monospace" maxlength="7" />
                  </div>
                </div>
                <div class="col-6 col-md-3">
                  <label class="form-label small fw-semibold text-secondary mb-1">Kegiatan Rutin</label>
                  <div class="input-group input-group-sm">
                    <input v-model="form.routine_bg_color" type="color" class="form-control form-control-color" />
                    <input v-model="form.routine_bg_color" type="text" class="form-control font-monospace" maxlength="7" />
                  </div>
                </div>
              </div>
            </div>

            <!-- TAB 3: TANDA TANGAN FLEKSIBEL -->
            <div v-else-if="activeTab === 'signatures'" class="d-flex flex-column gap-3">
              <div class="alert alert-info border-0 rounded-3 py-2 px-3 small mb-0">
                <i class="bi bi-info-circle-fill me-1.5"></i>
                Anda dapat mengaktifkan <strong>2 tanda tangan</strong>, <strong>1 tanda tangan saja</strong>, atau <strong>menonaktifkan keduanya</strong> jika tidak diperlukan.
              </div>

              <div class="row g-3 align-items-center">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary mb-1">Kota Penerbitan</label>
                  <input
                    v-model="form.signature_city"
                    type="text"
                    class="form-control form-control-sm"
                    placeholder="Contoh: Bandung"
                  />
                </div>
                <div class="col-md-6 pt-md-4">
                  <div class="form-check form-switch">
                    <input id="pdfShowPrintDate" v-model="form.show_print_date" class="form-check-input" type="checkbox" />
                    <label class="form-check-label small fw-semibold text-dark" for="pdfShowPrintDate">
                      Sertakan Tanggal Cetak Otomatis
                    </label>
                  </div>
                </div>
              </div>

              <div class="row g-3">
                <!-- Tanda Tangan Kiri -->
                <div class="col-md-6">
                  <div class="card border rounded-3 h-100">
                    <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                      <span class="small fw-bold text-dark">Tanda Tangan Kiri</span>
                      <div class="form-check form-switch mb-0">
                        <input id="pdfLeftSig" v-model="form.left_signature_enabled" class="form-check-input" type="checkbox" />
                      </div>
                    </div>
                    <div class="card-body p-3 d-flex flex-column gap-2" :class="{ 'opacity-50': !form.left_signature_enabled }">
                      <div>
                        <label class="form-label small text-secondary mb-1">Jabatan / Keterangan</label>
                        <textarea
                          v-model="form.left_signature_title"
                          rows="2"
                          class="form-control form-control-sm"
                          :disabled="!form.left_signature_enabled"
                          placeholder="Mengetahui,&#10;Waka Kurikulum"
                        ></textarea>
                      </div>
                      <div>
                        <label class="form-label small text-secondary mb-1">Nama Pejabat</label>
                        <input
                          v-model="form.left_signature_name"
                          type="text"
                          class="form-control form-control-sm"
                          :disabled="!form.left_signature_enabled"
                          placeholder="Nama Lengkap & Gelar"
                        />
                      </div>
                      <div>
                        <label class="form-label small text-secondary mb-1">NIP (Opsional)</label>
                        <input
                          v-model="form.left_signature_nip"
                          type="text"
                          class="form-control form-control-sm"
                          :disabled="!form.left_signature_enabled"
                          placeholder="19800101 200501 1 001"
                        />
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Tanda Tangan Kanan -->
                <div class="col-md-6">
                  <div class="card border rounded-3 h-100">
                    <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                      <span class="small fw-bold text-dark">Tanda Tangan Kanan</span>
                      <div class="form-check form-switch mb-0">
                        <input id="pdfRightSig" v-model="form.right_signature_enabled" class="form-check-input" type="checkbox" />
                      </div>
                    </div>
                    <div class="card-body p-3 d-flex flex-column gap-2" :class="{ 'opacity-50': !form.right_signature_enabled }">
                      <div>
                        <label class="form-label small text-secondary mb-1">Jabatan / Keterangan</label>
                        <textarea
                          v-model="form.right_signature_title"
                          rows="2"
                          class="form-control form-control-sm"
                          :disabled="!form.right_signature_enabled"
                          placeholder="Menyetujui,&#10;Kepala Sekolah"
                        ></textarea>
                      </div>
                      <div>
                        <label class="form-label small text-secondary mb-1">Nama Pejabat</label>
                        <input
                          v-model="form.right_signature_name"
                          type="text"
                          class="form-control form-control-sm"
                          :disabled="!form.right_signature_enabled"
                          placeholder="Nama Lengkap & Gelar"
                        />
                      </div>
                      <div>
                        <label class="form-label small text-secondary mb-1">NIP (Opsional)</label>
                        <input
                          v-model="form.right_signature_nip"
                          type="text"
                          class="form-control form-control-sm"
                          :disabled="!form.right_signature_enabled"
                          placeholder="19750101 200003 1 002"
                        />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </template>
        </div>

        <!-- FOOTER MODAL -->
        <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between">
          <button
            type="button"
            class="btn btn-outline-secondary btn-sm rounded-3 px-3 fw-semibold shadow-none"
            @click="handleReset"
            :disabled="isLoading || isSaving"
          >
            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Bawaan
          </button>

          <div class="d-flex gap-2">
            <button
              type="button"
              class="btn btn-light btn-sm rounded-3 px-3 fw-semibold border text-secondary shadow-none"
              @click="$emit('close')"
              :disabled="isSaving"
            >
              Batal
            </button>
            <button
              type="button"
              class="btn btn-primary btn-sm rounded-3 px-4 fw-semibold shadow-none d-flex align-items-center gap-1.5"
              @click="handleSave"
              :disabled="isLoading || isSaving"
            >
              <span v-if="isSaving" class="spinner-border spinner-border-sm" role="status"></span>
              <i v-else class="bi bi-check-lg"></i>
              <span>Simpan Konfigurasi</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { WizardService } from '../../../../services/wizard.service';
import type { SchedulePdfSetting } from '../../../../types/wizard';

const props = defineProps<{
  show: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'saved', message: string): void;
}>();

const activeTab = ref<'header' | 'colors' | 'signatures'>('header');
const isLoading = ref(false);
const isSaving = ref(false);
const errorMessage = ref<string | null>(null);

const form = ref<SchedulePdfSetting>({
  show_header: true,
  institution_name: '',
  school_name: 'SEKOLAH MENENGAH KEJURUAN NEGERI',
  school_address: '',
  document_title: 'JADWAL PELAJARAN SEKOLAH RESMI',
  paper_size: 'a4',
  orientation: 'landscape',
  use_subject_colors: true,
  show_legend: true,
  show_room: true,
  show_teacher: true,
  header_bg_color: '#1E293B',
  header_text_color: '#FFFFFF',
  break_bg_color: '#E2E8F0',
  routine_bg_color: '#FEF08A',
  signature_city: '',
  show_print_date: true,
  left_signature_enabled: false,
  left_signature_title: 'Mengetahui,\nWaka Kurikulum',
  left_signature_name: '',
  left_signature_nip: '',
  right_signature_enabled: true,
  right_signature_title: 'Menyetujui,\nKepala Sekolah',
  right_signature_name: '',
  right_signature_nip: '',
});

const fetchSettings = async () => {
  try {
    isLoading.value = true;
    errorMessage.value = null;
    const res = await WizardService.getPdfSettings();
    if (res.status === 'success' && res.data) {
      form.value = { ...form.value, ...res.data };
    }
  } catch (err) {
    console.error('Gagal memuat konfigurasi PDF:', err);
    errorMessage.value = 'Gagal memuat konfigurasi PDF dari server.';
  } finally {
    isLoading.value = false;
  }
};

watch(
  () => props.show,
  (visible) => {
    if (visible) {
      activeTab.value = 'header';
      fetchSettings();
    }
  }
);

const handleSave = async () => {
  if (!form.value.school_name?.trim() || !form.value.document_title?.trim()) {
    errorMessage.value = 'Nama sekolah dan judul dokumen wajib diisi.';
    activeTab.value = 'header';
    return;
  }

  try {
    isSaving.value = true;
    errorMessage.value = null;
    const res = await WizardService.updatePdfSettings(form.value);
    if (res.status === 'success') {
      emit('saved', res.message || 'Konfigurasi dokumen PDF berhasil disimpan.');
      emit('close');
    }
  } catch (err: any) {
    errorMessage.value = err?.response?.data?.message || 'Gagal menyimpan konfigurasi PDF.';
  } finally {
    isSaving.value = false;
  }
};

const handleReset = async () => {
  try {
    isSaving.value = true;
    errorMessage.value = null;
    const res = await WizardService.resetPdfSettings();
    if (res.status === 'success' && res.data) {
      form.value = { ...res.data };
    }
  } catch (err: any) {
    errorMessage.value = err?.response?.data?.message || 'Gagal mereset konfigurasi PDF.';
  } finally {
    isSaving.value = false;
  }
};
</script>
