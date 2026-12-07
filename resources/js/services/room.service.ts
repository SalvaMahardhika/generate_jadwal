import api from './api';
import type { Room, RoomPayload } from '../types/room';
import type { ApiResponse } from '../types/auth';

export interface RoomFilter {
  search?: string;
  room_type?: string;
  status?: string;
  allow_multiclass?: boolean | string;
}

export const RoomService = {
  async getAll(params?: RoomFilter): Promise<ApiResponse<Room[]>> {
    const response = await api.get<ApiResponse<Room[]>>('/rooms', { params });
    return response.data;
  },

  async getById(id: number): Promise<ApiResponse<Room>> {
    const response = await api.get<ApiResponse<Room>>(`/rooms/${id}`);
    return response.data;
  },

  async create(payload: RoomPayload): Promise<ApiResponse<Room>> {
    const response = await api.post<ApiResponse<Room>>('/rooms', payload);
    return response.data;
  },

  async update(id: number, payload: RoomPayload): Promise<ApiResponse<Room>> {
    const response = await api.put<ApiResponse<Room>>(`/rooms/${id}`, payload);
    return response.data;
  },

  async delete(id: number): Promise<ApiResponse<null>> {
    const response = await api.delete<ApiResponse<null>>(`/rooms/${id}`);
    return response.data;
  },
};
