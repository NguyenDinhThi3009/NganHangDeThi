<?php

namespace App\Models\NganHangDeThi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KhoaHoc extends Model
{
    protected $table = 'khoahoc';

    protected $primaryKey = 'maKhoaHoc';

    protected $keyType = 'int';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = ['tenKhoaHoc'];

    public function chuongTrinhs(): HasMany
    {
        return $this->hasMany(ChuongTrinhDaoTao::class, 'maKhoaHoc', 'maKhoaHoc');
    }
}
