<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class Arsip extends Model
{
    use HasFactory;

    protected $table = 'arsips';

    // Tambahkan 'nomor_registrasi' di sini
    protected $fillable = [

        'kode_arsip',
        'nomor_registrasi',
        'nama_arsip',
        'tanggal_arsip',
        'kategori',
        'file_arsip',
    
        'retensi_tahun',
        'tanggal_kadaluarsa',
    
    ];

    
    /**
     * Relasi ke KodeArsip berdasarkan kolom 'kode_arsip' yang mencocokkan kolom 'kode' di tabel kode_arsips
     */
    public function kodearsip()
    {
        return $this->belongsTo(KodeArsip::class, 'kode_arsip', 'kode');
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