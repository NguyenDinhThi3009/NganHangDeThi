<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\NhatKyThaoTac;
use App\Models\NganHangDeThi\SuDungDeThi;
use App\Support\NhatKy;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Biên bản xác nhận việc chọn ngẫu nhiên đề thi cho ca thi (UC-18). */
class BienBanChonDeController extends Controller
{
    public function show(Request $request, SuDungDeThi $suDung): Response
    {
        $suDung->load([
            'deThi.maTranDeThi.hocPhan', 'deThi.nguoiTao', 'deThi.nguoiDuyet', 'maDeTracNghiems',
            'deDuPhong', 'maDeTracNghiemsDuPhong',
        ]);
        $deThi = $suDung->deThi;

        // Người thực hiện và thời điểm chọn lấy từ nhật ký thao tác lúc chọn đề
        $nhatKy = NhatKyThaoTac::with('nguoiDung')
            ->where('hanhDong', 'Chọn đề thi cho ca thi')->where('maDoiTuong', $suDung->maSuDung)
            ->orderBy('maNhatKyThaoTac')->first();

        $duLieu = [
            'suDung' => $suDung,
            'deThi' => $deThi,
            'hocPhan' => $deThi->maTranDeThi?->hocPhan,
            'cacMa' => $suDung->maDeTracNghiems->sortBy('kyHieuMa')->pluck('kyHieuMa')->all(),
            'soCau' => $deThi->deThiCauHois()->count(),
            'deDuPhong' => $suDung->deDuPhong,
            'cacMaDuPhong' => $suDung->maDeTracNghiemsDuPhong->sortBy('kyHieuMa')->pluck('kyHieuMa')->all(),
            'nguoiChon' => $nhatKy?->nguoiDung?->hoTen,
            'thoiGianChon' => $nhatKy?->thoiGian,
            'ngayLap' => now(),
            'soBienBan' => 'BB-'.str_pad((string) $suDung->maSuDung, 5, '0', STR_PAD_LEFT),
            'banDeThi' => (array) config('dethi.ban_de_thi'),
            'daiHoc' => (string) config('dethi.dai_hoc'),
            'tenTruong' => (string) config('dethi.ten_truong'),
            'inTrucTiep' => true,
        ];

        NhatKy::ghi($request->user()->getKey(), 'Xuất biên bản chọn đề', 'Sử dụng đề thi', $suDung->getKey(), $duLieu['soBienBan']);

        // ?pdf=1: tải PDF khi đã cài dompdf; nếu chưa thì trả trang in để Lưu dưới dạng PDF
        if ($request->boolean('pdf') && class_exists(\Dompdf\Dompdf::class)) {
            $html = view('chon-de.bien-ban', ['inTrucTiep' => false] + $duLieu)->render();
            $dompdf = new \Dompdf\Dompdf(['defaultFont' => 'DejaVu Serif', 'isRemoteEnabled' => false]);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4');
            $dompdf->render();

            return response($dompdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$duLieu['soBienBan'].'.pdf"',
            ]);
        }

        return response(view('chon-de.bien-ban', $duLieu)->render());
    }
}
