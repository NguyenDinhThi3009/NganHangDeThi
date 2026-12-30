<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hỗ trợ hình thức thi hỗn hợp "Tự luận + Trắc nghiệm":
 * - chitietmatran.loaiCauHoi: cho mỗi dòng ma trận biết nên lấy câu Tự luận hay Trắc nghiệm khi
 *   đề dùng hình thức hỗn hợp (null = dùng theo hình thức chung của đề, như trước đây).
 * - dethi.hinhThucThi: "Tự luận + Trắc nghiệm" dài hơn 20 ký tự nên phải mở rộng cột.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chitietmatran', function (Blueprint $table) {
            $table->string('loaiCauHoi', 20)->nullable()->after('doKho');
        });

        Schema::table('dethi', function (Blueprint $table) {
            $table->string('hinhThucThi', 30)->change();
        });
    }

    public function down(): void
    {
        Schema::table('chitietmatran', function (Blueprint $table) {
            $table->dropColumn('loaiCauHoi');
        });

        Schema::table('dethi', function (Blueprint $table) {
            $table->string('hinhThucThi', 20)->change();
        });
    }
};
