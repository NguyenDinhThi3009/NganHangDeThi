<?php

namespace App\Models\NganHangDeThi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuDungDeThi extends Model
{
    protected $table = 'sudungdethi';

    protected $primaryKey = 'maSuDung';

    protected $keyType = 'int';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = [
        'maDeThi',
        'maDeDuPhong',
        'hocKy',
        'namHoc',
        'ngaySuDung',
    ];

    protected function casts(): array
    {
        return [
            'ngaySuDung' => 'date',
        ];
    }

    public function deThi(): BelongsTo
    {
        return $this->belongsTo(DeThi::class, 'maDeThi', 'maDeThi');
    }

    /** Đề dự phòng của ca thi (nếu đã chọn) — dùng khi đề chính thức gặp sự cố. */
    public function deDuPhong(): BelongsTo
    {
        return $this->belongsTo(DeThi::class, 'maDeDuPhong', 'maDeThi');
    }

    public function maDeTracNghiems(): HasMany
    {
        return $this->hasMany(MaDeTracNghiem::class, 'maSuDung', 'maSuDung')->where('loai', 'Chính thức');
    }

    /** Mã đề trắc nghiệm của đề dự phòng (nếu đề dự phòng là hình thức Trắc nghiệm). */
    public function maDeTracNghiemsDuPhong(): HasMany
    {
        return $this->hasMany(MaDeTracNghiem::class, 'maSuDung', 'maSuDung')->where('loai', 'Dự phòng');
    }
}
