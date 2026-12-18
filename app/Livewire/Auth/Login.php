<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Masuk ke Sistem POS')]
class Login extends Component
{
    public string $identity = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): mixed
    {
        $this->validate([
            'identity' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identity.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = Str::transliterate(Str::lower($this->identity).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'identity' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $identity = trim($this->identity);
        $field = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::query()->where($field, $identity)->first();

        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'identity' => 'Email/username atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'identity' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $this->remember);
        session()->regenerate();

        return redirect()->intended(
            $user->isAdmin() ? route('dashboard') : route('pos')
        );
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
