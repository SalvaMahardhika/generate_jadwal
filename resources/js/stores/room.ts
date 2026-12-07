import { defineStore } from 'pinia';
import { ref, reactive } from 'vue';
import { RoomService, type RoomFilter } from '../services/room.service';
import type { Room, RoomPayload } from '../types/room';

export const useRoomStore = defineStore('room', () => {
  const rooms = ref<Room[]>([]);
  const isLoading = ref<boolean>(false);
  const isSaving = ref<boolean>(false);
  const errorMessage = ref<string | null>(null);
  const successMessage = ref<string | null>(null);

  const filters = reactive<RoomFilter>({
    search: '',
    room_type: '',
    status: '',
    allow_multiclass: '',
  });

  const fetchRooms = async () => {
    isLoading.value = true;
    errorMessage.value = null;

    try {
      const response = await RoomService.getAll(filters);
      if (response.status === 'success' && response.data) {
        rooms.value = response.data;
      }
    } catch (error: any) {
      errorMessage.value = error.response?.data?.message || 'Gagal memuat data ruangan.';
    } finally {
      isLoading.value = false;
    }
  };

  const createRoom = async (payload: RoomPayload) => {
    isSaving.value = true;
    errorMessage.value = null;
    successMessage.value = null;

    try {
      const response = await RoomService.create(payload);
      if (response.status === 'success') {
        successMessage.value = response.message || 'Ruangan berhasil ditambahkan.';
        await fetchRooms();
        return { success: true };
      }
      return { success: false, message: response.message };
    } catch (error: any) {
      const msg = error.response?.data?.message || 'Gagal menambahkan ruangan.';
      errorMessage.value = msg;
      return { success: false, message: msg, errors: error.response?.data?.errors };
    } finally {
      isSaving.value = false;
    }
  };

  const updateRoom = async (id: number, payload: RoomPayload) => {
    isSaving.value = true;
    errorMessage.value = null;
    successMessage.value = null;

    try {
      const response = await RoomService.update(id, payload);
      if (response.status === 'success') {
        successMessage.value = response.message || 'Data ruangan berhasil diperbarui.';
        await fetchRooms();
        return { success: true };
      }
      return { success: false, message: response.message };
    } catch (error: any) {
      const msg = error.response?.data?.message || 'Gagal memperbarui data ruangan.';
      errorMessage.value = msg;
      return { success: false, message: msg, errors: error.response?.data?.errors };
    } finally {
      isSaving.value = false;
    }
  };

  const deleteRoom = async (id: number) => {
    isSaving.value = true;
    errorMessage.value = null;
    successMessage.value = null;

    try {
      const response = await RoomService.delete(id);
      if (response.status === 'success') {
        successMessage.value = response.message || 'Ruangan berhasil dihapus.';
        await fetchRooms();
        return { success: true };
      }
      return { success: false, message: response.message };
    } catch (error: any) {
      const msg = error.response?.data?.message || 'Gagal menghapus ruangan.';
      errorMessage.value = msg;
      return { success: false, message: msg };
    } finally {
      isSaving.value = false;
    }
  };

  const resetFilters = () => {
    filters.search = '';
    filters.room_type = '';
    filters.status = '';
    filters.allow_multiclass = '';
    fetchRooms();
  };

  return {
    rooms,
    isLoading,
    isSaving,
    errorMessage,
    successMessage,
    filters,
    fetchRooms,
    createRoom,
    updateRoom,
    deleteRoom,
    resetFilters,
  };
});
