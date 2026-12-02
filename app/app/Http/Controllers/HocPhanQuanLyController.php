<?php

namespace App\Http\Controllers;

use App\Models\NganHangDeThi\BoMon;
use App\Models\NganHangDeThi\CauHoi;
use App\Models\NganHangDeThi\ChiTietMaTran;
use App\Models\NganHangDeThi\ChuongTrinhDaoTao;
use App\Models\NganHangDeThi\Clo;
use App\Models\NganHangDeThi\CloPlo;
use App\Models\NganHangDeThi\HocPhan;
use App\Models\NganHangDeThi\HocPhanPlo;
use App\Models\NganHangDeThi\MaTranDeThi;
use App\Models\NganHangDeThi\PhanCongHocPhan;
use App\Models\NganHangDeThi\Plo;
use App\Models\NganHangDeThi\TaiLieu;
use App\Support\NhatKy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/** Quản trị viên thêm, sửa, xóa học phần cùng CLO và ma trận học phần - PLO bằng tay (UC-14). */
class HocPhanQuanLyController extends Controller
{
    private const MUC_DO = ['I', 'R', 'M'];

    public function create(Request $request): View|RedirectResponse
    {
        $ctdts = ChuongTrinhDaoTao::orderBy('maChuongTrinhDaoTao')->get();
        $maCtdt = (int) $request->query('ctdt', 0);
        $ctdt = $ctdts->firstWhere('maChuongTrinhDaoTao', $maCtdt);

        if (! $ctdt) {
            return view('hoc-phan.chon-ctdt', ['ctdts' => $ctdts]);
        }

        return view('hoc-phan.form', $this->duLieuForm(new HocPhan(), $ctdt));
    }

    public function edit(HocPhan $hocPhan): View
    {
        return view('hoc-phan.form', $this->duLieuForm($hocPhan, $hocPhan->chuongTrinhDaoTao));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->luu($request, null);
    }

    public function update(Request $request, HocPhan $hocPhan): RedirectResponse
    {
        return $this->luu($request, $hocPhan);
    }

    public function destroy(Request $request, HocPhan $hocPhan): RedirectResponse
    {
        $ma = $hocPhan->maHocPhan;
        $dangDung = [];
        foreach ([
            'câu hỏi' => CauHoi::where('maHocPhan', $ma)->count(),
            'tài liệu' => TaiLieu::where('maHocPhan', $ma)->count(),
            'ma trận đề thi' => MaTranDeThi::where('maHocPhan', $ma)->count(),
            'phân công giảng viên' => PhanCongHocPhan::where('maHocPhan', $ma)->count(),
        ] as $ten => $so) {
            if ($so > 0) {
                $dangDung[] = "{$so} {$ten}";
            }
        }
        if ($dangDung) {
            return back()->with('loi', "Không xóa được học phần {$ma} vì đang có ".implode(', ', $dangDung).'. Hãy xóa hoặc chuyển các dữ liệu này trước.');
        }

        DB::transaction(function () use ($hocPhan, $ma) {
            $maClos = Clo::where('maHocPhan', $ma)->pluck('maClo');
            CloPlo::whereIn('maClo', $maClos)->delete();
            Clo::where('maHocPhan', $ma)->delete();
            HocPhanPlo::where('maHocPhan', $ma)->delete();
            $hocPhan->delete();
        });
        NhatKy::ghi($request->user()->getKey(), 'Xóa học phần', 'Học phần', null, $ma.' - '.$hocPhan->tenHocPhan);

        return redirect()->route('hoc-phan.index')->with('thanh_cong', "Đã xóa học phần {$ma}.");
    }

    private function duLieuForm(HocPhan $hocPhan, ChuongTrinhDaoTao $ctdt): array
    {
        $plos = Plo::where('maChuongTrinhDaoTao', $ctdt->getKey())->get()->sortBy(fn ($p) => (int) substr($p->kyHieu, 3))->values();

        $clos = $hocPhan->exists
            ? Clo::with('cloPlos')->where('maHocPhan', $hocPhan->maHocPhan)->orderBy('kyHieu')->get()
            : collect();

        return [
            'hocPhan' => $hocPhan,
            'ctdt' => $ctdt,
            'plos' => $plos,
            'mucDoHienTai' => $hocPhan->exists ? HocPhanPlo::where('maHocPhan', $hocPhan->maHocPhan)->pluck('mucDo', 'maPlo')->all() : [],
            'clos' => $clos,
            'boMons' => BoMon::orderBy('tenBoMon')->get(),
        ];
    }

    private function luu(Request $request, ?HocPhan $hocPhan): RedirectResponse
    {
        $laSua = $hocPhan !== null;

        $d = Validator::make($request->all(), [
            'ma_chuong_trinh_dao_tao' => ['required', 'integer', 'exists:chuongtrinhdaotao,maChuongTrinhDaoTao'],
            'ma_hoc_phan' => $laSua ? ['nullable'] : ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'ten_hoc_phan' => ['required', 'string', 'max:255'],
            'so_tin_chi' => ['required', 'integer', 'min:0', 'max:30'],
            'so_tin_chi_lt' => ['required', 'integer', 'min:0', 'max:30'],
            'so_tin_chi_th' => ['required', 'integer', 'min:0', 'max:30'],
            'so_tin_chi_thuc_tap' => ['nullable', 'integer', 'min:0', 'max:30'],
            'loai_hoc_phan' => ['required', 'string', 'max:50'],
            'hoc_ky_du_kien' => ['required', 'integer', 'min:1', 'max:12'],
            'bo_mon' => ['nullable', 'string', 'max:255'],
        ], [
            'ma_hoc_phan.required' => 'Vui lòng nhập mã học phần.',
            'ma_hoc_phan.regex' => 'Mã học phần chỉ gồm chữ và số.',
            'ten_hoc_phan.required' => 'Vui lòng nhập tên học phần.',
            'loai_hoc_phan.required' => 'Vui lòng nhập loại học phần (ví dụ: Bắt buộc, Tự chọn).',
            'hoc_ky_du_kien.required' => 'Vui lòng nhập học kỳ dự kiến.',
        ])->validate();

        $loi = [];
        $ma = $laSua ? $hocPhan->maHocPhan : strtoupper(trim($d['ma_hoc_phan']));
        $maCtdt = $laSua ? (int) $hocPhan->maChuongTrinhDaoTao : (int) $d['ma_chuong_trinh_dao_tao'];

        if (! $laSua && HocPhan::where('maHocPhan', $ma)->exists()) {
            $loi[] = "Mã học phần {$ma} đã tồn tại.";
        }
        $thucTap = (int) ($d['so_tin_chi_thuc_tap'] ?? 0);
        if ((int) $d['so_tin_chi_lt'] + (int) $d['so_tin_chi_th'] + $thucTap !== (int) $d['so_tin_chi']) {
            $loi[] = 'Tổng tín chỉ lý thuyết + thực hành + thực tập phải bằng tổng số tín chỉ của học phần.';
        }

        $plos = Plo::where('maChuongTrinhDaoTao', $maCtdt)->get()->keyBy('maPlo');

        // Ma trận học phần - PLO: mức I/R/M cho từng PLO (để trống = học phần không đóng góp cho PLO đó)
        $ma_tran = [];
        foreach ((array) $request->input('muc_do', []) as $maPlo => $muc) {
            $muc = strtoupper(trim((string) $muc));
            if ($muc === '') {
                continue;
            }
            if (! $plos->has((int) $maPlo)) {
                continue;
            }
            if (! in_array($muc, self::MUC_DO, true)) {
                $loi[] = 'Mức đóng góp của '.$plos[(int) $maPlo]->kyHieu.' phải là I, R hoặc M.';
                continue;
            }
            $ma_tran[(int) $maPlo] = $muc;
        }

        // CLO: ký hiệu không trùng, có mô tả, mỗi CLO ánh xạ ít nhất một PLO thuộc ma trận của học phần
        $clos = [];
        $daCo = [];
        $kyHieus = (array) $request->input('clo_ky_hieu', []);
        foreach ($kyHieus as $i => $ky) {
            $ky = strtoupper(preg_replace('/\s+/', '', (string) $ky));
            $moTa = trim((string) ($request->input('clo_mo_ta', [])[$i] ?? ''));
            $maClo = ($request->input('clo_ma', [])[$i] ?? '') !== '' ? (int) $request->input('clo_ma', [])[$i] : null;
            $cacPlo = array_map('intval', (array) ($request->input('clo_plo', [])[$i] ?? []));
            $pi = trim((string) ($request->input('clo_pi', [])[$i] ?? ''));

            if ($ky === '' && $moTa === '' && ! $cacPlo && $pi === '') {
                continue; // dòng trống: bỏ qua (CLO cũ bị xóa nếu có maClo)
            }
            if ($ky === '') {
                $loi[] = 'Có CLO chưa nhập ký hiệu (ví dụ CLO1).';
                continue;
            }
            if (isset($daCo[$ky])) {
                $loi[] = "Ký hiệu {$ky} bị trùng trong danh sách CLO.";
                continue;
            }
            $daCo[$ky] = true;
            if ($moTa === '') {
                $loi[] = "{$ky} chưa có mô tả.";
            }
            if (! $cacPlo) {
                $loi[] = "{$ky} phải được ánh xạ tới ít nhất một PLO.";
            }
            foreach ($cacPlo as $p) {
                if (! $plos->has($p)) {
                    $loi[] = "{$ky} chọn một PLO không thuộc chương trình đào tạo của học phần.";
                } elseif (! isset($ma_tran[$p])) {
                    $loi[] = "{$ky} ánh xạ tới {$plos[$p]->kyHieu} nhưng học phần chưa được gán mức đóng góp cho PLO này trong ma trận học phần - PLO.";
                }
            }
            $clos[] = ['ma' => $maClo, 'ky_hieu' => $ky, 'mo_ta' => $moTa, 'plo' => array_values(array_unique($cacPlo)), 'pi' => $pi];
        }
        if (! $clos) {
            $loi[] = 'Học phần cần có ít nhất một CLO.';
        }

        // CLO cũ bị xóa phải chưa được dùng
        if ($laSua) {
            $giuLai = collect($clos)->pluck('ma')->filter()->all();
            foreach (Clo::where('maHocPhan', $ma)->whereNotIn('maClo', $giuLai)->get() as $cloBo) {
                $soCau = CauHoi::where('maClo', $cloBo->maClo)->count();
                $soMt = ChiTietMaTran::where('maClo', $cloBo->maClo)->count();
                if ($soCau > 0 || $soMt > 0) {
                    $loi[] = "Không xóa được {$cloBo->kyHieu} vì đang có {$soCau} câu hỏi và {$soMt} dòng ma trận đề thi dùng CLO này.";
                }
            }
            foreach ($clos as $c) {
                if ($c['ma'] && ! Clo::where('maClo', $c['ma'])->where('maHocPhan', $ma)->exists()) {
                    $loi[] = "{$c['ky_hieu']} không thuộc học phần này.";
                }
            }
            // PLO bị bỏ khỏi ma trận không được còn CLO nào dùng: đã kiểm tra ở trên qua $ma_tran
        }

        if ($loi) {
            return back()->withErrors(['hoc_phan' => array_values(array_unique($loi))])->withInput();
        }

        DB::transaction(function () use ($d, $ma, $maCtdt, $ma_tran, $clos, $laSua, $hocPhan, $thucTap) {
            $tenBoMon = trim((string) ($d['bo_mon'] ?? ''));
            $maBoMon = $tenBoMon !== '' ? BoMon::firstOrCreate(['tenBoMon' => $tenBoMon])->getKey() : null;

            $thuocTinh = [
                'tenHocPhan' => trim($d['ten_hoc_phan']),
                'soTinChi' => (int) $d['so_tin_chi'],
                'soTinChiLT' => (int) $d['so_tin_chi_lt'],
                'soTinChiTH' => (int) $d['so_tin_chi_th'],
                'soTinChiThucTap' => $thucTap > 0 ? $thucTap : null,
                'loaiHocPhan' => trim($d['loai_hoc_phan']),
                'hocKyDuKien' => (int) $d['hoc_ky_du_kien'],
                'maBoMon' => $maBoMon,
            ];
            if ($laSua) {
                $hocPhan->update($thuocTinh);
            } else {
                HocPhan::create($thuocTinh + ['maHocPhan' => $ma, 'maChuongTrinhDaoTao' => $maCtdt]);
            }

            // Ma trận học phần - PLO
            HocPhanPlo::where('maHocPhan', $ma)->whereNotIn('maPlo', array_keys($ma_tran))->delete();
            foreach ($ma_tran as $maPlo => $muc) {
                HocPhanPlo::updateOrCreate(['maHocPhan' => $ma, 'maPlo' => $maPlo], ['mucDo' => $muc]);
            }

            // CLO: xóa CLO bị bỏ, cập nhật/tạo CLO còn lại và ánh xạ PLO
            $giuLai = collect($clos)->pluck('ma')->filter()->all();
            $cloBo = Clo::where('maHocPhan', $ma)->whereNotIn('maClo', $giuLai)->pluck('maClo');
            CloPlo::whereIn('maClo', $cloBo)->delete();
            Clo::whereIn('maClo', $cloBo)->delete();

            $kyPlo = Plo::where('maChuongTrinhDaoTao', $maCtdt)->pluck('kyHieu', 'maPlo');
            foreach ($clos as $c) {
                $clo = $c['ma']
                    ? tap(Clo::find($c['ma']))->update(['kyHieu' => $c['ky_hieu'], 'moTa' => $c['mo_ta']])
                    : Clo::create(['maHocPhan' => $ma, 'kyHieu' => $c['ky_hieu'], 'moTa' => $c['mo_ta']]);

                CloPlo::where('maClo', $clo->getKey())->delete();
                $cacPi = array_filter(array_map('trim', preg_split('/[,;\s]+/', $c['pi'])));
                foreach ($c['plo'] as $maPlo) {
                    $soPlo = (int) substr($kyPlo[$maPlo], 3);
                    $chiSo = collect($cacPi)->filter(fn ($pi) => (int) explode('.', $pi)[0] === $soPlo)->implode(', ');
                    CloPlo::create(['maClo' => $clo->getKey(), 'maPlo' => $maPlo, 'chiSoPI' => $chiSo !== '' ? $chiSo : null]);
                }
            }
        });

        NhatKy::ghi(request()->user()->getKey(), $laSua ? 'Sửa học phần' : 'Thêm học phần', 'Học phần', null, $ma.': '.count($clos).' CLO, '.count($ma_tran).' PLO');

        return redirect()->route('hoc-phan.show', $ma)->with('thanh_cong', ($laSua ? 'Đã cập nhật' : 'Đã thêm')." học phần {$ma}.");
    }
}
