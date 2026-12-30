<div class="cau deu"><strong>Câu {{ $c['stt'] }}</strong> <em>({{ $c['diem'] }} điểm).</em> {!! nl2br(e($c['noi_dung'])) !!}</div>
<table class="luoi" style="margin-top:4pt;">
    <thead><tr><th style="width:36px;">Ý</th><th>Nội dung đáp án</th><th style="width:60px;">Điểm</th></tr></thead>
    <tbody>
        @foreach ($c['cac_y'] as $i => $y)
            <tr><td class="giua">{{ $i + 1 }}</td><td>{{ $y['noi_dung'] }}</td><td class="giua">{{ $y['diem'] }}</td></tr>
        @endforeach
        <tr><td></td><td class="phai"><strong>Cộng</strong></td><td class="giua"><strong>{{ $c['diem'] }}</strong></td></tr>
    </tbody>
</table>
