import type { Room } from './room';
import type { Grade } from './grade';

export interface RoutineActivity {
  id: number;
  academic_year_id: number;
  activity_name: string;
  days: string[];
  start_period: number;
  end_period: number;
  room_id?: number | null;
  room?: Room | null;
  target_type: 'all' | 'grade' | 'classes';
  grade_id?: number | null;
  grade?: Grade | null;
  class_ids?: number[] | null;
  is_locked: boolean;
  created_at?: string;
  updated_at?: string;
}

export interface RoutineActivityPayload {
  academic_year_id: number;
  activity_name: string;
  days: string[];
  start_period: number;
  end_period: number;
  room_id?: number | null;
  target_type?: 'all' | 'grade' | 'classes';
  grade_id?: number | null;
  class_ids?: number[] | null;
  is_locked?: boolean;
}
