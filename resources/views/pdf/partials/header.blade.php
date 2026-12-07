@if ($setting->show_header)
    <div class="kop-header">
        @if (!empty($setting->institution_name))
            <div class="kop-institution">{{ $setting->institution_name }}</div>
        @endif
        @if (!empty($setting->school_name))
            <div class="kop-school">{{ $setting->school_name }}</div>
        @endif
        @if (!empty($setting->school_address))
            <div class="kop-address">{{ $setting->school_address }}</div>
        @endif
    </div>
@endif

<div class="doc-title-block">
    <div class="doc-title">{{ $setting->document_title ?: 'JADWAL PELAJARAN SEKOLAH RESMI' }}</div>
    <div class="doc-subtitle">
        TAHUN AJARAN {{ $academicYearLabel }}
        @if (!empty($subtitle))
            &bull; {{ $subtitle }}
        @endif
    </div>
</div>
