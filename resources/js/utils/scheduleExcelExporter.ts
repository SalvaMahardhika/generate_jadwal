import ExcelJS from 'exceljs';
import type { TimeSlot, ScheduleItem } from '../types/wizard';
import type { ClassItem, TeacherOption } from '../types/class';
import type { Room } from '../types/room';

export interface ExportParams {
  classes: ClassItem[];
  timeSlots: TimeSlot[];
  matrix: Record<number, Record<number, ScheduleItem>>;
  academicYearName: string;
  filename?: string;
}

export interface ExportTeacherParams {
  teacher: TeacherOption;
  timeSlots: TimeSlot[];
  schedules: Record<number, ScheduleItem> | ScheduleItem[];
  totalAssignedJp: number;
  academicYearName: string;
}

export interface ExportRoomParams {
  room: Room;
  timeSlots: TimeSlot[];
  schedules: ScheduleItem[];
  totalAssignedJp: number;
  academicYearName: string;
}

/**
 * Konversi kode warna HEX ke format ARGB ExcelJS
 */
function hexToArgb(hex?: string): string {
  if (!hex) return 'FFE2E8F0';
  let cleanHex = hex.replace('#', '').trim();
  if (cleanHex.length === 3) {
    cleanHex = cleanHex.split('').map((c) => c + c).join('');
  }
  if (cleanHex.length === 6) {
    return 'FF' + cleanHex.toUpperCase();
  }
  return 'FFE2E8F0';
}

/**
 * Menentukan warna teks (Hitam/Putih) berdasarkan tingkat kecerahan background
 */
function getContrastTextColor(hex?: string): string {
  if (!hex) return 'FF000000';
  let cleanHex = hex.replace('#', '').trim();
  if (cleanHex.length === 3) {
    cleanHex = cleanHex.split('').map((c) => c + c).join('');
  }
  if (cleanHex.length !== 6) return 'FF000000';
  const r = parseInt(cleanHex.substring(0, 2), 16);
  const g = parseInt(cleanHex.substring(2, 4), 16);
  const b = parseInt(cleanHex.substring(4, 6), 16);
  const brightness = (r * 299 + g * 587 + b * 114) / 1000;
  return brightness >= 128 ? 'FF000000' : 'FFFFFFFF';
}

/**
 * Style Border Standar Tegas
 */
const darkBorderStyle: ExcelJS.Borders = {
  top: { style: 'thin', color: { argb: 'FF475569' } },
  left: { style: 'thin', color: { argb: 'FF475569' } },
  bottom: { style: 'thin', color: { argb: 'FF475569' } },
  right: { style: 'thin', color: { argb: 'FF475569' } },
};

const DAYS = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
const DAY_LABELS = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'];

function estimateWrappedLines(text: string): number {
  return text.split('\n').reduce((acc, line) => acc + Math.max(1, Math.ceil(line.length / 26)), 0);
}

function setupSheetColumns(worksheet: ExcelJS.Worksheet): void {
  worksheet.columns = [
    { width: 18 },
    { width: 30 },
    { width: 30 },
    { width: 30 },
    { width: 30 },
    { width: 30 },
    { width: 30 },
  ];
}

function renderMatrixHeader(
  worksheet: ExcelJS.Worksheet,
  startRow: number,
  title: string,
  subtitle: string
): number {
  let currentRow = startRow;

  worksheet.mergeCells(currentRow, 1, currentRow, 7);
  const titleRow = worksheet.getRow(currentRow);
  titleRow.height = 25;
  for (let c = 1; c <= 7; c++) {
    const cell = titleRow.getCell(c);
    if (c === 1) cell.value = title;
    cell.font = { bold: true, size: 11, color: { argb: 'FF1E293B' } };
    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
    cell.alignment = { vertical: 'middle', horizontal: 'center' };
    cell.border = darkBorderStyle;
  }
  currentRow++;

  worksheet.mergeCells(currentRow, 1, currentRow, 7);
  const subTitleRow = worksheet.getRow(currentRow);
  subTitleRow.height = 20;
  for (let c = 1; c <= 7; c++) {
    const cell = subTitleRow.getCell(c);
    if (c === 1) cell.value = subtitle;
    cell.font = { italic: true, size: 9.5, color: { argb: 'FF475569' } };
    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
    cell.alignment = { vertical: 'middle', horizontal: 'center' };
    cell.border = darkBorderStyle;
  }
  currentRow += 2;

  const headerRow = worksheet.getRow(currentRow);
  headerRow.getCell(1).value = 'JAM / WAKTU';
  headerRow.getCell(1).font = { bold: true, color: { argb: 'FFFFFFFF' }, size: 10 };
  headerRow.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E293B' } };
  headerRow.getCell(1).alignment = { horizontal: 'center', vertical: 'middle' };
  headerRow.getCell(1).border = darkBorderStyle;

  DAY_LABELS.forEach((label, idx) => {
    const cell = headerRow.getCell(idx + 2);
    cell.value = label;
    cell.font = { bold: true, color: { argb: 'FFFFFFFF' }, size: 10 };
    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E293B' } };
    cell.alignment = { horizontal: 'center', vertical: 'middle' };
    cell.border = darkBorderStyle;
  });
  headerRow.height = 26;

  return currentRow + 1;
}

async function downloadWorkbook(workbook: ExcelJS.Workbook, filename: string): Promise<void> {
  const buffer = await workbook.xlsx.writeBuffer();
  const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
  const url = window.URL.createObjectURL(blob);
  const anchor = document.createElement('a');
  anchor.href = url;
  anchor.download = filename;
  anchor.click();
  window.URL.revokeObjectURL(url);
}

/**
 * Helper untuk Ekspor Jadwal ke Berkas Excel (.xlsx) Multi-Sheet per Jurusan (Semua Kelas / Per Kelas)
 */
export async function exportScheduleToExcel(
  classesOrParams: ClassItem[] | ExportParams,
  timeSlotsParam?: TimeSlot[],
  matrixParam?: Record<number, Record<number, ScheduleItem>>,
  academicYearNameParam?: string
): Promise<void> {
  let classes: ClassItem[];
  let timeSlots: TimeSlot[];
  let matrix: Record<number, Record<number, ScheduleItem>>;
  let academicYearName: string;
  let filenameOverride: string | undefined;

  if (Array.isArray(classesOrParams)) {
    classes = classesOrParams;
    timeSlots = timeSlotsParam || [];
    matrix = matrixParam || {};
    academicYearName = academicYearNameParam || '';
  } else {
    classes = classesOrParams.classes || [];
    timeSlots = classesOrParams.timeSlots || [];
    matrix = classesOrParams.matrix || {};
    academicYearName = classesOrParams.academicYearName || '';
    filenameOverride = classesOrParams.filename;
  }

  const workbook = new ExcelJS.Workbook();
  workbook.creator = 'Sistem Jadwal Pelajaran';
  workbook.created = new Date();

  const classesByMajor = new Map<string, ClassItem[]>();
  classes.forEach((cls) => {
    const majorName = cls.major?.major_name || 'Umum';
    if (!classesByMajor.has(majorName)) {
      classesByMajor.set(majorName, []);
    }
    classesByMajor.get(majorName)!.push(cls);
  });

  classesByMajor.forEach((classList, majorName) => {
    const safeSheetName = majorName.replace(/[:\\/?*\[\]]/g, '').substring(0, 30);
    const worksheet = workbook.addWorksheet(safeSheetName || 'Jadwal');
    setupSheetColumns(worksheet);

    let currentRow = 1;

    classList.forEach((cls) => {
      currentRow = renderMatrixHeader(
        worksheet,
        currentRow,
        `JADWAL PELAJARAN KELAS: ${cls.class_name.toUpperCase()}`,
        `Tahun Ajaran: ${academicYearName} | Tingkat: ${cls.grade?.grade_name || '-'} | Jurusan: ${cls.major?.major_name || 'Umum'}`
      );

      const clsSlots = cls.time_slot_profile_id
        ? timeSlots.filter((s) => s.time_slot_profile_id === cls.time_slot_profile_id)
        : timeSlots;

      const periodsSet = new Set<number>();
      clsSlots.forEach((s) => periodsSet.add(s.period_number));
      const periods = Array.from(periodsSet).sort((a, b) => a - b);

      periods.forEach((periodNum) => {
        const row = worksheet.getRow(currentRow);
        const sampleSlot = clsSlots.find((s) => s.period_number === periodNum);
        const timeLabel = sampleSlot ? `${sampleSlot.start_time.substring(0, 5)} - ${sampleSlot.end_time.substring(0, 5)}` : '';

        const timeCell = row.getCell(1);
        timeCell.value = `Jam ${periodNum}\n${timeLabel}`;
        timeCell.font = { bold: true, size: 8.5, color: { argb: 'FF334155' } };
        timeCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
        timeCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
        timeCell.border = darkBorderStyle;

        let maxWrappedLines = 2;
        let hasSubjectOrRoutine = false;
        let hasBreakSlot = false;

        DAYS.forEach((day, dayIdx) => {
          const cell = row.getCell(dayIdx + 2);
          const slot = clsSlots.find((s) => s.day.toLowerCase() === day && s.period_number === periodNum);

          if (slot && slot.is_break) {
            hasBreakSlot = true;
            cell.value = 'ISTIRAHAT';
            cell.font = { bold: true, size: 8.5, color: { argb: 'FF64748B' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
            cell.alignment = { horizontal: 'center', vertical: 'middle' };
          } else {
            const schedule = slot && matrix[cls.id] ? matrix[cls.id][slot.id] : null;

            if (schedule && schedule.status === 'published') {
              hasSubjectOrRoutine = true;
              if (schedule.custom_activity) {
                const textValue = `[Rutin]\n${schedule.custom_activity}`;
                cell.value = textValue;
                cell.font = { bold: true, size: 8.5, color: { argb: 'FF1E293B' } };
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEF08A' } };
                cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                maxWrappedLines = Math.max(maxWrappedLines, estimateWrappedLines(textValue));
              } else if (schedule.class_subject_teacher) {
                const cst = schedule.class_subject_teacher;
                const subjectName = cst.class_subject?.subject?.subject_name || '-';
                const teacherName = cst.teacher?.name || '-';
                const roomName = schedule.room?.room_name ? `\n(${schedule.room.room_name})` : '';
                const colorCode = cst.class_subject?.subject?.color_code || '#bfdbfe';

                const textValue = `${subjectName}\n${teacherName}${roomName}`;
                cell.value = textValue;
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: hexToArgb(colorCode) } };
                cell.font = { bold: true, size: 8.5, color: { argb: getContrastTextColor(colorCode) } };
                cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                maxWrappedLines = Math.max(maxWrappedLines, estimateWrappedLines(textValue));
              }
            } else {
              cell.value = '-';
              cell.font = { color: { argb: 'FFCBD5E1' }, size: 8.5 };
              cell.alignment = { horizontal: 'center', vertical: 'middle' };
            }
          }

          cell.border = darkBorderStyle;
        });

        row.height = hasBreakSlot && !hasSubjectOrRoutine
          ? 28
          : Math.max(58, maxWrappedLines * 14 + 14);
        currentRow++;
      });

      currentRow += 2;
    });
  });

  const safeYear = academicYearName.replace(/[^a-zA-Z0-9]/g, '_');
  await downloadWorkbook(workbook, filenameOverride || `Jadwal_Pelajaran_Resmi_${safeYear}.xlsx`);
}

/**
 * Ekspor Jadwal Resmi Per Guru ke Excel (.xlsx)
 */
export async function exportTeacherScheduleToExcel(params: ExportTeacherParams): Promise<void> {
  const { teacher, timeSlots, schedules, totalAssignedJp, academicYearName } = params;
  const workbook = new ExcelJS.Workbook();
  workbook.creator = 'Sistem Jadwal Pelajaran';
  workbook.created = new Date();

  const safeSheetName = (teacher.name || 'Jadwal Guru').replace(/[:\\/?*\[\]]/g, '').substring(0, 30);
  const worksheet = workbook.addWorksheet(safeSheetName || 'Jadwal Guru');
  setupSheetColumns(worksheet);

  let currentRow = renderMatrixHeader(
    worksheet,
    1,
    `JADWAL MENGAJAR GURU: ${teacher.name.toUpperCase()}`,
    `Tahun Ajaran: ${academicYearName} | Total Beban: ${totalAssignedJp} JP / Minggu`
  );

  const scheduleList: ScheduleItem[] = Array.isArray(schedules) ? schedules : Object.values(schedules || {});
  const grid = new Map<string, ScheduleItem[]>();
  const breakGrid = new Set<string>();
  const periodsSet = new Set<number>();
  const timeLabels = new Map<number, string>();

  timeSlots.forEach((slot) => {
    const day = slot.day.toLowerCase();
    periodsSet.add(slot.period_number);
    if (!timeLabels.has(slot.period_number)) {
      timeLabels.set(slot.period_number, `${slot.start_time.substring(0, 5)} - ${slot.end_time.substring(0, 5)}`);
    }
    if (slot.is_break) {
      breakGrid.add(`${day}_${slot.period_number}`);
    }
  });

  scheduleList.forEach((sched) => {
    if (!sched.time_slot) return;
    const day = sched.time_slot.day.toLowerCase();
    const period = sched.time_slot.period_number;
    periodsSet.add(period);
    timeLabels.set(period, `${sched.time_slot.start_time.substring(0, 5)} - ${sched.time_slot.end_time.substring(0, 5)}`);
    const key = `${day}_${period}`;
    if (!grid.has(key)) grid.set(key, []);
    grid.get(key)!.push(sched);
  });

  const periods = Array.from(periodsSet).sort((a, b) => a - b);

  periods.forEach((periodNum) => {
    const row = worksheet.getRow(currentRow);
    const timeLabel = timeLabels.get(periodNum) || '';

    const timeCell = row.getCell(1);
    timeCell.value = `Jam ${periodNum}\n${timeLabel}`;
    timeCell.font = { bold: true, size: 8.5, color: { argb: 'FF334155' } };
    timeCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
    timeCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
    timeCell.border = darkBorderStyle;

    let maxWrappedLines = 2;
    let hasItem = false;
    let hasBreak = false;

    DAYS.forEach((day, dayIdx) => {
      const cell = row.getCell(dayIdx + 2);
      const key = `${day}_${periodNum}`;
      const items = grid.get(key) || [];

      if (breakGrid.has(key) && items.length === 0) {
        hasBreak = true;
        cell.value = 'ISTIRAHAT';
        cell.font = { bold: true, size: 8.5, color: { argb: 'FF64748B' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
        cell.alignment = { horizontal: 'center', vertical: 'middle' };
      } else if (items.length > 0) {
        hasItem = true;
        const first = items[0];
        const subjectName = first.class_subject_teacher?.class_subject?.subject?.subject_name || first.custom_activity || '-';
        const colorCode = first.class_subject_teacher?.class_subject?.subject?.color_code || '#bfdbfe';
        const linesText = items.map((item) => {
          const sName = item.class_subject_teacher?.class_subject?.subject?.subject_name || item.custom_activity || '-';
          const cName = item.class?.class_name || '-';
          const rName = item.room?.room_name ? ` (${item.room.room_name})` : '';
          return `${sName}\nKelas: ${cName}${rName}`;
        });
        const textValue = linesText.join('\n---\n');

        cell.value = textValue;
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: hexToArgb(colorCode) } };
        cell.font = { bold: true, size: 8.5, color: { argb: getContrastTextColor(colorCode) } };
        cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
        maxWrappedLines = Math.max(maxWrappedLines, estimateWrappedLines(textValue));
      } else {
        cell.value = '-';
        cell.font = { color: { argb: 'FFCBD5E1' }, size: 8.5 };
        cell.alignment = { horizontal: 'center', vertical: 'middle' };
      }

      cell.border = darkBorderStyle;
    });

    row.height = hasBreak && !hasItem ? 28 : Math.max(58, maxWrappedLines * 14 + 14);
    currentRow++;
  });

  const safeYear = academicYearName.replace(/[^a-zA-Z0-9]/g, '_');
  const safeTeacher = teacher.name.replace(/[^a-zA-Z0-9]/g, '_');
  await downloadWorkbook(workbook, `Jadwal_Resmi_${safeYear}_Guru_${safeTeacher}.xlsx`);
}

/**
 * Ekspor Jadwal Resmi Per Ruangan ke Excel (.xlsx)
 */
export async function exportRoomScheduleToExcel(params: ExportRoomParams): Promise<void> {
  const { room, timeSlots, schedules, totalAssignedJp, academicYearName } = params;
  const workbook = new ExcelJS.Workbook();
  workbook.creator = 'Sistem Jadwal Pelajaran';
  workbook.created = new Date();

  const safeSheetName = (room.room_name || 'Jadwal Ruangan').replace(/[:\\/?*\[\]]/g, '').substring(0, 30);
  const worksheet = workbook.addWorksheet(safeSheetName || 'Jadwal Ruangan');
  setupSheetColumns(worksheet);

  let currentRow = renderMatrixHeader(
    worksheet,
    1,
    `JADWAL PENGGUNAAN RUANGAN: ${room.room_name.toUpperCase()} (${room.room_code})`,
    `Tahun Ajaran: ${academicYearName} | Mode: ${room.allow_multiclass ? 'Multi-Kelas' : 'Eksklusif (1 Kelas)'} | Total: ${totalAssignedJp} JP`
  );

  const grid = new Map<string, ScheduleItem[]>();
  const breakGrid = new Set<string>();
  const periodsSet = new Set<number>();
  const timeLabels = new Map<number, string>();

  timeSlots.forEach((slot) => {
    const day = slot.day.toLowerCase();
    periodsSet.add(slot.period_number);
    if (!timeLabels.has(slot.period_number)) {
      timeLabels.set(slot.period_number, `${slot.start_time.substring(0, 5)} - ${slot.end_time.substring(0, 5)}`);
    }
    if (slot.is_break) {
      breakGrid.add(`${day}_${slot.period_number}`);
    }
  });

  (schedules || []).forEach((sched) => {
    if (!sched.time_slot) return;
    const day = sched.time_slot.day.toLowerCase();
    const period = sched.time_slot.period_number;
    periodsSet.add(period);
    timeLabels.set(period, `${sched.time_slot.start_time.substring(0, 5)} - ${sched.time_slot.end_time.substring(0, 5)}`);
    const key = `${day}_${period}`;
    if (!grid.has(key)) grid.set(key, []);
    grid.get(key)!.push(sched);
  });

  const periods = Array.from(periodsSet).sort((a, b) => a - b);

  periods.forEach((periodNum) => {
    const row = worksheet.getRow(currentRow);
    const timeLabel = timeLabels.get(periodNum) || '';

    const timeCell = row.getCell(1);
    timeCell.value = `Jam ${periodNum}\n${timeLabel}`;
    timeCell.font = { bold: true, size: 8.5, color: { argb: 'FF334155' } };
    timeCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
    timeCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
    timeCell.border = darkBorderStyle;

    let maxWrappedLines = 2;
    let hasItem = false;
    let hasBreak = false;

    DAYS.forEach((day, dayIdx) => {
      const cell = row.getCell(dayIdx + 2);
      const key = `${day}_${periodNum}`;
      const items = grid.get(key) || [];

      if (breakGrid.has(key) && items.length === 0) {
        hasBreak = true;
        cell.value = 'ISTIRAHAT';
        cell.font = { bold: true, size: 8.5, color: { argb: 'FF64748B' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
        cell.alignment = { horizontal: 'center', vertical: 'middle' };
      } else if (items.length > 0) {
        hasItem = true;
        const first = items[0];
        const isFirstRoutine = Boolean(first.custom_activity);
        const colorCode = isFirstRoutine
          ? '#FEF08A'
          : (first.class_subject_teacher?.class_subject?.subject?.color_code || '#bfdbfe');

        const linesText = items.map((item) => {
          const cName = item.class?.class_name || '-';
          if (item.custom_activity) {
            return `${cName}\n[Rutin] ${item.custom_activity}`;
          }
          const sName = item.class_subject_teacher?.class_subject?.subject?.subject_name || '-';
          const tName = item.class_subject_teacher?.teacher?.name || '-';
          return `${cName}\n${sName}\n${tName}`;
        });
        const textValue = linesText.join('\n---\n');

        cell.value = textValue;
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: hexToArgb(colorCode) } };
        cell.font = { bold: true, size: 8.5, color: { argb: getContrastTextColor(colorCode) } };
        cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
        maxWrappedLines = Math.max(maxWrappedLines, estimateWrappedLines(textValue));
      } else {
        cell.value = '-';
        cell.font = { color: { argb: 'FFCBD5E1' }, size: 8.5 };
        cell.alignment = { horizontal: 'center', vertical: 'middle' };
      }

      cell.border = darkBorderStyle;
    });

    row.height = hasBreak && !hasItem ? 28 : Math.max(58, maxWrappedLines * 14 + 14);
    currentRow++;
  });

  const safeYear = academicYearName.replace(/[^a-zA-Z0-9]/g, '_');
  const safeRoom = room.room_name.replace(/[^a-zA-Z0-9]/g, '_');
  await downloadWorkbook(workbook, `Jadwal_Resmi_${safeYear}_Ruangan_${safeRoom}.xlsx`);
}