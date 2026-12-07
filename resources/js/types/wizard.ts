import type { ClassItem, TeacherOption } from './class';
import type { Subject } from './subject';
import type { Room } from './room';

export type ScheduleSource = 'draft' | 'published';

export interface TimeSlot {
  id: number;
  time_slot_profile_id?: number;
  day: 'senin' | 'selasa' | 'rabu' | 'kamis' | 'jumat' | 'sabtu';
  period_number: number;
  label?: string;
  start_time: string;
  end_time: string;
  is_break: boolean;
  created_at?: string;
  updated_at?: string;
}

export interface ClassSubjectTeacherDetail {
  id: number;
  class_subject_id: number;
  teacher_id: number;
  jp?: number;
  class_subject?: {
    id: number;
    class_id: number;
    subject_id: number;
    room_id?: number | null;
    is_priority?: boolean;
    total_jp: number;
    max_jp_per_day: number;
    subject?: Subject;
    room?: Room;
  };
  teacher?: TeacherOption;
}

export interface ScheduleItem {
  id: number;
  academic_year_id: number;
  class_id: number;
  time_slot_id: number;
  class_subject_teacher_id: number | null;
  room_id?: number | null;
  is_locked: boolean;
  custom_activity: string | null;
  status: 'draft' | 'published';
  created_by: number;
  class_subject_teacher?: ClassSubjectTeacherDetail | null;
  time_slot?: TimeSlot;
  class?: ClassItem;
  room?: Room | null;
}

export interface SubjectBalance {
  class_subject_id: number;
  subject_code: string;
  subject_name: string;
  color_code: string;
  is_priority?: boolean;
  room_id?: number | null;
  room_name?: string | null;
  teachers: string;
  target_jp: number;
  assigned_jp: number;
  remaining_jp: number;
  status: 'balanced' | 'under' | 'over';
}

export interface ClassMatrixData {
  class: ClassItem;
  time_slots: TimeSlot[];
  schedules: Record<number, ScheduleItem>;
  balance: SubjectBalance[];
}

export interface TeacherMatrixData {
  teacher: TeacherOption;
  time_slots: TimeSlot[];
  schedules: Record<number, ScheduleItem>;
  total_assigned_jp: number;
}

export interface RoomMatrixData {
  room: Room;
  time_slots: TimeSlot[];
  schedules_by_slot: Record<number, ScheduleItem[]>;
  schedules: ScheduleItem[];
  total_assigned_jp: number;
}

export interface MasterMatrixData {
  classes: ClassItem[];
  time_slots: TimeSlot[];
  matrix: Record<number, Record<number, ScheduleItem>>;
}

export interface GenerateSchedulePayload {
  academic_year_id: number;
  class_id?: number | null;
  max_period_number?: number | null;
  driver?: 'cpsat' | 'heuristic';
  allow_saturday?: boolean;
}

export interface LockSlotPayload {
  academic_year_id: number;
  class_id: number;
  time_slot_id: number;
  is_locked: boolean;
  custom_activity?: string | null;
  class_subject_teacher_id?: number | null;
  room_id?: number | null;
}

export interface ManualAssignPayload {
  academic_year_id: number;
  class_id: number;
  time_slot_id: number;
  class_subject_teacher_id?: number | null;
  room_id?: number | null;
  custom_activity?: string | null;
  is_locked?: boolean;
  apply_to_all_classes?: boolean;
  apply_to_all_profiles?: boolean;
}

export interface ClearSlotPayload {
  academic_year_id: number;
  class_id: number;
  time_slot_id: number;
  clear_all_classes?: boolean;
  clear_all_profiles?: boolean;
}

export interface ResetSchedulePayload {
  academic_year_id: number;
  class_id?: number | null;
  keep_locked?: boolean;
}

export interface PublishSchedulePayload {
  academic_year_id: number;
  class_id?: number | null;
  force?: boolean;
}

export interface PublishResult {
  requires_confirmation: boolean;
  existing_count: number;
  published_count: number;
}

export interface DeletePublishedSchedulePayload {
  academic_year_id: number;
}

export interface GenerateResult {
  success: boolean;
  unplaced_count: number;
  unplaced_details: Array<{
    class_id: number;
    class_name: string;
    class_subject_id: number;
    size?: number;
  }>;
}

export interface SchedulePdfSetting {
  id?: number;
  show_header: boolean;
  institution_name: string | null;
  school_name: string;
  school_address: string | null;
  document_title: string;
  paper_size: 'a4' | 'f4' | 'letter' | 'legal';
  orientation: 'landscape' | 'portrait';
  use_subject_colors: boolean;
  show_legend: boolean;
  show_room: boolean;
  show_teacher: boolean;
  header_bg_color: string;
  header_text_color: string;
  break_bg_color: string;
  routine_bg_color: string;
  signature_city: string | null;
  show_print_date: boolean;
  left_signature_enabled: boolean;
  left_signature_title: string | null;
  left_signature_name: string | null;
  left_signature_nip: string | null;
  right_signature_enabled: boolean;
  right_signature_title: string | null;
  right_signature_name: string | null;
  right_signature_nip: string | null;
}

export interface ExportSchedulePdfParams {
  academic_year_id: number;
  mode: 'master' | 'class' | 'teacher' | 'room';
  class_id?: number | string;
  teacher_id?: number | string;
  room_id?: number | string;
}
