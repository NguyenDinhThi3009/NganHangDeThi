<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\CauHoi;
use App\Models\NganHangDeThi\Clo;
use App\Models\NganHangDeThi\DapAnTracNghiem;
use App\Models\NganHangDeThi\DapAnTuLuanY;
use App\Models\NganHangDeThi\HocPhan;
use App\Services\KiemTraTrungLapService;
use App\Support\MucDoBloom;
use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** Thêm câu hỏi nhập tay vào ngân hàng câu hỏi (FR-10): lưu ở trạng thái Nháp, chờ duyệt như câu hỏi do AI sinh. */
class CauHoiNhapTayController extends Controller
{
    private const DO_KHO = ['Dễ', 'Trung bình', 'Khó'];

    private const LOAI = ['Trắc nghiệm', 'Tự luận', 'Vấn đáp'];

    private const SO_DONG_PHUONG_AN = 6;

    private const SO_DONG_Y = 12;

    public function create(Request $request): View
    {
        $hocPhan = $request->query('hoc_phan') ? HocPhan::find($request->query('hoc_phan')) : null;

        return view('cau-hoi.them', [
            'hocPhans' => HocPhan::orderBy('maHocPhan')->get(['maHocPhan', 'tenHocPhan']),
            'hocPhanChon' => $hocPhan,
            'clos' => $hocPhan ? Clo::where('maHocPhan', $hocPhan->maHocPhan)->orderBy('kyHieu')->get() : collect(),
            'bloom' => MucDoBloom::nhanTiengViet(),
            'doKho' => self::DO_KHO,
            'loais' => self::LOAI,
            'soDongPhuongAn' => self::SO_DONG_PHUONG_AN,
            'soDongY' => self::SO_DONG_Y,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maHocPhan = $request->input('ma_hoc_phan');
        $validator = Validator::make($request->all(), [
            'ma_hoc_phan' => ['required', Rule::exists('hocphan', 'maHocPhan')],
            'loai' => ['required', Rule::in(self::LOAI)],
            'noi_dung' => ['required', 'string', 'max:5000'],
            'muc_do_bloom' => ['required', Rule::in(MucDoBloom::nhanTiengViet())],
            'do_kho' => ['required', Rule::in(self::DO_KHO)],
            // BR-16: CLO phải thuộc cùng học phần với câu hỏi
            'ma_clo' => ['required', 'integer', Rule::exists('clo', 'maClo')->where('maHocPhan', $maHocPhan)],
        ], [
            'ma_hoc_phan.required' => 'Vui lòng chọn học phần.',
            'noi_dung.required' => 'Vui lòng nhập nội dung câu hỏi.',
            'ma_clo.required' => 'Vui lòng chọn chuẩn đầu ra (CLO).',
            'ma_clo.exists' => 'CLO không thuộc học phần đã chọn.',
        ]);

        $laTracNghiem = $request->input('loai') === 'Trắc nghiệm';
        $phuongAn = [];
        $cacY = [];
        $dapAnDung = $request->input('dap_an_dung');

        if ($laTracNghiem) {
            foreach ((array) $request->input('phuong_an', []) as $i => $noiDung) {
                $noiDung = trim((string) $noiDung);
                if ($noiDung !== '') {
                    $phuongAn[$i] = $noiDung;
                }
            }
        } else {
            foreach ((array) $request->input('y_noi_dung', []) as $i => $noiDung) {
                $noiDung = trim((string) $noiDung);
                if ($noiDung === '') {
                    continue;
                }
                $diem = str_replace(',', '.', trim((string) ($request->input('y_diem', [])[$i] ?? '')));
                $cacY[] = ['noi_dung' => $noiDung, 'diem' => $diem];
            }
        }

        $validator->after(function ($v) use ($laTracNghiem, $phuongAn, $cacY, $dapAnDung) {
            if ($laTracNghiem) {
                if (count($phuongAn) < 3) {
                    $v->errors()->add('phuong_an', 'Câu trắc nghiệm cần ít nhất 3 phương án.');
                }
                if (count(array_unique(array_map('mb_strtolower', $phuongAn))) < count($phuongAn)) {
                    $v->errors()->add('phuong_an', 'Các phương án không được trùng nhau.');
                }
                if ($dapAnDung === null || ! array_key_exists((int) $dapAnDung, $phuongAn)) {
                    $v->errors()->add('dap_an_dung', 'Hãy chọn đúng 1 đáp án đúng trong số các phương án đã nhập.');
                }
            } else {
                if (! $cacY) {
                    $v->errors()->add('y_noi_dung', 'Câu này cần ít nhất một ý đáp án.');
                }
                foreach ($cacY as $k => $y) {
                    if (! is_numeric($y['diem']) || (float) $y['diem'] <= 0 || (float) $y['diem'] > 0.5) {
                        $v->errors()->add('y_diem', 'Ý '.($k + 1).': điểm phải lớn hơn 0 và tối đa 0,5.');
                    }
                }
            }
        });

        $d = $validator->validate();

        $cauHoi = DB::transaction(function () use ($request, $d, $laTracNghiem, $phuongAn, $cacY, $dapAnDung) {
            $cauHoi = CauHoi::create([
                'maHocPhan' => $d['ma_hoc_phan'],
                'noiDungCauHoi' => trim($d['noi_dung']),
                'loaiCauHoi' => $d['loai'],
                'mucDoBloom' => MucDoBloom::sangCsdl($d['muc_do_bloom']),
                'doKho' => $d['do_kho'],
                'doPhanHoa' => null,
                'nguonGoc' => 'Nhập tay',
                'trangThaiDuyet' => 'Nháp',
                'maClo' => (int) $d['ma_clo'],
                'maDoanTaiLieu' => null,
                'maNguoiDuyet' => null,
                'maNguoiTao' => $request->user()->getKey(),
                'ngayTao' => now(),
                'ngayDuyet' => null,
                'vectorId' => null,
                'modelEmbedding' => null,
                'maNhatKyLLM' => null,
            ]);

            $thuTu = 0;
            if ($laTracNghiem) {
                foreach ($phuongAn as $i => $noiDung) {
                    DapAnTracNghiem::create(['maCauHoi' => $cauHoi->getKey(), 'noiDungDapAn' => $noiDung, 'laDapAnDung' => (int) $i === (int) $dapAnDung, 'thuTu' => ++$thuTu]);
                }
            } else {
                foreach ($cacY as $y) {
                    DapAnTuLuanY::create(['maCauHoi' => $cauHoi->getKey(), 'noiDungY' => $y['noi_dung'], 'diemY' => round((float) $y['diem'], 2), 'thuTu' => ++$thuTu]);
                }
            }

            return $cauHoi;
        });
        NhatKy::ghi($request->user()->getKey(), 'Thêm câu hỏi nhập tay', 'Câu hỏi', $cauHoi->getKey(), "{$cauHoi->maHocPhan}, {$cauHoi->loaiCauHoi}");

        // FR-08: câu nhập tay cũng được kiểm tra trùng lặp (ngưỡng mặc định)
        $canhBao = null;
        try {
            $kq = app(KiemTraTrungLapService::class)->kiemTra([$cauHoi->fresh()]);
            if ($kq['canh_bao'] > 0) {
                $canhBao = 'Câu hỏi này có thể trùng lặp với một câu đã có, xem mục "Kiểm tra trùng lặp" bên dưới.';
            }
        } catch (Throwable) {
            $canhBao = 'Chưa kiểm tra được trùng lặp lúc này (RAG service hoặc Qdrant chưa chạy). Câu hỏi đã được lưu.';
        }

        if (config('rag.tham_dinh_tu_dong')) {
            \App\Jobs\ThamDinhCauHoiJob::dispatch($request->user()->getKey(), [(int) $cauHoi->getKey()]);
        }

        return redirect()->route('cau-hoi.show', $cauHoi->getKey())
            ->with('thanh_cong', 'Đã thêm câu hỏi ở trạng thái Nháp. Hãy xem lại rồi duyệt để đưa vào ngân hàng.')
            ->with('canh_bao', $canhBao);
    }
}
