<?php

namespace App\Services;

use App\Models\NganHangDeThi\DeThi;
use App\Models\NganHangDeThi\DeThiCauHoi;
use App\Models\NganHangDeThi\MaDeCauHoi;
use App\Models\NganHangDeThi\MaDeTracNghiem;
use App\Models\NganHangDeThi\SuDungDeThi;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Chọn ngẫu nhiên đề đã duyệt cho ca thi và tạo mã đề trắc nghiệm (UC-18, FR-19). */
class ChonDeThiService
{
    /** Số lần thử xáo trộn để các mã đề không trùng thứ tự câu hoặc thứ tự đáp án. */
    private const SO_LAN_THU = 50;

    /** Hình thức có phần trắc nghiệm nên cần mã đề (đề hỗn hợp chỉ xáo phần trắc nghiệm). */
    public const CO_MA_DE = ['Trắc nghiệm', 'Tự luận + Trắc nghiệm'];

    /**
     * @return array{su_dung: SuDungDeThi, de_thi: DeThi, canh_bao: list<string>}
     *
     * @throws RuntimeException khi không còn đề phù hợp (thông báo hiển thị được cho người dùng)
     */
    public function chon(string $maHocPhan, string $hinhThuc, int $hocKy, string $namHoc, CarbonInterface $ngayThi, int $soMaDe): array
    {
        return DB::transaction(function () use ($maHocPhan, $hinhThuc, $hocKy, $namHoc, $ngayThi, $soMaDe) {
            // BR-08: loại các đề đã dùng trong học kỳ và năm học này
            $conLai = DeThi::where('trangThai', 'Đã duyệt')->where('hinhThucThi', $hinhThuc)
                ->whereHas('maTranDeThi', fn ($q) => $q->where('maHocPhan', $maHocPhan))
                ->whereDoesntHave('suDungDeThis', fn ($q) => $q->where('hocKy', $hocKy)->where('namHoc', $namHoc))
                ->withCount('deThiCauHois')
                ->get();

            if ($conLai->isEmpty()) {
                throw new RuntimeException('Không còn đề thi '.mb_strtolower($hinhThuc)." đã duyệt chưa dùng trong học kỳ {$hocKy} năm học {$namHoc} của học phần {$maHocPhan}.");
            }

            /** @var DeThi $deThi */
            $deThi = $conLai->random();

            try {
                $suDung = SuDungDeThi::create([
                    'maDeThi' => $deThi->getKey(),
                    'hocKy' => $hocKy,
                    'namHoc' => $namHoc,
                    'ngaySuDung' => $ngayThi->toDateString(),
                ]);
            } catch (QueryException $e) {
                throw new RuntimeException('Đề vừa được người khác chọn cho học kỳ này. Hãy chọn lại.');
            }

            if (in_array($hinhThuc, self::CO_MA_DE, true)) {
                $this->taoMaDe($suDung, $deThi, $soMaDe, 'Chính thức');
            }

            $canhBao = [];
            // BR-13: đề phải được duyệt chậm nhất 04 tuần trước ngày thi
            if ($deThi->ngayDuyet && $deThi->ngayDuyet->greaterThan($ngayThi->copy()->subWeeks(4)->endOfDay())) {
                $canhBao[] = 'Đề được duyệt ngày '.$deThi->ngayDuyet->format('d/m/Y').', muộn hơn mốc 04 tuần trước ngày thi ('
                    .$ngayThi->copy()->subWeeks(4)->format('d/m/Y').'). Bạn có thể hủy lần chọn này để chọn đề khác.';
            }

            return ['su_dung' => $suDung, 'de_thi' => $deThi, 'canh_bao' => $canhBao];
        });
    }

    /**
     * Chọn ngẫu nhiên một đề dự phòng (khác đề chính thức, cùng hình thức thi, chưa dùng
     * trong học kỳ/năm học này kể cả làm đề dự phòng ở ca khác) cho một ca thi đã chọn đề.
     *
     * @return array{de_thi: DeThi}
     *
     * @throws RuntimeException khi ca thi đã có đề dự phòng, hoặc không còn đề phù hợp
     */
    public function chonDuPhong(SuDungDeThi $suDung, int $soMaDe): array
    {
        return DB::transaction(function () use ($suDung, $soMaDe) {
            if ($suDung->maDeDuPhong) {
                throw new RuntimeException('Ca thi này đã có đề dự phòng. Hãy hủy đề dự phòng hiện tại nếu muốn chọn lại.');
            }

            $deThi = $suDung->deThi;
            $maHocPhan = $deThi->maTranDeThi?->maHocPhan;

            $conLai = DeThi::where('trangThai', 'Đã duyệt')->where('hinhThucThi', $deThi->hinhThucThi)
                ->where('maDeThi', '!=', $deThi->getKey())
                ->whereHas('maTranDeThi', fn ($q) => $q->where('maHocPhan', $maHocPhan))
                ->whereDoesntHave('suDungDeThis', fn ($q) => $q->where('hocKy', $suDung->hocKy)->where('namHoc', $suDung->namHoc))
                ->whereDoesntHave('suDungDeThisDuPhong', fn ($q) => $q->where('hocKy', $suDung->hocKy)->where('namHoc', $suDung->namHoc))
                ->get();

            if ($conLai->isEmpty()) {
                throw new RuntimeException('Không còn đề thi '.mb_strtolower($deThi->hinhThucThi)." đã duyệt nào khác để chọn làm đề dự phòng trong học kỳ {$suDung->hocKy} năm học {$suDung->namHoc}.");
            }

            /** @var DeThi $duPhong */
            $duPhong = $conLai->random();

            try {
                $suDung->update(['maDeDuPhong' => $duPhong->getKey()]);
            } catch (QueryException $e) {
                throw new RuntimeException('Không gán được đề dự phòng, hãy thử lại.');
            }

            if (in_array($deThi->hinhThucThi, self::CO_MA_DE, true)) {
                $this->taoMaDe($suDung, $duPhong, $soMaDe, 'Dự phòng');
            }

            return ['de_thi' => $duPhong];
        });
    }

    /** Hủy đề dự phòng đã chọn (ca thi vẫn giữ nguyên đề chính thức). */
    public function huyDuPhong(SuDungDeThi $suDung): void
    {
        DB::transaction(function () use ($suDung) {
            foreach ($suDung->maDeTracNghiemsDuPhong as $ma) {
                $ma->maDeCauHois()->delete();
                $ma->delete();
            }
            $suDung->update(['maDeDuPhong' => null]);
        });
    }

    /**
     * Tạo các mã đề: xáo thứ tự câu và thứ tự phương án, lưu thứ tự để suy ra đáp án đúng từng mã (UC-18 bước 4).
     * Các câu có phương án dạng "cả A và B", "tất cả đáp án trên" giữ nguyên thứ tự phương án để không sai nghĩa.
     */
    public function taoMaDe(SuDungDeThi $suDung, DeThi $deThi, int $soMaDe, string $loai = 'Chính thức'): void
    {
        $tatCa = DeThiCauHoi::where('maDeThi', $deThi->getKey())->orderBy('thuTuCau')
            ->with('cauHoi.dapAnTracNghiems')->get();
        if ($tatCa->isEmpty()) {
            throw new RuntimeException('Đề thi không có câu hỏi.');
        }

        // Đề hỗn hợp: câu tự luận (Phần I) giữ nguyên ở đầu mọi mã đề, chỉ xáo các câu trắc nghiệm (Phần II)
        $cauTuLuan = $tatCa->filter(fn ($c) => $c->cauHoi->loaiCauHoi !== 'Trắc nghiệm')->values();
        $cacCau = $tatCa->filter(fn ($c) => $c->cauHoi->loaiCauHoi === 'Trắc nghiệm')->values();
        if ($cacCau->isEmpty()) {
            throw new RuntimeException('Đề thi không có câu trắc nghiệm để tạo mã đề.');
        }

        $daDung = [];
        for ($i = 0; $i < $soMaDe; $i++) {
            $thuTuCau = $thuTuDapAn = $dauVan = null;

            for ($lan = 0; $lan < self::SO_LAN_THU; $lan++) {
                $ids = $cacCau->pluck('maDeThiCauHoi')->all();
                shuffle($ids);
                $dapAn = [];
                foreach ($cacCau as $c) {
                    $cacPa = $c->cauHoi->dapAnTracNghiems->sortBy('thuTu')->values();
                    $thu = $cacPa->pluck('maDapAnTracNghiem')->all();
                    if (! $this->phuongAnPhuThuocThuTu($cacPa->pluck('noiDungDapAn')->all())) {
                        shuffle($thu);
                    }
                    $dapAn[$c->maDeThiCauHoi] = $thu;
                }
                $dauVan = md5(json_encode($ids).json_encode($dapAn));
                // Mã đề phải khác các mã trước về thứ tự câu
                if (! in_array(md5(json_encode($ids)), array_column($daDung, 'cau'), true) && ! in_array($dauVan, array_column($daDung, 'tat_ca'), true)) {
                    $thuTuCau = $ids;
                    $thuTuDapAn = $dapAn;
                    break;
                }
            }
            if ($thuTuCau === null) {
                throw new RuntimeException('Không tạo được các mã đề khác nhau (đề quá ít câu).');
            }
            $daDung[] = ['cau' => md5(json_encode($thuTuCau)), 'tat_ca' => $dauVan];

            $ma = MaDeTracNghiem::create(['maSuDung' => $suDung->getKey(), 'kyHieuMa' => (string) (101 + $i), 'loai' => $loai]);
            foreach ($cauTuLuan as $viTri => $c) {
                MaDeCauHoi::create([
                    'maMaDe' => $ma->getKey(),
                    'maDeThiCauHoi' => $c->maDeThiCauHoi,
                    'thuTuCauMoi' => $viTri + 1,
                    'thuTuDapAn' => [],
                ]);
            }
            foreach ($thuTuCau as $viTri => $maDeThiCauHoi) {
                MaDeCauHoi::create([
                    'maMaDe' => $ma->getKey(),
                    'maDeThiCauHoi' => $maDeThiCauHoi,
                    'thuTuCauMoi' => $cauTuLuan->count() + $viTri + 1,
                    'thuTuDapAn' => $thuTuDapAn[$maDeThiCauHoi],
                ]);
            }
        }
    }

    /** Phương án nhắc tới phương án khác nên không được đảo vị trí. */
    private function phuongAnPhuThuocThuTu(array $cacPhuongAn): bool
    {
        foreach ($cacPhuongAn as $pa) {
            if (preg_match('/(tất cả|cả\s+[A-D]\b|\b[A-D]\s*(và|,|&)\s*[A-D]\b|đều đúng|đều sai|không có đáp án|không đáp án nào|các đáp án trên|các phương án trên)/iu', (string) $pa)) {
                return true;
            }
        }

        return false;
    }
}
