<x-guest-layout>
    <h5 class="mb-1" style="color: #1e293b; font-weight: 700;">Kayıt Ol</h5>
    <p class="mb-4" style="color: #94a3b8; font-size: 0.82rem;">Yeni bir hesap oluşturun</p>

    @error('register')
        <div class="alert alert-warning mb-3" style="font-size: 0.82rem;">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ $message }}
        </div>
    @enderror

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div class="mb-3">
            <label class="form-label" for="name">Ad Soyad</label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            @error('name')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <!-- Email Address -->
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="ornek@email.com">
            @error('email')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label class="form-label" for="password">Parola</label>
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="new-password" placeholder="••••••••">
            @error('password')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Parola Tekrar</label>
            <input type="password" class="form-control @error('password_confirmation') is-invalid @enderror" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••">
            @error('password_confirmation')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex align-items-center justify-content-between mt-4">
            <a href="{{ route('login') }}" style="font-size: 0.82rem;">
                Zaten hesabım var
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-person-plus me-1"></i> Kayıt Ol
            </button>
        </div>
    </form>
</x-guest-layout>
