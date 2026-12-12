<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\LogsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'nip',
        'role_id',
        'petugas_id',
        'email',
        'password',
        'must_change_password',
    ];

    /**
     * Data petugas yang berkaitan dengan akun login ini (opsional —
     * tidak semua petugas punya akun, dan akun ini bisa juga tanpa petugas).
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Admin (role dengan is_admin = true) selalu punya akses penuh,
     * di luar matrix permission per role.
     *
     * Dibaca dari cache (Role::cachedSummary) supaya sidebar & middleware yang
     * memanggil ini berkali-kali per request tidak query role+permissions
     * berulang-ulang ke database.
     */
    public function isAdmin(): bool
    {
        if (! $this->role_id) {
            return false;
        }

        return (bool) (Role::cachedSummary($this->role_id)['is_admin'] ?? false);
    }

    /**
     * Cek apakah user boleh mengakses modul tertentu (mis. 'sbp', 'lphp').
     */
    public function hasPermission(string $key): bool
    {
        if (! $this->role_id) {
            return false;
        }

        $summary = Role::cachedSummary($this->role_id);

        if (! $summary) {
            return false;
        }

        return $summary['is_admin'] || in_array($key, $summary['permissions'], true);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Pasang password awal acak (wajib diganti saat login berikutnya) dan
     * kembalikan teks aslinya untuk ditampilkan sekali ke admin.
     */
    public function aturPasswordAwal(): string
    {
        $password = self::buatPasswordAwal();

        $this->forceFill(['password' => $password, 'must_change_password' => true])->save();

        return $password;
    }

    /**
     * 10 karakter huruf+angka tanpa karakter yang mirip (0/O, 1/l/I) agar
     * mudah dibacakan/diketik ulang.
     */
    public static function buatPasswordAwal(int $panjang = 10): string
    {
        $karakter = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $hasil = '';
        for ($i = 0; $i < $panjang; $i++) {
            $hasil .= $karakter[random_int(0, strlen($karakter) - 1)];
        }

        return $hasil;
    }
}
