<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Saksi extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    public const STATUS_OPTIONS = ['Saksi', 'Kuasa'];

    protected $table = 'saksi';

    protected $fillable = [
        'sbp_id',
        'nama',
        'jenis_identitas',
        'nomor_identitas',
        'jenis_kelamin',
        'pekerjaan',
        'tempat_lahir',
        'tanggal_lahir',
        'status',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
    ];

    public function sbp()
    {
        return $this->belongsTo(Sbp::class);
    }
}
