<?php

namespace App\Models\NganHangDeThi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kết quả thẩm định mới nhất của một câu hỏi (Bloom/độ khó đề xuất, độ phân hóa). */
class ThamDinhCauHoi extends Model
{
    protected $table = 'thamdinhcauhoi';

    protected $primaryKey = 'maThamDinh';

    public $timestamps = false;

    protected $fillable = ['maCauHoi', 'bloomDeXuat', 'doKhoDeXuat', 'doPhanHoa', 'lyDo', 'maNhatKyLLM', 'ngayThamDinh'];

    protected function casts(): array
    {
        return ['ngayThamDinh' => 'datetime', 'doPhanHoa' => 'decimal:2'];
    }

    public function cauHoi(): BelongsTo
    {
        return $this->belongsTo(CauHoi::class, 'maCauHoi', 'maCauHoi');
    }
}
