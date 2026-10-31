<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JenisBerkas extends Model
{
    use SoftDeletes;

    protected $table = 'jenis_berkas';

    protected $fillable = ['nama', 'tipe_file', 'ukuran_maksimal'];

    public function berkasTahunAjaran()
    {
        return $this->hasMany(BerkasTahunAjaran::class);
    }
}