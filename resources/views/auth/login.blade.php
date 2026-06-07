<x-guest-layout>
    <h5 class="mb-1" style="color: #1e293b; font-weight: 700;">Giriş Yap</h5>
    <p class="mb-4" style="color: #94a3b8; font-size: 0.82rem;">Hesabınıza giriş yapın</p>

    @if (session('status'))
        <div class="alert alert-success mb-3" style="font-size: 0.82rem;">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="ornek@email.com">
            @error('email')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label class="form-label" for="password">Parola</label>
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            @error('password')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <!-- Remember Me & Forgot Password -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember_me">
                <label class="form-check-label" for="remember_me" style="font-size: 0.82rem; color: #64748b;">
                    Beni hatırla
                </label>
            </div>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" style="font-size: 0.82rem;">
                    Parolamı unuttum
                </a>
            @endif
        </div>

        <!-- Submit -->
        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-box-arrow-in-right me-1"></i> Giriş Yap
        </button>
    </form>
</x-guest-layout>
