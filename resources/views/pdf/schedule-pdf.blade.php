<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $setting->document_title ?? 'Jadwal Pelajaran Sekolah Resmi' }}</title>
    <style>
        @page {
            margin: 6mm 9mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 8pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .page-section {
            page-break-after: always;
        }
        .page-section:last-child {
            page-break-after: auto;
        }
        .kop-header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 3px;
            margin-bottom: 4px;
        }
        .kop-institution {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #334155;
            letter-spacing: 0.4px;
        }
        .kop-school {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            margin: 1px 0;
        }
        .kop-address {
            font-size: 7pt;
            color: #475569;
        }
        .doc-title-block {
            text-align: center;
            margin-bottom: 4px;
        }
        .doc-title {
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
        }
        .doc-subtitle {
            font-size: 7.5pt;
            color: #334155;
            margin-top: 1px;
        }
        table.matrix-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 8px;
        }
        table.matrix-table th,
        table.matrix-table td {
            border: 1px solid #475569;
            padding: 2.5px 2px;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
            line-height: 1.12;
        }
        table.matrix-table th {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 4px 3px;
        }
        .col-time {
            width: 10.5%;
            background-color: #f1f5f9;
            color: #334155;
        }
        .time-period {
            font-weight: bold;
            font-size: 7.5pt;
        }
        .time-range {
            font-size: 6.5pt;
            color: #64748b;
        }
        .cell-subject {
            font-weight: bold;
            font-size: 7.2pt;
            line-height: 1.12;
        }
        .cell-sub {
            font-size: 6.6pt;
            line-height: 1.1;
            margin-top: 1px;
        }
        .cell-room {
            font-size: 6.2pt;
            line-height: 1.08;
            margin-top: 1px;
            opacity: 0.9;
        }
        .cell-empty {
            color: #cbd5e1;
            font-size: 7.5pt;
        }
        .cell-break {
            font-weight: bold;
            font-size: 6.8pt;
            color: #64748b;
            letter-spacing: 0.4px;
            padding: 1.5px 2px !important;
        }
        .cell-routine {
            font-weight: bold;
            font-size: 7pt;
            color: #1e293b;
        }
        /* Skala kepadatan otomatis untuk jadwal panjang (9-11 jam) */
        .density-compact .kop-school { font-size: 10pt; }
        .density-compact .doc-title { font-size: 9pt; }
        .density-compact table.matrix-table th { font-size: 7pt; padding: 3px 2px; }
        .density-compact table.matrix-table td { padding: 1.5px 2px; line-height: 1.06; }
        .density-compact .time-period { font-size: 6.8pt; }
        .density-compact .time-range { font-size: 6pt; }
        .density-compact .cell-subject { font-size: 6.4pt; line-height: 1.06; }
        .density-compact .cell-sub { font-size: 5.9pt; line-height: 1.05; }
        .density-compact .cell-room { font-size: 5.5pt; line-height: 1.04; }
        .density-compact .cell-break { font-size: 6pt; padding: 1px 2px !important; }
        .density-compact .sig-space { height: 22px; }
        .density-compact .signature-wrapper { margin-top: 12px; }

        /* Skala kepadatan ekstra untuk jadwal sangat panjang (>= 12 jam) */
        .density-ultra .kop-header { padding-bottom: 2px; margin-bottom: 2px; }
        .density-ultra .kop-institution { font-size: 7pt; }
        .density-ultra .kop-school { font-size: 9pt; }
        .density-ultra .kop-address { font-size: 6.5pt; }
        .density-ultra .doc-title-block { margin-bottom: 3px; }
        .density-ultra .doc-title { font-size: 8.5pt; }
        .density-ultra .doc-subtitle { font-size: 6.8pt; }
        .density-ultra table.matrix-table th { font-size: 6.5pt; padding: 2px; }
        .density-ultra table.matrix-table td { padding: 1px 1.5px; line-height: 1.02; }
        .density-ultra .time-period { font-size: 6.2pt; }
        .density-ultra .time-range { font-size: 5.5pt; }
        .density-ultra .cell-subject { font-size: 5.8pt; line-height: 1.02; }
        .density-ultra .cell-sub { font-size: 5.4pt; line-height: 1.02; margin-top: 0; }
        .density-ultra .cell-room { font-size: 5pt; line-height: 1.0; margin-top: 0; }
        .density-ultra .cell-break { font-size: 5.5pt; padding: 0.5px 1.5px !important; }
        .density-ultra .sig-space { height: 16px; }
        .density-ultra .signature-wrapper { margin-top: 8px; }
        .density-ultra .signature-table td { font-size: 7pt; }
        .multi-item {
            padding: 2px 3px;
            margin-bottom: 2px;
            border-radius: 2px;
        }
        .multi-item:last-child {
            margin-bottom: 0;
        }
        .legend-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 5px 8px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .legend-title {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 4px;
        }
        .legend-table {
            width: 100%;
            border-collapse: collapse;
        }
        .legend-table td {
            padding: 2px 6px 2px 0;
            font-size: 7.2pt;
            vertical-align: middle;
        }
        .legend-swatch {
            display: inline-block;
            width: 10px;
            height: 10px;
            border: 1px solid #475569;
            vertical-align: middle;
            margin-right: 4px;
        }
        .signature-wrapper {
            width: 100%;
            margin-top: 16px;
            page-break-inside: avoid;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .signature-table td {
            vertical-align: top;
            font-size: 7.8pt;
            color: #1e293b;
        }
        .sig-space {
            height: 32px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .sig-nip {
            font-size: 7.5pt;
            color: #475569;
        }
    </style>
</head>
<body>

@php
    $headerBg = $setting->header_bg_color ?: '#1E293B';
    $headerText = $setting->header_text_color ?: '#FFFFFF';
    $breakBg = $setting->break_bg_color ?: '#E2E8F0';
    $routineBg = $setting->routine_bg_color ?: '#FEF08A';
    $dayLabels = [
        'senin' => 'SENIN',
        'selasa' => 'SELASA',
        'rabu' => 'RABU',
        'kamis' => 'KAMIS',
        'jumat' => 'JUMAT',
        'sabtu' => 'SABTU',
    ];
@endphp

@if ($mode === 'master' || $mode === 'class')
    @forelse ($sections as $section)
        @php
            $cls = $section['class'];
            $pCount = count($section['periods']);
            $densityClass = $pCount >= 12 ? 'density-ultra' : ($pCount >= 9 ? 'density-compact' : '');
        @endphp
        <div class="page-section {{ $densityClass }}">
            @include('pdf.partials.header', [
                'setting' => $setting,
                'academicYearLabel' => $academicYearLabel,
                'subtitle' => 'KELAS: ' . strtoupper($cls->class_name),
            ])

            <table class="matrix-table">
                <thead>
                    <tr>
                        <th class="col-time" style="background-color: {{ $headerBg }}; color: {{ $headerText }};">JAM / WAKTU</th>
                        @foreach ($days as $day)
                            <th style="background-color: {{ $headerBg }}; color: {{ $headerText }};">{{ $dayLabels[$day] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($section['periods'] as $period)
                        <tr>
                            <td class="col-time">
                                <div class="time-period">Jam {{ $period }}</div>
                                @if (!empty($section['timeLabels'][$period]))
                                    <div class="time-range">{{ $section['timeLabels'][$period] }}</div>
                                @endif
                            </td>
                            @foreach ($days as $day)
                                @php
                                    $cell = $section['cells'][$day][$period] ?? ['type' => 'empty'];
                                @endphp
                                @if ($cell['type'] === 'break')
                                    <td class="cell-break" style="background-color: {{ $breakBg }};">ISTIRAHAT</td>
                                @elseif ($cell['type'] === 'routine')
                                    <td class="cell-routine" style="background-color: {{ $routineBg }};">
                                        [Rutin]<br>{{ $cell['activity'] }}
                                    </td>
                                @elseif ($cell['type'] === 'subject')
                                    @php
                                        $cellBg = $setting->use_subject_colors ? $cell['color_hex'] : '#FFFFFF';
                                        $cellText = $setting->use_subject_colors ? $cell['text_color'] : '#1E293B';
                                    @endphp
                                    <td style="background-color: {{ $cellBg }}; color: {{ $cellText }};">
                                        <div class="cell-subject">{{ $cell['subject_name'] }}</div>
                                        @if ($setting->show_teacher && !empty($cell['teacher_name']))
                                            <div class="cell-sub">{{ $cell['teacher_name'] }}</div>
                                        @endif
                                        @if ($setting->show_room && !empty($cell['room_name']))
                                            <div class="cell-room">({{ $cell['room_name'] }})</div>
                                        @endif
                                    </td>
                                @else
                                    <td class="cell-empty">-</td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding: 14px; color: #64748b;">Belum ada slot waktu untuk kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @include('pdf.partials.signatures', ['setting' => $setting, 'printDate' => $printDate])
        </div>
    @empty
        <div class="page-section">
            @include('pdf.partials.header', [
                'setting' => $setting,
                'academicYearLabel' => $academicYearLabel,
                'subtitle' => 'Semua Kelas',
            ])
            <p style="text-align: center; color: #64748b; padding: 24px;">Tidak ada data kelas aktif ditemukan.</p>
        </div>
    @endforelse
@elseif ($mode === 'teacher')
    @php
        $pCount = count($periods);
        $densityClass = $pCount >= 12 ? 'density-ultra' : ($pCount >= 9 ? 'density-compact' : '');
    @endphp
    <div class="page-section {{ $densityClass }}">
        @include('pdf.partials.header', [
            'setting' => $setting,
            'academicYearLabel' => $academicYearLabel,
            'subtitle' => 'GURU PENGAMPU: ' . strtoupper($teacher->name) . ' (' . $totalAssignedJp . ' JP)',
        ])

        <table class="matrix-table">
            <thead>
                <tr>
                    <th class="col-time" style="background-color: {{ $headerBg }}; color: {{ $headerText }};">JAM / WAKTU</th>
                    @foreach ($days as $day)
                        <th style="background-color: {{ $headerBg }}; color: {{ $headerText }};">{{ $dayLabels[$day] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($periods as $period)
                    <tr>
                        <td class="col-time">
                            <div class="time-period">Jam {{ $period }}</div>
                            @if (!empty($timeLabels[$period]))
                                <div class="time-range">{{ $timeLabels[$period] }}</div>
                            @endif
                        </td>
                        @foreach ($days as $day)
                            @php
                                $items = $grid[$day][$period] ?? [];
                                $isBreak = !empty($breakGrid[$day][$period]) && count($items) === 0;
                            @endphp
                            @if ($isBreak)
                                <td class="cell-break" style="background-color: {{ $breakBg }};">ISTIRAHAT</td>
                            @elseif (count($items) === 0)
                                <td class="cell-empty">-</td>
                            @elseif (count($items) === 1)
                                @php
                                    $item = $items[0];
                                    $cellBg = $setting->use_subject_colors ? $item['color_hex'] : '#FFFFFF';
                                    $cellText = $setting->use_subject_colors ? $item['text_color'] : '#1E293B';
                                @endphp
                                <td style="background-color: {{ $cellBg }}; color: {{ $cellText }};">
                                    <div class="cell-subject">{{ $item['subject_name'] }}</div>
                                    <div class="cell-sub">Kelas: {{ $item['class_name'] }}</div>
                                    @if ($setting->show_room && !empty($item['room_name']))
                                        <div class="cell-room">({{ $item['room_name'] }})</div>
                                    @endif
                                </td>
                            @else
                                <td style="padding: 2px;">
                                    @foreach ($items as $item)
                                        @php
                                            $cellBg = $setting->use_subject_colors ? $item['color_hex'] : '#F8FAFC';
                                            $cellText = $setting->use_subject_colors ? $item['text_color'] : '#1E293B';
                                        @endphp
                                        <div class="multi-item" style="background-color: {{ $cellBg }}; color: {{ $cellText }}; border: 1px solid #cbd5e1;">
                                            <div class="cell-subject">{{ $item['subject_name'] }}</div>
                                            <div class="cell-sub">Kelas: {{ $item['class_name'] }}</div>
                                            @if ($setting->show_room && !empty($item['room_name']))
                                                <div class="cell-room">({{ $item['room_name'] }})</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                            @endif
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 14px; color: #64748b;">Belum ada jadwal mengajar untuk guru ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @include('pdf.partials.signatures', ['setting' => $setting, 'printDate' => $printDate])
    </div>
@elseif ($mode === 'room')
    @php
        $pCount = count($periods);
        $densityClass = $pCount >= 12 ? 'density-ultra' : ($pCount >= 9 ? 'density-compact' : '');
    @endphp
    <div class="page-section {{ $densityClass }}">
        @include('pdf.partials.header', [
            'setting' => $setting,
            'academicYearLabel' => $academicYearLabel,
            'subtitle' => 'RUANGAN: ' . strtoupper($room->room_name) . ' (' . $room->room_code . ') - ' . $totalAssignedJp . ' JP',
        ])

        <table class="matrix-table">
            <thead>
                <tr>
                    <th class="col-time" style="background-color: {{ $headerBg }}; color: {{ $headerText }};">JAM / WAKTU</th>
                    @foreach ($days as $day)
                        <th style="background-color: {{ $headerBg }}; color: {{ $headerText }};">{{ $dayLabels[$day] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($periods as $period)
                    <tr>
                        <td class="col-time">
                            <div class="time-period">Jam {{ $period }}</div>
                            @if (!empty($timeLabels[$period]))
                                <div class="time-range">{{ $timeLabels[$period] }}</div>
                            @endif
                        </td>
                        @foreach ($days as $day)
                            @php
                                $items = $grid[$day][$period] ?? [];
                                $isBreak = !empty($breakGrid[$day][$period]) && count($items) === 0;
                            @endphp
                            @if ($isBreak)
                                <td class="cell-break" style="background-color: {{ $breakBg }};">ISTIRAHAT</td>
                            @elseif (count($items) === 0)
                                <td class="cell-empty">-</td>
                            @elseif (count($items) === 1)
                                @php
                                    $item = $items[0];
                                    $cellBg = $item['is_routine']
                                        ? $routineBg
                                        : ($setting->use_subject_colors ? $item['color_hex'] : '#FFFFFF');
                                    $cellText = $item['is_routine']
                                        ? '#1E293B'
                                        : ($setting->use_subject_colors ? $item['text_color'] : '#1E293B');
                                @endphp
                                <td style="background-color: {{ $cellBg }}; color: {{ $cellText }};">
                                    <div class="cell-subject">{{ $item['class_name'] }}</div>
                                    <div class="cell-sub">{{ $item['subject_name'] }}</div>
                                    @if ($setting->show_teacher && !$item['is_routine'] && !empty($item['teacher_name']))
                                        <div class="cell-room">{{ $item['teacher_name'] }}</div>
                                    @endif
                                </td>
                            @else
                                <td style="padding: 2px;">
                                    @foreach ($items as $item)
                                        @php
                                            $cellBg = $item['is_routine']
                                                ? $routineBg
                                                : ($setting->use_subject_colors ? $item['color_hex'] : '#F8FAFC');
                                            $cellText = $item['is_routine']
                                                ? '#1E293B'
                                                : ($setting->use_subject_colors ? $item['text_color'] : '#1E293B');
                                        @endphp
                                        <div class="multi-item" style="background-color: {{ $cellBg }}; color: {{ $cellText }}; border: 1px solid #cbd5e1;">
                                            <div class="cell-subject">{{ $item['class_name'] }} - {{ $item['subject_name'] }}</div>
                                            @if ($setting->show_teacher && !$item['is_routine'] && !empty($item['teacher_name']))
                                                <div class="cell-room">{{ $item['teacher_name'] }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                            @endif
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 14px; color: #64748b;">Belum ada jadwal penggunaan ruangan ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @include('pdf.partials.signatures', ['setting' => $setting, 'printDate' => $printDate])
    </div>
@endif

</body>
</html>
