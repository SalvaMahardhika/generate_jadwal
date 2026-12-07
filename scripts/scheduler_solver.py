#!/usr/bin/env python3
"""
Google OR-Tools CP-SAT Scheduler Solver
Menerima payload JSON penjadwalan sekolah dan memformulasikannya sebagai Constraint Programming (CP-SAT)
untuk menghasilkan jadwal optimal bebas bentrok (guru, ruangan, dan kelas).
"""

import sys
import json
import argparse
import time
from typing import Dict, List, Any, Tuple
from ortools.sat.python import cp_model


def parse_time_to_minutes(time_str: str) -> int:
    """Mengubah format 'HH:MM:SS' atau 'HH:MM' ke total menit sejak 00:00."""
    if not time_str:
        return 0
    parts = time_str.split(':')
    hours = int(parts[0])
    minutes = int(parts[1]) if len(parts) > 1 else 0
    return hours * 60 + minutes


def intervals_overlap(start1: int, end1: int, start2: int, end2: int) -> bool:
    """Memeriksa apakah dua interval waktu bertabrakan/beririsan."""
    return max(start1, start2) < min(end1, end2)


def solve_schedule(data: Dict[str, Any]) -> Dict[str, Any]:
    start_solve_wall_time = time.time()

    classes = {c['id']: c for c in data.get('classes', [])}
    time_slots = {s['id']: s for s in data.get('time_slots', [])}
    rooms = {r['id']: r for r in data.get('rooms', [])}
    blocks = data.get('blocks', [])
    locked_schedules = data.get('locked_schedules', [])
    options = data.get('options', {})

    max_time_seconds = float(options.get('max_time_seconds', 30.0))
    num_workers = int(options.get('num_workers', 8))
    max_period_number = options.get('max_period_number')
    allow_saturday = bool(options.get('allow_saturday', True))

    # 1. Kelompokkan slot waktu berdasarkan (profile_id, day) dan urutkan berdasarkan period_number
    slots_by_profile_day: Dict[Tuple[int, str], List[Dict[str, Any]]] = {}
    for slot_id, s in time_slots.items():
        if s.get('is_break'):
            continue
        if max_period_number and s.get('period_number', 0) > max_period_number:
            continue
        key = (s['time_slot_profile_id'], s['day'].lower())
        slots_by_profile_day.setdefault(key, []).append(s)

    for key in slots_by_profile_day:
        slots_by_profile_day[key].sort(key=lambda x: x.get('period_number', 0))

    # 2. Identifikasi slot yang terkunci per kelas, guru, dan ruangan
    locked_slots_by_class: Dict[int, set] = {}
    locked_teacher_intervals: List[Dict[str, Any]] = []
    locked_room_intervals: List[Dict[str, Any]] = []

    for lk in locked_schedules:
        c_id = lk.get('class_id')
        slot_id = lk.get('time_slot_id')
        slot = time_slots.get(slot_id)
        if not slot:
            continue

        day = slot['day'].lower()
        s_min = parse_time_to_minutes(slot.get('start_time', ''))
        e_min = parse_time_to_minutes(slot.get('end_time', ''))

        if c_id:
            locked_slots_by_class.setdefault(c_id, set()).add(slot_id)

        t_id = lk.get('teacher_id')
        if t_id:
            locked_teacher_intervals.append({
                'teacher_id': t_id,
                'day': day,
                'start_min': s_min,
                'end_min': e_min,
            })

        r_id = lk.get('room_id')
        if r_id:
            room = rooms.get(r_id)
            if room and not room.get('allow_multiclass', False):
                locked_room_intervals.append({
                    'room_id': r_id,
                    'day': day,
                    'start_min': s_min,
                    'end_min': e_min,
                })

    # 3. Bangun kandidat penempatan (placement) untuk setiap block
    model = cp_model.CpModel()

    block_placements: Dict[int, List[Dict[str, Any]]] = {}
    var_x: Dict[Tuple[int, int], cp_model.IntVar] = {}
    var_unplaced: Dict[int, cp_model.IntVar] = {}

    placement_id_counter = 0

    for b_idx, b in enumerate(blocks):
        b_id = b.get('id', b_idx)
        class_id = b['class_id']
        size = b['size']
        cls = classes.get(class_id)
        if not cls:
            continue

        profile_id = cls.get('time_slot_profile_id')
        locked_slots = locked_slots_by_class.get(class_id, set())

        # Cek apakah kelas memiliki kegiatan statik/terkunci pada hari Sabtu
        has_static_on_saturday = any(
            time_slots.get(s_id, {}).get('day', '').lower() == 'sabtu'
            for s_id in locked_slots
        )

        teacher_id = b.get('teacher_id')
        room_id = b.get('room_id')
        is_exclusive_room = False
        if room_id:
            room = rooms.get(room_id)
            if room and not room.get('allow_multiclass', False):
                is_exclusive_room = True

        valid_placements = []

        # Cari window slot berturutan sepanjang 'size'
        for (p_id, day), day_slots in slots_by_profile_day.items():
            if p_id != profile_id:
                continue

            # Jika hari Sabtu tidak diizinkan atau kelas memiliki kegiatan statis pada hari Sabtu, lewati
            if day == 'sabtu' and (not allow_saturday or has_static_on_saturday):
                continue

            n = len(day_slots)
            if n < size:
                continue

            for i in range(n - size + 1):
                candidate_slots = day_slots[i : i + size]

                # Periksa apakah period_number berurutan tanpa jeda
                is_consecutive = True
                for k in range(size - 1):
                    if candidate_slots[k + 1]['period_number'] != candidate_slots[k]['period_number'] + 1:
                        is_consecutive = False
                        break
                if not is_consecutive:
                    continue

                # Periksa apakah ada slot yang terkunci untuk kelas ini
                if any(s['id'] in locked_slots for s in candidate_slots):
                    continue

                p_start_min = parse_time_to_minutes(candidate_slots[0].get('start_time', ''))
                p_end_min = parse_time_to_minutes(candidate_slots[-1].get('end_time', ''))

                # Periksa bentrok dengan slot terkunci guru
                if teacher_id:
                    has_locked_teacher_clash = any(
                        lk['teacher_id'] == teacher_id
                        and lk['day'] == day
                        and intervals_overlap(p_start_min, p_end_min, lk['start_min'], lk['end_min'])
                        for lk in locked_teacher_intervals
                    )
                    if has_locked_teacher_clash:
                        continue

                # Periksa bentrok dengan slot terkunci ruangan eksklusif
                if is_exclusive_room and room_id:
                    has_locked_room_clash = any(
                        lk['room_id'] == room_id
                        and lk['day'] == day
                        and intervals_overlap(p_start_min, p_end_min, lk['start_min'], lk['end_min'])
                        for lk in locked_room_intervals
                    )
                    if has_locked_room_clash:
                        continue

                # Kandidat placement valid
                placement_info = {
                    'p_idx': placement_id_counter,
                    'day': day,
                    'slots': candidate_slots,
                    'start_min': p_start_min,
                    'end_min': p_end_min,
                    'first_period': candidate_slots[0]['period_number'],
                }
                placement_id_counter += 1
                valid_placements.append(placement_info)

        block_placements[b_id] = valid_placements

        # Variabel unplaced (1 jika block tidak berhasil diletakkan)
        u_var = model.NewBoolVar(f"unplaced_b_{b_id}")
        var_unplaced[b_id] = u_var

        # Variabel Boolean x[b_id, p_idx] = 1 jika block diletakkan di placement tersebut
        p_vars = []
        for p in valid_placements:
            x_var = model.NewBoolVar(f"x_b{b_id}_p{p['p_idx']}")
            var_x[(b_id, p['p_idx'])] = x_var
            p_vars.append(x_var)

        # Constraint 1: Block diletakkan tepat satu kali ATAU dinyatakan unplaced
        model.Add(sum(p_vars) + u_var == 1)

    # 4. Constraint 2: Tidak ada tabrakan kelas pada slot yang sama
    # Untuk setiap kelas dan setiap slot_id kelas tersebut, maksimal 1 block yang menempati
    class_slot_placements: Dict[Tuple[int, int], List[cp_model.IntVar]] = {}
    for b in blocks:
        b_id = b['id']
        c_id = b['class_id']
        for p in block_placements.get(b_id, []):
            x_var = var_x[(b_id, p['p_idx'])]
            for s in p['slots']:
                class_slot_placements.setdefault((c_id, s['id']), []).append(x_var)

    for (c_id, slot_id), x_list in class_slot_placements.items():
        if len(x_list) > 1:
            model.Add(sum(x_list) <= 1)

    # 4B. Constraint Anti-Jadwal Bolong (No Internal Gaps between classes)
    # Variabel keterisian slot per kelas: occ[(c_id, slot_id)] = 1 jika slot terisi/terkunci
    var_occ: Dict[Tuple[int, int], Any] = {}
    for c_id, cls in classes.items():
        profile_id = cls.get('time_slot_profile_id')
        locked_slots = locked_slots_by_class.get(c_id, set())

        for (p_id, day), day_slots in slots_by_profile_day.items():
            if p_id != profile_id:
                continue

            for s in day_slots:
                s_id = s['id']
                if s_id in locked_slots:
                    var_occ[(c_id, s_id)] = 1
                else:
                    x_list = class_slot_placements.get((c_id, s_id), [])
                    if not x_list:
                        var_occ[(c_id, s_id)] = 0
                    elif len(x_list) == 1:
                        var_occ[(c_id, s_id)] = x_list[0]
                    else:
                        occ_var = model.NewBoolVar(f"occ_c{c_id}_s{s_id}")
                        model.Add(occ_var == sum(x_list))
                        var_occ[(c_id, s_id)] = occ_var

    # Jika slot s_i terisi dan slot s_k terisi (i < k) pada hari yang sama,
    # maka seluruh slot s_j di antaranya (i < j < k) WAJIB terisi.
    # Formulasi linear: occ(s_i) + occ(s_k) - occ(s_j) <= 1
    for c_id, cls in classes.items():
        profile_id = cls.get('time_slot_profile_id')
        for (p_id, day), day_slots in slots_by_profile_day.items():
            if p_id != profile_id:
                continue

            m = len(day_slots)
            if m < 3:
                continue

            for i in range(m - 2):
                s_i = day_slots[i]['id']
                occ_i = var_occ[(c_id, s_i)]

                for k in range(i + 2, m):
                    s_k = day_slots[k]['id']
                    occ_k = var_occ[(c_id, s_k)]

                    for j in range(i + 1, k):
                        s_j = day_slots[j]['id']
                        occ_j = var_occ[(c_id, s_j)]

                        model.Add(occ_i + occ_k - occ_j <= 1)

    # 5. Constraint 3: Tidak ada tabrakan guru pada waktu yang sama
    # Kelompokkan placement per guru dan per hari, lalu cegah overlap waktu (kecuali mapel bersama / joint subject)
    teacher_day_placements: Dict[Tuple[int, str], List[Tuple[Dict[str, Any], Dict[str, Any], cp_model.IntVar]]] = {}
    for b in blocks:
        t_id = b.get('teacher_id')
        if not t_id:
            continue
        b_id = b['id']
        for p in block_placements.get(b_id, []):
            x_var = var_x[(b_id, p['p_idx'])]
            teacher_day_placements.setdefault((t_id, p['day']), []).append((b, p, x_var))

    for (t_id, day), items in teacher_day_placements.items():
        n_items = len(items)
        if n_items <= 1:
            continue

        for i in range(n_items):
            b1, p1, x1 = items[i]
            for j in range(i + 1, n_items):
                b2, p2, x2 = items[j]

                # Jika kelasnya sama, constraint kelas sudah menangani
                if b1['class_id'] == b2['class_id']:
                    continue

                # Jika ini adalah mapel bersama (joint subject) pada mapel yang sama
                if (b1.get('is_joint_subject') and b2.get('is_joint_subject')
                        and b1.get('class_subject_id') == b2.get('class_subject_id')):
                    # Mapel bersama diizinkan mengajar bersama jika slot waktunya persis sama
                    # Namun jika waktunya overlap parsial (tidak sama persis), dilarang
                    if p1['start_min'] == p2['start_min'] and p1['end_min'] == p2['end_min']:
                        continue

                # Jika waktu bertabrakan, tidak boleh aktif bersamaan
                if intervals_overlap(p1['start_min'], p1['end_min'], p2['start_min'], p2['end_min']):
                    model.Add(x1 + x2 <= 1)

    # 6. Constraint 4: Tidak ada tabrakan pada ruangan eksklusif (allow_multiclass = false)
    room_day_placements: Dict[Tuple[int, str], List[Tuple[Dict[str, Any], Dict[str, Any], cp_model.IntVar]]] = {}
    for b in blocks:
        r_id = b.get('room_id')
        if not r_id:
            continue
        room = rooms.get(r_id)
        if not room or room.get('allow_multiclass', False):
            continue

        b_id = b['id']
        for p in block_placements.get(b_id, []):
            x_var = var_x[(b_id, p['p_idx'])]
            room_day_placements.setdefault((r_id, p['day']), []).append((b, p, x_var))

    for (r_id, day), items in room_day_placements.items():
        n_items = len(items)
        if n_items <= 1:
            continue

        for i in range(n_items):
            b1, p1, x1 = items[i]
            for j in range(i + 1, n_items):
                b2, p2, x2 = items[j]
                if intervals_overlap(p1['start_min'], p1['end_min'], p2['start_min'], p2['end_min']):
                    model.Add(x1 + x2 <= 1)

    # 7. Constraint 5: Maksimal JP per hari untuk mapel yang sama dalam satu kelas
    class_subj_day_placements: Dict[Tuple[int, int, str], List[Tuple[int, cp_model.IntVar]]] = {}
    for b in blocks:
        c_id = b['class_id']
        cs_id = b.get('class_subject_id')
        if not cs_id:
            continue
        b_id = b['id']
        size = b['size']
        for p in block_placements.get(b_id, []):
            x_var = var_x[(b_id, p['p_idx'])]
            class_subj_day_placements.setdefault((c_id, cs_id, p['day']), []).append((size, x_var))

    for (c_id, cs_id, day), size_vars in class_subj_day_placements.items():
        # Cari max_jp_per_day untuk mapel ini
        sample_b = next((b for b in blocks if b['class_id'] == c_id and b.get('class_subject_id') == cs_id), None)
        max_jp = sample_b.get('max_jp_per_day') if sample_b else None
        if max_jp and max_jp > 0:
            total_jp_expr = sum(size * var for size, var in size_vars)
            model.Add(total_jp_expr <= max_jp)

    # 8. Constraint 6: Sinkronisasi Mapel Bersama (Joint Subjects)
    # Jika dua kelas mengambil mapel bersama dari guru yang sama, mereka harus dijadwalkan pada waktu yang sama
    joint_subject_groups: Dict[Tuple[int, int], List[Dict[str, Any]]] = {}
    for b in blocks:
        if b.get('is_joint_subject') and b.get('class_subject_id'):
            key = (b['teacher_id'], b['class_subject_id'])
            joint_subject_groups.setdefault(key, []).append(b)

    for key, joint_blocks in joint_subject_groups.items():
        if len(joint_blocks) > 1:
            base_b = joint_blocks[0]
            for other_b in joint_blocks[1:]:
                # Jika ukuran blok sama, pastikan pilihan penempatan identik waktu
                if base_b['size'] == other_b['size']:
                    # Pasangkan penempatan yang memiliki waktu (day, start_min, end_min) identik
                    base_p_map = {
                        (p['day'], p['start_min'], p['end_min']): var_x[(base_b['id'], p['p_idx'])]
                        for p in block_placements.get(base_b['id'], [])
                    }
                    for other_p in block_placements.get(other_b['id'], []):
                        k = (other_p['day'], other_p['start_min'], other_p['end_min'])
                        if k in base_p_map:
                            model.Add(var_x[(other_b['id'], other_p['p_idx'])] == base_p_map[k])

    # 9. FUNGSI OBJEKTIF (OPTIMASI)
    objective_terms = []

    for b in blocks:
        b_id = b['id']
        size = b['size']
        is_priority = b.get('is_priority', False)
        is_pjok = b.get('is_pjok', False)

        # Penalti masif jika blok unplaced (-100.000 x size)
        objective_terms.append(-100000 * size * var_unplaced[b_id])

        for p in block_placements.get(b_id, []):
            x_var = var_x[(b_id, p['p_idx'])]
            first_period = p['first_period']

            # Aturan Pedagogis: Hadiah jika mapel prioritas ditempatkan di jam pagi (<= 4)
            if is_priority:
                if first_period <= 2:
                    objective_terms.append(80 * size * x_var)
                elif first_period <= 4:
                    objective_terms.append(40 * size * x_var)
                else:
                    objective_terms.append(-20 * size * x_var)  # Penalti ringan jika terpaksa siang

            # PJOK / Olahraga: Sangat disukai pagi-pagi sekali saat belum terik
            if is_pjok:
                if first_period <= 2:
                    objective_terms.append(150 * size * x_var)
                elif first_period <= 3:
                    objective_terms.append(60 * size * x_var)
                else:
                    objective_terms.append(-60 * size * x_var)

            # Compactness bonus: Sedikit reward untuk jam belajar standar (jam 1-6) daripada jam terlalu sore
            if first_period <= 6:
                objective_terms.append(5 * x_var)

    model.Maximize(sum(objective_terms))

    # 10. JALANKAN SOLVER CP-SAT
    solver = cp_model.CpSolver()
    solver.parameters.max_time_in_seconds = max_time_seconds
    solver.parameters.num_search_workers = num_workers

    status = solver.Solve(model)
    solve_duration = time.time() - start_solve_wall_time

    status_name = solver.StatusName(status)

    placed_items = []
    unplaced_blocks_out = []

    if status in (cp_model.OPTIMAL, cp_model.FEASIBLE):
        for b in blocks:
            b_id = b['id']
            if solver.Value(var_unplaced[b_id]) == 1:
                unplaced_blocks_out.append(b)
                continue

            for p in block_placements.get(b_id, []):
                if solver.Value(var_x[(b_id, p['p_idx'])]) == 1:
                    for s in p['slots']:
                        placed_items.append({
                            'class_id': b['class_id'],
                            'time_slot_id': s['id'],
                            'class_subject_teacher_id': b['class_subject_teacher_id'],
                            'room_id': b.get('room_id'),
                        })
                    break

        return {
            'status': 'SUCCESS' if status == cp_model.OPTIMAL else 'FEASIBLE',
            'solver_status': status_name,
            'solve_time': round(solve_duration, 3),
            'objective_value': solver.ObjectiveValue(),
            'placed_count': len(placed_items),
            'unplaced_count': len(unplaced_blocks_out),
            'placed': placed_items,
            'unplaced_blocks': unplaced_blocks_out,
            'message': f"Jadwal berhasil di-generate secara optimal menggunakan Google OR-Tools CP-SAT ({status_name}) dalam {round(solve_duration, 2)}s."
        }
    else:
        return {
            'status': 'FAILED',
            'solver_status': status_name,
            'solve_time': round(solve_duration, 3),
            'placed_count': 0,
            'unplaced_count': len(blocks),
            'placed': [],
            'unplaced_blocks': blocks,
            'message': f"Google OR-Tools CP-SAT tidak dapat menemukan solusi yang valid (Status: {status_name}). Periksa batasan jam guru atau ruangan."
        }


def main():
    parser = argparse.ArgumentParser(description="Google OR-Tools CP-SAT Timetable Solver")
    parser.add_argument('--input', type=str, help="Path ke file JSON input")
    parser.add_argument('--output', type=str, help="Path ke file JSON output")
    args = parser.parse_args()

    if args.input:
        with open(args.input, 'r', encoding='utf-8') as f:
            data = json.load(f)
    else:
        data = json.load(sys.stdin)

    result = solve_schedule(data)

    if args.output:
        with open(args.output, 'w', encoding='utf-8') as f:
            json.dump(result, f, indent=2)
    else:
        print(json.dumps(result, indent=2))


if __name__ == '__main__':
    main()
