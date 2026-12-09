<?php

namespace App\Models\NganHangDeThi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Khoa extends Model
{
    protected $table = 'khoa';

    protected $primaryKey = 'maKhoa';

    protected $keyType = 'int';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = ['tenKhoa'];

    public function boMons(): HasMany
    {
        return $this->hasMany(BoMon::class, 'maKhoa', 'maKhoa');
    }
}
