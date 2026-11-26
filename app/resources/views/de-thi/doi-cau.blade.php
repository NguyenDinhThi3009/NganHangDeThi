@extends('layouts.app')

@section('tieu_de', 'Thay câu hỏi - Ngân hàng đề thi')

@section('noi_dung')
    <p><a href="{{ route('de-thi.sua', $deThi->maDeThi) }}">&larr; Quay lại sửa đề</a></p>
    <div class="the">
        <h2>Thay câu {{ $dong->thuTuCau }}</h2>
        <div class="ghi-chu">Câu hiện tại #{{ $cu->maCauHoi }} · {{ $cu->clo?->kyHieu }} · {{ \App\Support\MucDoBloom::sangNhan($cu->mucDoBloom) }} · {{ $cu->doKho }}</div>
        <div style="margin:8px 0 16px; line-height:1.5;">{{ $cu->noiDungCauHoi }}</div>

        @if ($ungViens->isEmpty())
            <div class="canh-bao">Ngân hàng chưa có câu đã duyệt nào khác cùng học phần, CLO, mức Bloom và độ khó để thay.</div>
        @else
            <form method="POST" action="{{ route('de-thi.doi-cau.luu', [$deThi->maDeThi, $dong->maDeThiCauHoi]) }}">
                @csrf
                <table>
                    <thead><tr><th style="width:40px;"></th><th>Câu hỏi thay thế</th></tr></thead>
                    <tbody>
                        @foreach ($ungViens as $c)
                            <tr>
                                <td><input type="radio" name="cau_moi" value="{{ $c->maCauHoi }}" id="c{{ $c->maCauHoi }}" required></td>
                                <td><label for="c{{ $c->maCauHoi }}" style="font-weight:normal; margin:0;">
                                    <span class="ghi-chu">#{{ $c->maCauHoi }}</span> {{ $c->noiDungCauHoi }}
                                    @if ($c->loaiCauHoi === 'Trắc nghiệm')
                                        @foreach ($c->dapAnTracNghiems->sortBy('thuTu')->values() as $i => $pa)
                                            <div style="margin-left:16px;" @class(['dap-an-dung' => $pa->laDapAnDung])>{{ chr(65 + $i) }}. {{ $pa->noiDungDapAn }}</div>
                                        @endforeach
                                    @else
                                        <div class="ghi-chu">{{ $c->dapAnTuLuanYs->count() }} ý</div>
                                    @endif
                                </label></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="hang-nut"><button type="submit">Thay câu</button> <a class="nut nut-xam" href="{{ route('de-thi.sua', $deThi->maDeThi) }}">Hủy</a></div>
            </form>
        @endif
    </div>
@endsection
