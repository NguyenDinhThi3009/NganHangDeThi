<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\CauHoi;
use App\Models\NganHangDeThi\DeThi;
use App\Models\NganHangDeThi\DeThiCauHoi;
use App\Services\TaoDeThiService;
use App\Support\DiemDeThi;
use App\Support\NhatKy;
use App\Support\QuyenCauHoi;
use App\Support\QuyenDeThi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Chỉnh sửa đề thi ở trạng thái Nháp (kể cả đề bị trả về sau phản biện) và nhân bản đề bị từ chối thành bản nháp mới.
 * Đề đã rời trạng thái Nháp thì các câu hỏi bị khóa (BR-15), nên không sửa được.
 */
class SuaDeThiController extends Controller
{
    public function __construct(private readonly TaoDeThiService $dich) {}

    public function edit(Request $request, DeThi $deThi): View
    {
        $this->chanNeuKhongSua($request, $deThi);
        $deThi->load('maTranDeThi.hocPhan');

        $muc = $this->dich->dungHienThi($this->dich->mucTuDeThi($deThi));
        $dong = DeThiCauHoi::where('maDeThi', $deThi->getKey())->get()->keyBy('maCauHoi');

        return view('de-thi.sua', [
            'deThi' => $deThi,
            'muc' => $muc,
            'maDong' => $dong->map(fn ($d) => $d->getKey()),
            'tongDiem' => round(array_sum(array_map(fn ($m) => $m['diemSo'], $muc)), 2),
            'loiCauTruc' => $this->kiemTra($deThi)['loi'],
        ]);
    }

    /** Sửa tên đề và thời gian. */
    public function update(Request $request, DeThi $deThi): RedirectResponse
    {
        $this->chanNeuKhongSua($request, $deThi);
        $laVanDap = $deThi->hinhThucThi === 'Vấn đáp';

        $d = $request->validate([
            'ten' => ['required', 'string', 'max:255'],
            'lam_bai' => [$laVanDap ? 'nullable' : 'required', 'integer', 'min:1', 'max:300'],
            'chuan_bi' => [$laVanDap ? 'required' : 'nullable', 'integer', 'min:1', 'max:300'],
            'tra_loi' => [$laVanDap ? 'required' : 'nullable', 'integer', 'min:1', 'max:300'],
        ], [
            'ten.required' => 'Vui lòng nhập tên đề thi.',
            'lam_bai.required' => 'Vui lòng nhập thời gian làm bài (phút).',
            'chuan_bi.required' => 'Đề vấn đáp cần thời gian chuẩn bị.',
            'tra_loi.required' => 'Đề vấn đáp cần thời gian trình bày.',
        ]);

        $thoiGian = $laVanDap
            ? ['lam_bai' => (int) $d['chuan_bi'] + (int) $d['tra_loi'], 'chuan_bi' => (int) $d['chuan_bi'], 'tra_loi' => (int) $d['tra_loi']]
            : ['lam_bai' => (int) $d['lam_bai'], 'chuan_bi' => null, 'tra_loi' => null];

        $ketQua = $this->dich->kiemTraCauTruc($deThi->hinhThucThi, $thoiGian, $this->dich->mucTuDeThi($deThi), $deThi->maTranDeThi?->hocPhan);
        $loiThoiGian = array_values(array_filter($ketQua['loi'], fn ($l) => str_contains($l, 'Thời gian') || str_contains($l, 'thời gian')));
        if ($loiThoiGian) {
            return back()->withInput()->with('loi', implode(' ', $loiThoiGian));
        }

        $deThi->update([
            'tenDeThi' => trim($d['ten']),
            'thoiGianLamBai' => $thoiGian['lam_bai'],
            'thoiGianChuanBi' => $thoiGian['chuan_bi'],
            'thoiGianTraLoi' => $thoiGian['tra_loi'],
        ]);
        NhatKy::ghi($request->user()->getKey(), 'Sửa đề thi', 'Đề thi', $deThi->getKey(), 'Cập nhật tên đề và thời gian');

        return redirect()->route('de-thi.sua', $deThi->getKey())->with('thanh_cong', 'Đã cập nhật thông tin đề thi.');
    }

    /** Danh sách câu có thể thay cho một câu trong đề: cùng học phần, CLO, mức Bloom, độ khó, chưa có trong đề. */
    public function danhSachDoi(Request $request, DeThi $deThi, DeThiCauHoi $dong): View
    {
        $this->chanNeuKhongSua($request, $deThi);
        abort_unless((int) $dong->maDeThi === (int) $deThi->getKey(), 404);
        $cu = CauHoi::with('clo')->findOrFail($dong->maCauHoi);

        return view('de-thi.doi-cau', [
            'deThi' => $deThi,
            'dong' => $dong,
            'cu' => $cu,
            'ungViens' => $this->ungVien($deThi, $dong, $cu),
        ]);
    }

    public function doi(Request $request, DeThi $deThi, DeThiCauHoi $dong): RedirectResponse
    {
        $this->chanNeuKhongSua($request, $deThi);
        abort_unless((int) $dong->maDeThi === (int) $deThi->getKey(), 404);
        $moi = (int) $request->validate(['cau_moi' => ['required', 'integer']], ['cau_moi.required' => 'Vui lòng chọn câu hỏi thay thế.'])['cau_moi'];
        $cu = CauHoi::findOrFail($dong->maCauHoi);

        $hopLe = $this->ungVien($deThi, $dong, $cu)->firstWhere('maCauHoi', $moi);
        if (! $hopLe) {
            return back()->with('loi', 'Câu được chọn không còn phù hợp để thay (đã bị đổi trạng thái hoặc đã có trong đề).');
        }

        $maCu = $dong->maCauHoi;
        DB::transaction(function () use ($dong, $moi) {
            $dong->update(['maCauHoi' => $moi]);
        });

        // Kiểm tra lại toàn bộ cấu trúc sau khi thay (BR-01 đến BR-06); không đạt thì hoàn lại
        $loi = $this->kiemTra($deThi->refresh())['loi'];
        if ($loi) {
            $dong->update(['maCauHoi' => $maCu]);

            return back()->with('loi', 'Không thể thay câu này: '.implode(' ', $loi));
        }

        NhatKy::ghi($request->user()->getKey(), 'Sửa đề thi', 'Đề thi', $deThi->getKey(), "Câu {$dong->thuTuCau}: thay #{$maCu} bằng #{$moi}");

        return redirect()->route('de-thi.sua', $deThi->getKey())->with('thanh_cong', "Đã thay câu {$dong->thuTuCau} bằng câu #{$moi}.");
    }

    /** Đề bị từ chối: tạo bản nháp mới có cùng các câu để chỉnh sửa rồi gửi lại. */
    public function nhanBan(Request $request, DeThi $deThi): RedirectResponse
    {
        abort_unless($this->duocThaoTac($request, $deThi), 403);
        if ($deThi->trangThai !== 'Bị từ chối') {
            return back()->with('loi', 'Chỉ nhân bản được đề ở trạng thái Bị từ chối.');
        }

        $maTran = $deThi->maTranDeThi;
        if (! $maTran || $maTran->trangThai !== 'Đã chốt') {
            return back()->with('loi', 'Ma trận của đề không còn ở trạng thái Đã chốt nên không tạo được bản mới.');
        }
        if ($request->user()->vaiTro->tenVaiTro !== 'Quản trị viên' && ! QuyenDeThi::duocPhanCong($request->user(), $maTran->maHocPhan, 'Biên soạn')) {
            return back()->with('loi', 'Bạn chưa được phân công biên soạn học phần này.');
        }

        $muc = $this->dich->mucTuDeThi($deThi);
        $kiemTra = $this->dich->mucTuBanNhap(
            array_map(fn ($m) => ['ma' => $m['cauHoi']->getKey(), 'thu_tu' => $m['thuTu'], 'phan' => $m['phan'], 'diem' => $m['diemSo']], $muc),
            $maTran->maHocPhan, $deThi->hinhThucThi
        );
        if ($kiemTra === null) {
            return back()->with('loi', 'Một số câu trong đề không còn ở trạng thái Đã duyệt nên không nhân bản được. Hãy tạo đề mới từ ma trận.');
        }

        $moi = DB::transaction(function () use ($request, $deThi, $muc) {
            $moi = DeThi::create([
                'tenDeThi' => $deThi->tenDeThi.' (bản sửa)',
                'maMaTranDeThi' => $deThi->maMaTranDeThi,
                'maNguoiTao' => $request->user()->getKey(),
                'ngayTao' => now(),
                'trangThai' => 'Nháp',
                'hinhThucThi' => $deThi->hinhThucThi,
                'thoiGianLamBai' => $deThi->thoiGianLamBai,
                'thoiGianChuanBi' => $deThi->thoiGianChuanBi,
                'thoiGianTraLoi' => $deThi->thoiGianTraLoi,
            ]);
            foreach ($muc as $m) {
                DeThiCauHoi::create(['maDeThi' => $moi->getKey(), 'maCauHoi' => $m['cauHoi']->getKey(), 'thuTuCau' => $m['thuTu'], 'phan' => $m['phan'], 'diemSo' => $m['diemSo']]);
            }

            return $moi;
        });
        NhatKy::ghi($request->user()->getKey(), 'Nhân bản đề thi', 'Đề thi', $moi->getKey(), "Từ đề bị từ chối #{$deThi->getKey()}");

        return redirect()->route('de-thi.sua', $moi->getKey())->with('thanh_cong', 'Đã tạo bản nháp mới từ đề bị từ chối. Hãy thay các câu cần đổi rồi gửi phản biện.');
    }

    /** @return \Illuminate\Support\Collection<int, CauHoi> */
    private function ungVien(DeThi $deThi, DeThiCauHoi $dong, CauHoi $cu)
    {
        $daCo = DeThiCauHoi::where('maDeThi', $deThi->getKey())->pluck('maCauHoi')->all();
        $diemSo = (float) $dong->diemSo;

        return CauHoi::with(['clo', 'dapAnTuLuanYs', 'dapAnTracNghiems'])
            ->where('maHocPhan', $cu->maHocPhan)->where('loaiCauHoi', $cu->loaiCauHoi)
            ->where('maClo', $cu->maClo)->where('mucDoBloom', $cu->mucDoBloom)->where('doKho', $cu->doKho)
            ->where('trangThaiDuyet', 'Đã duyệt')->whereNotIn('maCauHoi', $daCo)
            ->orderBy('maCauHoi')->get()
            ->filter(function (CauHoi $c) use ($diemSo) {
                if (QuyenCauHoi::loiToanVen($c) !== []) {
                    return false;
                }
                if ($c->loaiCauHoi === 'Trắc nghiệm') {
                    return true;
                }
                // Điểm của câu trong đề giữ nguyên; mỗi ý sau quy đổi vẫn phải <= 0,5 (BR-02)
                $goc = $c->dapAnTuLuanYs->map(fn ($y) => (float) $y->diemY)->values()->all();

                return $goc !== [] && DiemDeThi::tranDiemCau($goc) + 0.0001 >= $diemSo;
            })->values();
    }

    /** @return array{loi: list<string>, canh_bao: list<string>} */
    private function kiemTra(DeThi $deThi): array
    {
        return $this->dich->kiemTraCauTruc(
            $deThi->hinhThucThi,
            ['lam_bai' => $deThi->thoiGianLamBai, 'chuan_bi' => $deThi->thoiGianChuanBi, 'tra_loi' => $deThi->thoiGianTraLoi],
            $this->dich->mucTuDeThi($deThi),
            $deThi->maTranDeThi?->hocPhan
        );
    }

    private function chanNeuKhongSua(Request $request, DeThi $deThi): void
    {
        abort_unless($this->duocThaoTac($request, $deThi), 403);
        abort_unless($deThi->trangThai === 'Nháp', 403, 'Chỉ sửa được đề ở trạng thái Nháp (các câu hỏi đã bị khóa, BR-15).');
    }

    private function duocThaoTac(Request $request, DeThi $deThi): bool
    {
        return $request->user()->vaiTro->tenVaiTro === 'Quản trị viên' || (int) $deThi->maNguoiTao === (int) $request->user()->getKey();
    }
}
