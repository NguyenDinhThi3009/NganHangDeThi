<table class="luoi">
    <thead><tr><th class="giua" style="width:36px;">Câu</th><th>Nội dung câu hỏi</th><th class="giua" style="width:60px;">Đáp án</th><th class="giua" style="width:50px;">Điểm</th><th style="width:100px;">Ghi chú</th></tr></thead>
    <tbody>
        @foreach ($cau as $c)
            <tr>
                <td class="giua">{{ $c['stt'] }}</td>
                <td>{!! nl2br(e($c['noi_dung'])) !!}</td>
                <td class="giua"><strong>{{ $c['dap_an_dung'] }}</strong></td>
                <td class="giua">{{ $c['diem'] }}</td>
                <td></td>
            </tr>
        @endforeach
    </tbody>
</table>
