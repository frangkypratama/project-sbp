<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Membuat akun admin dari terminal, atau memulihkan akses admin (NIP yang sudah
 * ada dijadikan admin & password-nya direset) bila tidak ada admin yang bisa login.
 */
class P2Admin extends Command
{
    protected $signature = 'p2:admin
        {nip? : NIP admin (dipakai sebagai username)}
        {--nama= : Nama admin (wajib untuk akun baru)}
        {--password= : Password (min. 8 karakter); kosongkan agar dibuat acak & wajib diganti saat login}
        {--timpa : Bila NIP sudah ada: jadikan admin & reset password-nya tanpa bertanya}';

    protected $description = 'Buat akun admin baru, atau jadikan akun yang sudah ada admin & reset password-nya';

    public function handle(): int
    {
        $adminRole = Role::query()->where('is_admin', true)->orderBy('id')->first();
        if (! $adminRole) {
            $this->components->error('Role admin tidak ditemukan. Jalankan dulu: php artisan p2:install');

            return self::FAILURE;
        }

        $interaktif = $this->input->isInteractive();
        $nip = $this->argument('nip') ?? ($interaktif ? $this->ask('NIP admin (dipakai sebagai username)') : null);
        $nip = $nip === null ? null : preg_replace('/\s+/', '', $nip); // sama dengan normalisasi saat login

        $user = $nip ? User::query()->where('nip', $nip)->first() : null;

        if ($user) {
            $peran = $user->role?->label ?? 'tanpa role';
            $this->components->warn("NIP {$nip} sudah dipakai akun \"{$user->name}\" ({$peran}).");

            $setuju = $this->option('timpa')
                || ($interaktif && $this->confirm('Jadikan akun ini admin dan reset password-nya?', false));
            if (! $setuju) {
                $this->line('  Tidak ada perubahan. Pakai --timpa untuk melakukannya tanpa bertanya.');

                return self::FAILURE;
            }
        }

        $nama = $user?->name ?? $this->option('nama') ?? ($interaktif ? $this->ask('Nama admin') : null);
        $password = $this->option('password');
        if ($password === null && $interaktif) {
            $password = $this->secret('Password (minimal 8 karakter; kosongkan agar dibuat acak)') ?: null;
        }

        $validator = Validator::make(
            ['nip' => $nip, 'nama' => $nama, 'password' => $password],
            [
                'nip' => ['required', 'string', 'max:20'],
                'nama' => ['required', 'string', 'max:255'],
                'password' => ['nullable', 'string', 'min:8', Rule::notIn([(string) $nip])],
            ],
            ['password.not_in' => 'Password tidak boleh sama dengan NIP.'],
            ['nip' => 'NIP', 'nama' => 'Nama', 'password' => 'Password'],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->components->error($pesan);
            }
            $this->line('  Contoh: php artisan p2:admin 199001012020121001 --nama="Nama Admin"');

            return self::FAILURE;
        }

        $user ??= new User(['name' => $nama, 'nip' => $nip]);
        $user->role_id = $adminRole->id;
        $baru = ! $user->exists;

        if ($password === null) {
            $passwordAwal = $user->aturPasswordAwal();
        } else {
            $user->forceFill(['password' => $password, 'must_change_password' => false])->save();
        }

        $this->components->info(($baru ? 'Akun admin dibuat' : 'Akun dijadikan admin & password direset').". NIP: {$nip}");
        if (isset($passwordAwal)) {
            $this->components->warn("Password awal: {$passwordAwal}  (hanya ditampilkan sekali, wajib diganti saat login pertama)");
        }

        return self::SUCCESS;
    }
}
