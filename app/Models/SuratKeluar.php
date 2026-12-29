<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SuratKeluar extends Model
{
    use HasFactory;

    // Nama tabel di database (jika nama tabel Anda bentuk plural standar Laravel, baris ini opsional)
    protected $table = 'surat_keluars';

    // Kolom yang diizinkan untuk diisi secara massal (Mass Assignment)
    protected $fillable = [
        'user_id',
        'kode_arsip_id',
        'nomor_manual',
        'nomor_surat',
        'tanggal_surat',
        'tujuan',
        'judul',
        'perihal',
        'file_surat',
        'disposisi', // <-- Tambahkan ini
    ];

    /*
    |--------------------------------------------------------------------------
    | RELASI USER PEMBUAT
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI USER DISPOSISI
    |--------------------------------------------------------------------------
    */

    public function userDisposisi()
    {
        return $this->belongsTo(
            User::class,
            'user_disposisi_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI KODE ARSIP
    |--------------------------------------------------------------------------
    */

    public function kodearsip()
    {
        return $this->belongsTo(
            KodeArsip::class,
            'kode_arsip_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSOR STATUS BADGE
    |--------------------------------------------------------------------------
    */

    public function getStatusBadgeAttribute()
    {

        switch ($this->status) {

            case 'Belum ACC':
                return 'secondary';

            case 'Belum Disposisi':
                return 'warning';

            case 'Sudah Disposisi':
                return 'success';

            default:
                return 'primary';
        }

    }

    public function tujuanUser()
{
    return $this->belongsTo(User::class, 'tujuan'); 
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