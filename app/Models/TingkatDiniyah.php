<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TingkatDiniyah extends Model
{
    use SoftDeletes;

    protected $table = 'tingkat_diniyah';

    protected $fillable = ['nama_tingkat', 'urutan', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function santriTingkat()
    {
        return $this->hasMany(SantriTingkat::class, 'tingkat_id');
    }

    public function kurikulum()
    {
        return $this->hasMany(Kurikulum::class, 'tingkat_diniyah_id');
    }
}