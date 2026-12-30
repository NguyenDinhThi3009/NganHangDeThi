<?php

namespace App\Services;

use App\Models\NganHangDeThi\BoMon;
use App\Models\NganHangDeThi\DeThi;
use App\Models\NganHangDeThi\SuDungDeThi;
use App\Support\DocxBuilder;

/**
 * Xuất đề thi và đáp án ra Word (.docx) và HTML để in/PDF (UC-11, FR-12).
 * Mẫu trình bày theo mẫu chính thức của trường (biên bản/đáp án/đề thi); đổi tên trường/khoa/Ban đề thi
 * trong config/dethi.php (.env). "Được/không dùng tài liệu" và "số trang" không có trong dữ liệu đề thi
 * nên được để trống trong file xuất ra, người ra đề điền tay như trên bản giấy.
 */
class XuatDeThiService
{
    public const MAU = ['de' => 'Đề thi', 'dap-an' => 'Đáp án và thang điểm', 'ca-hai' => 'Đề thi và đáp án'];

    public function __construct(private readonly TaoDeThiService $dich) {}

    /** Gom dữ liệu một đề thành mảng dùng chung cho Word và HTML. $suDung (nếu có) cho biết học kỳ/năm học/ngày thi thực tế. */
    public function duLieu(DeThi $deThi, ?SuDungDeThi $suDung = null): array
    {
        $deThi->loadMissing(['maTranDeThi.hocPhan', 'nguoiTao']);
        $hocPhan = $deThi->maTranDeThi?->hocPhan;
        $boMon = $hocPhan?->maBoMon ? BoMon::find($hocPhan->maBoMon) : null;

        $muc = $this->dich->dungHienThi($this->dich->mucTuDeThi($deThi));
        $cacCau = [];
        foreach ($muc as $m) {
            $phuongAn = [];
            $dapAnDung = [];
            foreach ($m['phuong_an'] as $i => $pa) {
                $nhan = chr(65 + $i);
                $phuongAn[] = ['id' => (int) $pa->maDapAnTracNghiem, 'nhan' => $nhan, 'noi_dung' => $pa->noiDungDapAn, 'dung' => (bool) $pa->laDapAnDung];
                if ($pa->laDapAnDung) {
                    $dapAnDung[] = $nhan;
                }
            }
            $cacCau[] = [
                'ma_cau' => (int) $m['cauHoi']->maCauHoi,
                'stt' => $m['thuTu'],
                'phan' => $m['phan'],
                'diem' => $this->dinhDangDiem($m['diemSo']),
                'noi_dung' => $m['cauHoi']->noiDungCauHoi,
                'phuong_an' => $phuongAn,
                'dap_an_dung' => implode(', ', $dapAnDung),
                'cac_y' => array_map(fn ($y) => ['noi_dung' => $y['noi_dung'], 'diem' => $this->dinhDangDiem($y['diem'])], $m['cac_y']),
            ];
        }

        $thoiGian = $deThi->hinhThucThi === 'Vấn đáp'
            ? "Chuẩn bị {$deThi->thoiGianChuanBi} phút, trình bày {$deThi->thoiGianTraLoi} phút"
            : "{$deThi->thoiGianLamBai} phút";

        return [
            'dai_hoc' => (string) config('dethi.dai_hoc'),
            'truong' => (string) config('dethi.ten_truong'),
            'khoa' => (string) config('dethi.ten_khoa'),
            'cap_dao_tao' => (string) config('dethi.cap_dao_tao'),
            'bo_mon' => $boMon?->tenBoMon ?? '',
            'hoc_phan' => (string) $hocPhan?->tenHocPhan,
            'ma_hoc_phan' => (string) $hocPhan?->maHocPhan,
            'ten_de' => $deThi->tenDeThi,
            'ma_de' => $deThi->getKey(),
            'dong_de' => "Đề số {$deThi->getKey()}: {$deThi->tenDeThi}",
            'hinh_thuc' => $deThi->hinhThucThi,
            'thoi_gian' => $thoiGian,
            'hoc_ky' => $suDung?->hocKy,
            'nam_hoc' => $suDung?->namHoc,
            'ngay_thi' => $suDung?->ngaySuDung?->format('d/m/Y'),
            'trang_thai' => $deThi->trangThai,
            'la_ban_nhap' => $deThi->trangThai !== 'Đã duyệt',
            'nguoi_bien_soan' => (string) $deThi->nguoiTao?->hoTen,
            'cau' => $cacCau,
            'so_cau' => count($cacCau),
            'tong_diem' => $this->dinhDangDiem(array_sum(array_map(fn ($m) => $m['diemSo'], $muc))),
        ];
    }

    /**
     * Dữ liệu của một mã đề trắc nghiệm: câu và phương án theo thứ tự đã xáo, đáp án đúng suy ra từ thứ tự đó.
     */
    public function duLieuMaDe(DeThi $deThi, \App\Models\NganHangDeThi\MaDeTracNghiem $maDe, ?SuDungDeThi $suDung = null): array
    {
        $de = $this->duLieu($deThi, $suDung);
        $theoCau = [];
        foreach ($de['cau'] as $c) {
            $theoCau[$c['ma_cau']] = $c;
        }
        $maCauTheoDong = \App\Models\NganHangDeThi\DeThiCauHoi::where('maDeThi', $deThi->getKey())->pluck('maCauHoi', 'maDeThiCauHoi');

        $cau = [];
        foreach ($maDe->maDeCauHois()->orderBy('thuTuCauMoi')->get() as $dong) {
            $goc = $theoCau[$maCauTheoDong[$dong->maDeThiCauHoi] ?? 0] ?? null;
            if (! $goc) {
                continue;
            }
            $theoId = [];
            foreach ($goc['phuong_an'] as $pa) {
                $theoId[$pa['id']] = $pa;
            }
            $phuongAn = [];
            $dung = [];
            foreach (array_values((array) $dong->thuTuDapAn) as $i => $id) {
                if (! isset($theoId[$id])) {
                    continue;
                }
                $nhan = chr(65 + $i);
                $phuongAn[] = ['id' => $id, 'nhan' => $nhan, 'noi_dung' => $theoId[$id]['noi_dung'], 'dung' => $theoId[$id]['dung']];
                if ($theoId[$id]['dung']) {
                    $dung[] = $nhan;
                }
            }
            $cau[] = ['stt' => (int) $dong->thuTuCauMoi, 'phuong_an' => $phuongAn, 'dap_an_dung' => implode(', ', $dung)] + $goc;
            $cau[array_key_last($cau)]['stt'] = (int) $dong->thuTuCauMoi;
        }

        $de['cau'] = $cau;
        $de['ma_de'] = $maDe->kyHieuMa;
        $de['dong_de'] = "Mã đề {$maDe->kyHieuMa}: {$de['ten_de']}";

        return $de;
    }

    public function dinhDangDiem(float $diem): string
    {
        return rtrim(rtrim(number_format($diem, 2, ',', ''), '0'), ',');
    }

    /**
     * Tạo file Word chứa một hoặc nhiều đề. Trả về đường dẫn file tạm.
     *
     * @param  list<array<string, mixed>>  $cacDe  kết quả của duLieu()
     */
    public function taoWord(array $cacDe, string $mau): string
    {
        $docx = new DocxBuilder;
        $dau = true;

        foreach ($cacDe as $de) {
            foreach (($mau === 'ca-hai' ? ['de', 'dap-an'] : [$mau]) as $phan) {
                if (! $dau) {
                    $docx->ngatTrang();
                }
                $dau = false;

                if ($phan === 'de') {
                    $this->wordDe($docx, $de);
                    if (in_array($de['hinh_thuc'], ['Trắc nghiệm', 'Tự luận + Trắc nghiệm'], true)) {
                        $docx->ngatTrang();
                        $this->wordPhieuTraLoiTracNghiem($docx, $de);
                    } elseif ($de['hinh_thuc'] === 'Vấn đáp') {
                        $docx->ngatTrang();
                        $this->wordPhieuChamVanDap($docx, $de);
                    }
                } else {
                    $this->wordDapAn($docx, $de);
                }
            }
        }

        $tam = tempnam(sys_get_temp_dir(), 'dethi').'.docx';
        $docx->luu($tam);

        return $tam;
    }

    /** Phiếu trả lời trắc nghiệm (tờ tô đáp án riêng cho sinh viên) kèm theo đề trắc nghiệm. */
    private function wordPhieuTraLoiTracNghiem(DocxBuilder $docx, array $de): void
    {
        $docx->doan([['PHIẾU TRẢ LỜI TRẮC NGHIỆM', 'b']], ['canh' => 'giua', 'coChu' => 28, 'sau' => 160]);

        $docx->bang([[
            ['noiDung' => [['Mã học phần: ', ''], [(string) $de['ma_hoc_phan'], 'b'], ['   Học phần: ', ''], [(string) $de['hoc_phan'], 'b']]],
            ['noiDung' => [['Ngày thi: ', ''], [$de['ngay_thi'] ?? '..................', 'b'], ['   Mã đề: ', ''], [(string) $de['ma_de'], 'b']]],
        ]], [4750, 4750], true);

        $docx->bang([[
            ['noiDung' => [['Họ và tên SV: .............................................', '']]],
            ['noiDung' => [['Giám thị 1', 'b']], 'tuyChon' => ['canh' => 'giua']],
            ['noiDung' => [['Giám thị 2', 'b']], 'tuyChon' => ['canh' => 'giua']],
        ], [
            ['noiDung' => [['Mã SV: ........................   STT: ..........', '']]],
            ['noiDung' => ''],
            ['noiDung' => ''],
        ]], [5500, 2000, 2000], true);

        $docx->doan([['Chú ý: ', 'bu'], ['Cách chọn: gạch chéo (X) vào ô đã chọn, nếu bỏ chọn thì khoanh tròn và gạch chéo chọn lại. Chỉ được phép chọn lại 01 (một) lần. Ghi lại mã đề trên bảng trả lời (sinh viên nhận điểm 0 nếu không có mã đề kèm theo).', '']], ['truoc' => 160, 'sau' => 160, 'canh' => 'deu']);

        // Đề hỗn hợp: phiếu trả lời chỉ dành cho Phần II - Trắc nghiệm (phan = 2), không gồm câu Tự luận.
        $cauTracNghiem = $de['hinh_thuc'] === 'Tự luận + Trắc nghiệm'
            ? array_values(array_filter($de['cau'], fn ($c) => (int) ($c['phan'] ?? 0) === 2))
            : $de['cau'];

        $soCot = 4; // số khối Câu/A/B/C/D trên một hàng
        $soCau = max(1, count($cauTracNghiem));
        $soHang = (int) ceil($soCau / $soCot);
        $doRongKhoi = (int) floor(9500 / $soCot);
        $oChu = ['canh' => 'giua', 'coChu' => 18];
        $doRong = array_fill(0, $soCot, [(int) ($doRongKhoi * 0.26), (int) ($doRongKhoi * 0.185), (int) ($doRongKhoi * 0.185), (int) ($doRongKhoi * 0.185), (int) ($doRongKhoi * 0.185)]);
        $doRong = array_merge(...$doRong);

        $dauHang = [];
        for ($k = 0; $k < $soCot; $k++) {
            $dauHang[] = ['noiDung' => [['Câu', 'b']], 'tuyChon' => $oChu, 'tieuDe' => true];
            foreach (['A', 'B', 'C', 'D'] as $nhan) {
                $dauHang[] = ['noiDung' => [[$nhan, 'b']], 'tuyChon' => $oChu, 'tieuDe' => true];
            }
        }
        $hang = [$dauHang];

        for ($h = 0; $h < $soHang; $h++) {
            $dong = [];
            for ($k = 0; $k < $soCot; $k++) {
                $stt = $h + $k * $soHang + 1;
                $dong[] = ['noiDung' => $stt <= $soCau ? (string) $stt : '', 'tuyChon' => $oChu];
                foreach (['A', 'B', 'C', 'D'] as $nhan) {
                    $dong[] = ['noiDung' => '', 'tuyChon' => $oChu];
                }
            }
            $hang[] = $dong;
        }

        $docx->bang($hang, $doRong);
    }

    /** Phiếu chấm thi vấn đáp (tờ chấm điểm theo tiêu chí cho giám khảo) kèm theo đề vấn đáp. */
    private function wordPhieuChamVanDap(DocxBuilder $docx, array $de): void
    {
        $docx->doan([['PHIẾU CHẤM THI VẤN ĐÁP', 'b']], ['canh' => 'giua', 'coChu' => 28, 'sau' => 160]);

        $docx->bang([[
            ['noiDung' => [['Mã học phần: ', ''], [(string) $de['ma_hoc_phan'], 'b']]],
            ['noiDung' => [['Họ và tên SV: ...........................................', '']]],
        ], [
            ['noiDung' => [['Học phần: ', ''], [(string) $de['hoc_phan'], 'b']]],
            ['noiDung' => [['Mã SV: ........................   STT: ..........', '']]],
        ], [
            ['noiDung' => [['Ngày thi: ', ''], [$de['ngay_thi'] ?? '..................', 'b']]],
            ['noiDung' => [['ĐỀ SỐ: ', ''], [(string) $de['ma_de'], 'b']]],
        ]], [4750, 4750], true);

        $docx->doan([['I. NỘI DUNG ĐÁNH GIÁ', 'b']], ['truoc' => 160]);
        $docx->doan([['Nội dung trả lời: ', 'b']], ['truoc' => 100, 'sau' => 400]);

        $docx->doan([['II. CHẤM ĐIỂM', 'b']], ['truoc' => 100]);
        $docx->bang([
            [
                ['noiDung' => [['STT', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
                ['noiDung' => [['Tiêu chí đánh giá', 'b']], 'tieuDe' => true],
                ['noiDung' => [['Điểm tối đa', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
                ['noiDung' => [['Điểm chấm', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
            ],
            ...array_map(fn ($i, $ten) => [
                ['noiDung' => (string) ($i + 1), 'tuyChon' => ['canh' => 'giua']],
                ['noiDung' => $ten],
                ['noiDung' => ''],
                ['noiDung' => ''],
            ], array_keys($tieuChi = ['Kiến thức chuyên môn', 'Khả năng trình bày, diễn đạt', 'Tư duy phân tích, lập luận', 'Thái độ, tác phong']), $tieuChi),
            [
                ['noiDung' => ''],
                ['noiDung' => [['Tổng cộng', 'b']], 'tuyChon' => ['canh' => 'phai']],
                ['noiDung' => ''],
                ['noiDung' => ''],
            ],
        ], [700, 5300, 1750, 1750]);

        $docx->doan([['III. NHẬN XÉT CỦA GIẢNG VIÊN', 'b']], ['truoc' => 240]);
        $docx->doan('', ['truoc' => 700]);

        $docx->bang([[
            ['cacDoan' => [[[['Cán bộ chấm thi 1', 'b']], ['canh' => 'giua']], ['(ký, ghi rõ họ tên)', ['canh' => 'giua', 'coChu' => 20]]]],
            ['cacDoan' => [[[['Cán bộ chấm thi 2', 'b']], ['canh' => 'giua']], ['(ký, ghi rõ họ tên)', ['canh' => 'giua', 'coChu' => 20]]]],
        ]], [4750, 4750], false);
    }

    private function wordDauTrang(DocxBuilder $docx, array $de, string $tieuDe): void
    {
        $nho = ['canh' => 'giua', 'coChu' => 24];
        $trai = [];
        if ($de['dai_hoc'] !== '') {
            $trai[] = [[[mb_strtoupper($de['dai_hoc']), 'b']], $nho];
        }
        $trai[] = [[[mb_strtoupper($de['truong']), 'b']], $nho];
        if ($de['khoa'] !== '') {
            $trai[] = [[[mb_strtoupper($de['khoa']), 'b']], $nho];
        }
        if ($de['bo_mon'] !== '') {
            $trai[] = [[['BỘ MÔN '.mb_strtoupper($de['bo_mon']), 'b']], $nho];
        }

        $hocKyNamHoc = $de['hoc_ky']
            ? "HỌC KỲ {$de['hoc_ky']} - NĂM HỌC {$de['nam_hoc']}"
            : 'HỌC KỲ ..... - NĂM HỌC .......... - ..........';

        $phai = [
            [[$tieuDe, 'b']],
            [[$hocKyNamHoc, 'b']],
        ];

        $docx->bang([[
            ['cacDoan' => $trai],
            ['cacDoan' => array_map(fn ($d) => [$d, $nho], $phai)],
        ]], [3700, 5800], false);

        $docx->doan([['Mã học phần: ', ''], [(string) $de['ma_hoc_phan'], 'b'], ['      Tên Học phần: ', ''], [(string) $de['hoc_phan'], 'b']], ['truoc' => 160]);
        $docx->doan([
            ['Hình thức thi: ', ''], [$de['hinh_thuc'], 'b'],
            [($de['hinh_thuc'] === 'Vấn đáp' ? '      Thời gian: ' : '      Thời gian làm bài: '), ''], [$de['thoi_gian'], 'b'],
            ['      Ngày thi: ', ''], [$de['ngay_thi'] ?? '..................', 'b'],
        ]);
        $docx->doan([
            ['Không được sử dụng tài liệu', 'b'],
            ['      Đề thi có: ..... trang', ''],
            ['      Cấp đào tạo: ', ''], [$de['cap_dao_tao'], 'b'],
        ], ['sau' => 160]);

        $nhanDe = in_array($de['hinh_thuc'], ['Trắc nghiệm', 'Tự luận + Trắc nghiệm'], true) ? 'Mã đề: ' : 'ĐỀ SỐ: ';
        $docx->doan([[$nhanDe.$de['ma_de'], 'b']], ['canh' => 'giua', 'sau' => 160]);

        if ($de['la_ban_nhap']) {
            $docx->doan([['(Bản nháp, chưa được phê duyệt - trạng thái: '.$de['trang_thai'].')', 'i']], ['canh' => 'giua', 'coChu' => 22]);
        }
    }

    private function wordDe(DocxBuilder $docx, array $de): void
    {
        $this->wordDauTrang($docx, $de, 'ĐỀ THI KẾT THÚC HỌC PHẦN');

        $huongDan = match ($de['hinh_thuc']) {
            'Trắc nghiệm' => "Chọn một phương án đúng nhất cho mỗi câu. Đề gồm {$de['so_cau']} câu, thang điểm {$de['tong_diem']}.",
            'Tự luận + Trắc nghiệm' => "Phần I làm tự luận, Phần II chọn một phương án đúng nhất cho mỗi câu. Đề gồm {$de['so_cau']} câu, thang điểm {$de['tong_diem']}.",
            default => "Đề gồm {$de['so_cau']} câu, thang điểm {$de['tong_diem']}.",
        };
        $docx->doan([[$huongDan, 'i']], ['truoc' => 120, 'sau' => 120]);

        $phanHienTai = null;
        foreach ($de['cau'] as $c) {
            if ($de['hinh_thuc'] === 'Vấn đáp' && $phanHienTai !== $c['phan']) {
                $phanHienTai = $c['phan'];
                $docx->doan([[$c['phan'] === 1 ? 'Phần 1 - Câu hỏi bắt buộc' : 'Phần 2 - Câu hỏi thêm', 'b']], ['truoc' => 160, 'giuVoiTiep' => true]);
            }
            if ($de['hinh_thuc'] === 'Tự luận + Trắc nghiệm' && $phanHienTai !== $c['phan']) {
                $phanHienTai = $c['phan'];
                $docx->doan([[$c['phan'] === 1 ? 'Phần I - Tự luận' : 'Phần II - Trắc nghiệm', 'b']], ['truoc' => 160, 'giuVoiTiep' => true]);
            }
            $docx->doan([["Câu {$c['stt']}", 'b'], [" ({$c['diem']} điểm). ", 'i'], [$c['noi_dung'], '']], ['truoc' => 100, 'canh' => 'deu', 'giuVoiTiep' => $c['phuong_an'] !== []]);
            foreach ($c['phuong_an'] as $pa) {
                $docx->doan("{$pa['nhan']}. {$pa['noi_dung']}", ['thut' => 567, 'sau' => 20, 'canh' => 'deu']);
            }
        }

        $docx->doan([['Ghi chú:', 'bu']], ['truoc' => 200]);
        $docx->doan('+ Cán bộ coi thi không giải thích gì thêm.', ['sau' => 20]);
        $docx->doan('+ Những yêu cầu khác của GV đối với sinh viên (nếu có).');

        $docx->doan([['--- HẾT ---', 'b']], ['canh' => 'giua', 'truoc' => 240]);
        $docx->bang([[
            ['cacDoan' => [[[['Giảng viên ra đề', 'b']], ['canh' => 'giua']], ['(ký, ghi rõ họ tên)', ['canh' => 'giua', 'coChu' => 20]], ['', ['truoc' => 700]], [$de['nguoi_bien_soan'], ['canh' => 'giua']]]],
            ['cacDoan' => [[[['Duyệt đề', 'b']], ['canh' => 'giua']], ['(ký, ghi rõ họ tên)', ['canh' => 'giua', 'coChu' => 20]]]],
        ]], [4750, 4750], false);
    }

    private function wordDapAn(DocxBuilder $docx, array $de): void
    {
        $this->wordDauTrang($docx, $de, 'ĐÁP ÁN VÀ THANG ĐIỂM');
        $docx->doan([['Tài liệu lưu hành nội bộ, chỉ dùng cho chấm thi và phúc khảo.', 'i']], ['canh' => 'giua', 'coChu' => 22, 'sau' => 120]);

        if ($de['hinh_thuc'] === 'Trắc nghiệm') {
            $docx->bang($this->bangDapAnTracNghiem($de['cau']), [800, 4900, 1200, 1100, 1500]);
        } elseif ($de['hinh_thuc'] === 'Tự luận + Trắc nghiệm') {
            $cauTuLuan = array_values(array_filter($de['cau'], fn ($c) => (int) ($c['phan'] ?? 0) === 1));
            $cauTracNghiem = array_values(array_filter($de['cau'], fn ($c) => (int) ($c['phan'] ?? 0) === 2));

            $docx->doan([['Phần I - Tự luận', 'b']], ['truoc' => 160, 'giuVoiTiep' => true]);
            foreach ($cauTuLuan as $c) {
                $this->wordDapAnTuLuanMotCau($docx, $c);
            }

            $docx->doan([['Phần II - Trắc nghiệm', 'b']], ['truoc' => 200, 'giuVoiTiep' => true]);
            $docx->bang($this->bangDapAnTracNghiem($cauTracNghiem), [800, 4900, 1200, 1100, 1500]);
        } else {
            $phanHienTai = null;
            foreach ($de['cau'] as $c) {
                if ($de['hinh_thuc'] === 'Vấn đáp' && $phanHienTai !== $c['phan']) {
                    $phanHienTai = $c['phan'];
                    $docx->doan([[$c['phan'] === 1 ? 'Phần 1 - Câu hỏi bắt buộc' : 'Phần 2 - Câu hỏi thêm', 'b']], ['truoc' => 160, 'giuVoiTiep' => true]);
                }
                $this->wordDapAnTuLuanMotCau($docx, $c);
            }
        }

        $docx->doan([['Tổng điểm: '.$de['tong_diem'], 'b']], ['truoc' => 160]);
    }

    /** @param  list<array<string, mixed>>  $cau */
    private function bangDapAnTracNghiem(array $cau): array
    {
        $hang = [[
            ['noiDung' => [['Câu', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
            ['noiDung' => [['Nội dung câu hỏi', 'b']], 'tieuDe' => true],
            ['noiDung' => [['Đáp án', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
            ['noiDung' => [['Điểm', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
            ['noiDung' => [['Ghi chú', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
        ]];
        foreach ($cau as $c) {
            $hang[] = [
                ['noiDung' => (string) $c['stt'], 'tuyChon' => ['canh' => 'giua']],
                ['noiDung' => $c['noi_dung']],
                ['noiDung' => [[$c['dap_an_dung'], 'b']], 'tuyChon' => ['canh' => 'giua']],
                ['noiDung' => $c['diem'], 'tuyChon' => ['canh' => 'giua']],
                ['noiDung' => ''],
            ];
        }

        return $hang;
    }

    /** Đáp án một câu tự luận/vấn đáp: nội dung câu rồi bảng điểm từng ý. */
    private function wordDapAnTuLuanMotCau(DocxBuilder $docx, array $c): void
    {
        $docx->doan([["Câu {$c['stt']}", 'b'], [" ({$c['diem']} điểm). ", 'i'], [$c['noi_dung'], '']], ['truoc' => 140, 'canh' => 'deu', 'giuVoiTiep' => true]);

        $hang = [[
            ['noiDung' => [['Ý', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
            ['noiDung' => [['Nội dung đáp án', 'b']], 'tieuDe' => true],
            ['noiDung' => [['Điểm', 'b']], 'tuyChon' => ['canh' => 'giua'], 'tieuDe' => true],
        ]];
        foreach ($c['cac_y'] as $i => $y) {
            $hang[] = [
                ['noiDung' => (string) ($i + 1), 'tuyChon' => ['canh' => 'giua']],
                ['noiDung' => $y['noi_dung']],
                ['noiDung' => $y['diem'], 'tuyChon' => ['canh' => 'giua']],
            ];
        }
        $hang[] = [
            ['noiDung' => ''],
            ['noiDung' => [['Cộng', 'b']], 'tuyChon' => ['canh' => 'phai']],
            ['noiDung' => [[$c['diem'], 'b']], 'tuyChon' => ['canh' => 'giua']],
        ];
        $docx->bang($hang, [700, 7400, 1400]);
    }
}
