export type RoomType = 'kelas' | 'laboratorium' | 'khusus' | 'outdoor';

export interface Room {
  id: number;
  room_code: string;
  room_name: string;
  room_type: RoomType;
  capacity?: number | null;
  location?: string | null;
  allow_multiclass: boolean;
  status: 'active' | 'inactive';
  created_at?: string;
  updated_at?: string;
}

export interface RoomPayload {
  room_code: string;
  room_name: string;
  room_type: RoomType;
  capacity?: number | null;
  location?: string | null;
  allow_multiclass: boolean;
  status: 'active' | 'inactive';
}
