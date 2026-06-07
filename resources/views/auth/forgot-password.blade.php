<x-guest-layout>
    <h5 class="mb-1" style="color: #1e293b; font-weight: 700;">Parolamı Unuttum</h5>
    <p class="mb-4" style="color: #94a3b8; font-size: 0.82rem;">
        Email adresinizi girin, size parola sıfırlama bağlantısı göndereceğiz.
    </p>

    @if (session('status'))
        <div class="alert alert-success mb-3" style="font-size: 0.82rem;">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="ornek@email.com">
            @error('email')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-envelope me-1"></i> Sıfırlama Bağlantısı Gönder
        </button>

        <div class="text-center mt-3">
            <a href="{{ route('login') }}" style="font-size: 0.82rem;">
                <i class="bi bi-arrow-left me-1"></i> Giriş sayfasına dön
            </a>
        </div>
    </form>
</x-guest-layout>
