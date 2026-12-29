<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class Agenda extends Model
{
    use HasFactory;

    protected $fillable = [

        'surat_masuk_id',
        'user_id',
        'nama_kegiatan',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'tempat',
        'materi',
        'penyelenggara',
        'status',
        'keterangan',
    
        'hasil_kegiatan',
        'hasil_materi',
        'catatan',
        'dokumentasi',
    
        'kursi',
        'meja',
        'proyektor',
        'mic',
        'sound_system',
        'kabel_roll',
        'lainnya',
    
    ];

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id');
    }


    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function scopeScopedByUnit(Builder $query): Builder
{
    $user = Auth::user();

    if (! $user) {
        return $query->whereRaw('1 = 0');
    }

    // Admin (1) & Camat (2) bisa melihat semua unit
    if (in_array((int) $user->role_id, [1, 2], true)) {
        return $query;
    }

    // Kasubag/Kasi (3) & Petugas (4) dikunci ke unit kerjanya
    if (empty($user->unit_kerja_id)) {
        return $query->whereRaw('1 = 0');
    }

    return $query->where($this->getTable() . '.unit_kerja_id', $user->unit_kerja_id);
}
}