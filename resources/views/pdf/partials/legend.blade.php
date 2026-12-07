<div class="legend-box">
    <div class="legend-title">{{ $title }}</div>
    <table class="legend-table">
        @foreach (array_chunk($legend, 3) as $rowItems)
            <tr>
                @foreach ($rowItems as $item)
                    <td style="width: 33.33%;">
                        @if ($setting->use_subject_colors)
                            <span class="legend-swatch" style="background-color: {{ $item['color_hex'] }};"></span>
                        @endif
                        <strong>{{ $item['subject_name'] }}</strong>
                        <span style="color: #475569;">&mdash; {{ $item['sub_label'] }} ({{ $item['jp'] }} JP)</span>
                    </td>
                @endforeach
                @for ($i = count($rowItems); $i < 3; $i++)
                    <td style="width: 33.33%;"></td>
                @endfor
            </tr>
        @endforeach
    </table>
</div>
