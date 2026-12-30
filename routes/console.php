<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('api:token {email : Penanda pemilik token} {--name=api : Nama token} {--days=365 : Masa berlaku; 0 berarti tanpa batas}', function (string $email) {
    $input = ['email' => $email, 'name' => $this->option('name'), 'days' => $this->option('days')];
    $validator = Validator::make($input, [
        'email' => ['required', 'email', 'max:255'],
        'name' => ['required', 'string', 'max:255'],
        'days' => ['required', 'integer', 'min:0', 'max:3650'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    // Sandi acak hanya untuk mengisi kolom wajib; tidak pernah ditampilkan atau dipakai.
    $user = User::firstOrCreate(['email' => $email], ['name' => $email, 'password' => Str::random(64)]);
    $days = (int) $input['days'];
    $token = $user->createToken($input['name'], ['*'], $days > 0 ? now()->addDays($days) : null);

    $this->info('Simpan token ini sekarang; tidak akan ditampilkan lagi.');
    $this->line($token->plainTextToken);

    return 0;
})->purpose('Membuat token API');

Artisan::command('api:token:revoke {email : Pemilik token}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error('Tidak ada pemilik token dengan email itu.');

        return 1;
    }

    $this->info($user->tokens()->delete().' token dicabut.');

    return 0;
})->purpose('Mencabut semua token API milik satu email');
