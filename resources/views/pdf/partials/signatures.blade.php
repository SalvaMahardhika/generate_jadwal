@php
    $hasLeft = (bool) $setting->left_signature_enabled;
    $hasRight = (bool) $setting->right_signature_enabled;
    $dateLine = '';
    if ($setting->show_print_date) {
        $city = trim((string) ($setting->signature_city ?? ''));
        $dateLine = $city !== '' ? "{$city}, {$printDate}" : $printDate;
    }
@endphp

@if ($hasLeft || $hasRight)
    <div class="signature-wrapper">
        <table class="signature-table">
            <tr>
                @if ($hasLeft && $hasRight)
                    <td style="width: 35%; text-align: center;">
                        <div>&nbsp;</div>
                        <div>{!! nl2br(e($setting->left_signature_title ?: 'Mengetahui,')) !!}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $setting->left_signature_name ?: '........................................' }}</div>
                        @if (!empty($setting->left_signature_nip))
                            <div class="sig-nip">NIP. {{ $setting->left_signature_nip }}</div>
                        @endif
                    </td>
                    <td style="width: 30%;"></td>
                    <td style="width: 35%; text-align: center;">
                        <div>{{ $dateLine !== '' ? $dateLine : "\u{00A0}" }}</div>
                        <div>{!! nl2br(e($setting->right_signature_title ?: 'Menyetujui,')) !!}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $setting->right_signature_name ?: '........................................' }}</div>
                        @if (!empty($setting->right_signature_nip))
                            <div class="sig-nip">NIP. {{ $setting->right_signature_nip }}</div>
                        @endif
                    </td>
                @elseif ($hasLeft)
                    <td style="width: 35%; text-align: center;">
                        <div>{{ $dateLine !== '' ? $dateLine : "\u{00A0}" }}</div>
                        <div>{!! nl2br(e($setting->left_signature_title ?: 'Mengetahui,')) !!}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $setting->left_signature_name ?: '........................................' }}</div>
                        @if (!empty($setting->left_signature_nip))
                            <div class="sig-nip">NIP. {{ $setting->left_signature_nip }}</div>
                        @endif
                    </td>
                    <td style="width: 65%;"></td>
                @elseif ($hasRight)
                    <td style="width: 65%;"></td>
                    <td style="width: 35%; text-align: center;">
                        <div>{{ $dateLine !== '' ? $dateLine : "\u{00A0}" }}</div>
                        <div>{!! nl2br(e($setting->right_signature_title ?: 'Menyetujui,')) !!}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $setting->right_signature_name ?: '........................................' }}</div>
                        @if (!empty($setting->right_signature_nip))
                            <div class="sig-nip">NIP. {{ $setting->right_signature_nip }}</div>
                        @endif
                    </td>
                @endif
            </tr>
        </table>
    </div>
@elseif ($dateLine !== '')
    <div class="signature-wrapper" style="text-align: right; font-size: 7.5pt; color: #64748b;">
        Dicetak: {{ $dateLine }}
    </div>
@endif
