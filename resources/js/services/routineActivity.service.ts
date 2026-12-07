import api from './api';
import type { RoutineActivity, RoutineActivityPayload } from '../types/routineActivity';

export const RoutineActivityService = {
  async getAll(academicYearId: number): Promise<{ status: string; data: RoutineActivity[] }> {
    const response = await api.get('/routine-activities', {
      params: { academic_year_id: academicYearId },
    });
    return response.data;
  },

  async create(payload: RoutineActivityPayload): Promise<{ status: string; data: RoutineActivity; message?: string }> {
    const response = await api.post('/routine-activities', payload);
    return response.data;
  },

  async update(
    id: number,
    payload: RoutineActivityPayload
  ): Promise<{ status: string; data: RoutineActivity; message?: string }> {
    const response = await api.put(`/routine-activities/${id}`, payload);
    return response.data;
  },

  async delete(id: number): Promise<{ status: string; message: string }> {
    const response = await api.delete(`/routine-activities/${id}`);
    return response.data;
  },

  async syncAll(academicYearId: number, classId?: number | null): Promise<{ status: string; message: string }> {
    const response = await api.post('/routine-activities/sync', {
      academic_year_id: academicYearId,
      class_id: classId ?? null,
    });
    return response.data;
  },
};
