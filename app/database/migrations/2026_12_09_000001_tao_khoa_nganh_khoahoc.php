<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cấu trúc: Khoa -> Bộ môn -> Ngành -> Chương trình đào tạo; Khóa học áp dụng cho chương trình.
 * Dữ liệu cũ (khoaQuanLy, khoaHoc dạng chữ) được chuyển thành các dòng ở bảng mới trước khi bỏ cột.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khoa', function (Blueprint $table) {
            $table->bigIncrements('maKhoa');
            $table->string('tenKhoa', 255)->unique();
        });

        Schema::create('khoahoc', function (Blueprint $table) {
            $table->bigIncrements('maKhoaHoc');
            $table->string('tenKhoaHoc', 50)->unique();
        });

        Schema::table('bomon', function (Blueprint $table) {
            $table->unsignedBigInteger('maKhoa')->nullable()->after('tenBoMon');
            $table->foreign('maKhoa')->references('maKhoa')->on('khoa');
        });

        Schema::create('nganh', function (Blueprint $table) {
            $table->bigIncrements('maNganh');
            $table->string('maSoNganh', 20)->nullable()->unique();
            $table->string('tenNganh', 255);
            $table->unsignedBigInteger('maBoMon')->nullable();
            $table->foreign('maBoMon')->references('maBoMon')->on('bomon');
        });

        Schema::table('chuongtrinhdaotao', function (Blueprint $table) {
            $table->unsignedBigInteger('maNganh')->nullable();
            $table->unsignedBigInteger('maKhoaHoc')->nullable();
            $table->foreign('maNganh')->references('maNganh')->on('nganh');
            $table->foreign('maKhoaHoc')->references('maKhoaHoc')->on('khoahoc');
        });

        // --- chuyển dữ liệu cũ ---
        foreach (DB::table('chuongtrinhdaotao')->get() as $ct) {
            $ma = $ct->maChuongTrinhDaoTao;

            $maKhoa = null;
            $tenKhoa = trim((string) $ct->khoaQuanLy);
            if ($tenKhoa !== '') {
                $maKhoa = DB::table('khoa')->where('tenKhoa', $tenKhoa)->value('maKhoa')
                    ?? DB::table('khoa')->insertGetId(['tenKhoa' => $tenKhoa]);
            }

            $maKhoaHoc = null;
            $tenKhoaHoc = trim((string) $ct->khoaHoc);
            if ($tenKhoaHoc !== '' && $tenKhoaHoc !== 'Chưa cập nhật') {
                $maKhoaHoc = DB::table('khoahoc')->where('tenKhoaHoc', $tenKhoaHoc)->value('maKhoaHoc')
                    ?? DB::table('khoahoc')->insertGetId(['tenKhoaHoc' => $tenKhoaHoc]);
            }

            // Bộ môn của ngành: bộ môn có nhiều học phần nhất trong chương trình
            $maBoMon = DB::table('hocphan')->where('maChuongTrinhDaoTao', $ma)->whereNotNull('maBoMon')
                ->select('maBoMon', DB::raw('count(*) as so'))->groupBy('maBoMon')->orderByDesc('so')->value('maBoMon');
            if ($maBoMon && $maKhoa) {
                DB::table('bomon')->where('maBoMon', $maBoMon)->whereNull('maKhoa')->update(['maKhoa' => $maKhoa]);
            }

            // Ngành: tách mã ngành (chuỗi số trong ngoặc) khỏi tên chương trình
            $ten = (string) $ct->tenChuongTrinhDaoTao;
            $maSo = preg_match('/\((\d{5,10})\)/u', $ten, $m) ? $m[1] : null;
            $tenNganh = trim(preg_replace('/\s*\(\d{5,10}\)\s*/u', ' ', $ten));
            $maNganh = ($maSo ? DB::table('nganh')->where('maSoNganh', $maSo)->value('maNganh') : null)
                ?? DB::table('nganh')->insertGetId(['maSoNganh' => $maSo, 'tenNganh' => $tenNganh, 'maBoMon' => $maBoMon]);

            DB::table('chuongtrinhdaotao')->where('maChuongTrinhDaoTao', $ma)->update([
                'maNganh' => $maNganh,
                'maKhoaHoc' => $maKhoaHoc,
            ]);
        }

        Schema::table('chuongtrinhdaotao', function (Blueprint $table) {
            $table->dropColumn(['khoaQuanLy', 'khoaHoc']);
        });
    }

    public function down(): void
    {
        Schema::table('chuongtrinhdaotao', function (Blueprint $table) {
            $table->string('khoaQuanLy', 100)->default('');
            $table->string('khoaHoc', 20)->default('Chưa cập nhật');
        });

        Schema::table('chuongtrinhdaotao', function (Blueprint $table) {
            $table->dropForeign(['maNganh']);
            $table->dropForeign(['maKhoaHoc']);
            $table->dropColumn(['maNganh', 'maKhoaHoc']);
        });
        Schema::dropIfExists('nganh');
        Schema::table('bomon', function (Blueprint $table) {
            $table->dropForeign(['maKhoa']);
            $table->dropColumn('maKhoa');
        });
        Schema::dropIfExists('khoahoc');
        Schema::dropIfExists('khoa');
    }
};
