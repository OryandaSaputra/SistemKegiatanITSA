<?php

namespace App\Http\Controllers;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;

class StudentGoogleController extends Controller
{
    public function redirect()
    {
        abort_unless(
            config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'),
            503,
            'Login Google belum dikonfigurasi. Hubungi administrator.'
        );

        return Socialite::driver('google')->scopes(['openid', 'email', 'profile'])->redirect();
    }

    public function callback()
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('login')
                ->withErrors(['google' => 'Autentikasi Google gagal. Periksa koneksi dan konfigurasi OAuth, lalu coba kembali.']);
        }

        $email = mb_strtolower(trim((string) $google->getEmail()));
        $domain = mb_strtolower((string) config('itsa.google_allowed_domain', 'mahasiswa.pcr.ac.id'));
        $verifiedClaim = data_get($google->user, 'verified_email', data_get($google->user, 'email_verified', false));
        $verified = filter_var($verifiedClaim, FILTER_VALIDATE_BOOLEAN);
        $googleId = trim((string) $google->getId());

        if (! $email || ! str_ends_with($email, '@' . $domain)) {
            return redirect()->route('login')
                ->withErrors(['google' => 'Gunakan email mahasiswa dengan domain @' . $domain . '.']);
        }

        if (! $verified || $googleId === '') {
            return redirect()->route('login')
                ->withErrors(['google' => 'Google belum dapat memverifikasi identitas email akun ini.']);
        }

        $result = DB::transaction(function () use ($google, $email, $googleId): array {
            $user = User::query()->where('email', $email)->lockForUpdate()->first();

            if ($user && $user->role !== 'student') {
                return ['error' => 'Email ini telah digunakan untuk role non-mahasiswa.'];
            }

            if ($user && $user->status !== 'active') {
                return ['error' => 'Akun mahasiswa ini belum aktif. Hubungi administrator ITSA.'];
            }

            $googleOwner = User::query()->where('google_id', $googleId)->first();
            if ($googleOwner && (! $user || $googleOwner->id !== $user->id)) {
                return ['error' => 'Identitas Google ini sudah terhubung dengan akun lain. Hubungi administrator ITSA.'];
            }

            $isNewUser = ! $user;
            $user ??= new User(['email' => $email]);

            $user->fill([
                'name' => $google->getName() ?: $google->getNickname() ?: 'Mahasiswa ITSA',
                'google_id' => $googleId,
                'avatar' => $google->getAvatar(),
                'role' => 'student',
                'status' => $isNewUser ? 'active' : $user->status,
            ]);
            $user->save();

            $local = strstr($email, '@', true) ?: '';
            $generation = preg_match('/\d{2}(?=[a-z]{2}$)/i', $local, $matches) ? $matches[0] : null;
            $program = preg_match('/([a-z]{2})$/i', $local, $matches) ? mb_strtolower($matches[1]) : null;

            StudentProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['generation' => $generation, 'study_program' => $program]
            );

            return ['user' => $user];
        }, 3);

        if (isset($result['error'])) {
            return redirect()->route('login')->withErrors(['google' => $result['error']]);
        }

        Auth::login($result['user'], true);
        request()->session()->regenerate();

        return redirect()->route('student.dashboard');
    }
}
