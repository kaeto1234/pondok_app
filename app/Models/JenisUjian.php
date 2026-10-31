<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JenisUjian extends Model
{
    use SoftDeletes;

    protected $table = 'jenis_ujian';

    protected $fillable = ['nama', 'bobot', 'keterangan'];

    public function nilai()
    {
        return $this->hasMany(Nilai::class);
    }
}