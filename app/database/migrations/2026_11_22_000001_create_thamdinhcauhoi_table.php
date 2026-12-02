<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kết quả thẩm định câu hỏi bằng LLM (UC-06): Bloom và độ khó chỉ ĐỀ XUẤT (giảng viên chọn có áp dụng hay không),
 * độ phân hóa ghi thẳng vào cauhoi.doPhanHoa. Mỗi câu giữ kết quả mới nhất. Đồng thời tạo mẫu prompt thẩm định mặc định.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thamdinhcauhoi', function (Blueprint $table) {
            $table->bigIncrements('maThamDinh');
            $table->unsignedBigInteger('maCauHoi')->unique();
            $table->string('bloomDeXuat', 30)->nullable();      // Remember... hoặc "Chưa xác định"
            $table->string('doKhoDeXuat', 20)->nullable();
            $table->decimal('doPhanHoa', 3, 2)->nullable();
            $table->text('lyDo')->nullable();
            $table->unsignedBigInteger('maNhatKyLLM')->nullable();
            $table->dateTime('ngayThamDinh');

            $table->foreign('maCauHoi')->references('maCauHoi')->on('cauhoi');
            $table->foreign('maNhatKyLLM')->references('maNhatKyLLM')->on('nhatkygoillm');
        });

        if (! DB::table('mauprompt')->where('loaiTacVu', 'Thẩm định')->exists()) {
            DB::table('mauprompt')->insert([
                'loaiTacVu' => 'Thẩm định',
                'phienBan' => 1,
                'noiDungPrompt' => 'Bạn là chuyên gia khảo thí đại học, thành thạo thang nhận thức Bloom (bản sửa đổi 2001) và đo lường giáo dục. '
                    .'Nhiệm vụ: thẩm định từng câu hỏi thi do người dùng đưa, dựa trên nội dung câu hỏi, đáp án và chuẩn đầu ra học phần (CLO). '
                    .'Với mỗi câu, xác định cấp độ Bloom phù hợp (Remember, Understand, Apply, Analyze, Evaluate, Create) theo động từ và yêu cầu tư duy thực sự '
                    .'của câu hỏi; nếu không đủ thông tin để phân loại thì trả về "Chưa xác định". '
                    .'Ước lượng độ khó (Dễ, Trung bình hoặc Khó) và độ phân hóa là số thực từ 0 đến 1 '
                    .'(càng gần 1 càng phân biệt tốt sinh viên giỏi với sinh viên yếu; câu quá dễ hoặc nhập nhằng thì thấp). '
                    .'Giải thích ngắn gọn bằng tiếng Việt (tối đa 2 câu). '
                    .'Luôn trả lời bằng MỘT đối tượng JSON hợp lệ, không kèm markdown.',
                'dangSuDung' => true,
                'ngayTao' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('thamdinhcauhoi');
        DB::table('mauprompt')->where('loaiTacVu', 'Thẩm định')->where('phienBan', 1)->delete();
    }
};
