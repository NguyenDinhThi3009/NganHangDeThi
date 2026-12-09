<?php

namespace App\Models\NganHangDeThi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nganh extends Model
{
    protected $table = 'nganh';

    protected $primaryKey = 'maNganh';

    protected $keyType = 'int';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = ['maSoNganh', 'tenNganh', 'maBoMon'];

    public function boMon(): BelongsTo
    {
        return $this->belongsTo(BoMon::class, 'maBoMon', 'maBoMon');
    }

    public function chuongTrinhs(): HasMany
    {
        return $this->hasMany(ChuongTrinhDaoTao::class, 'maNganh', 'maNganh');
    }

    /** "Công nghệ thông tin (7480201)" */
    public function tenDayDu(): string
    {
        return $this->tenNganh.($this->maSoNganh ? ' ('.$this->maSoNganh.')' : '');
    }
}
