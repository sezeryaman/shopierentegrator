<x-guest-layout>
    <h5 class="mb-1" style="color: #1e293b; font-weight: 700;">Parola Sıfırla</h5>
    <p class="mb-4" style="color: #94a3b8; font-size: 0.82rem;">Yeni parolanızı belirleyin</p>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
            @error('email')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label class="form-label" for="password">Yeni Parola</label>
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="new-password" placeholder="••••••••">
            @error('password')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Parola Tekrar</label>
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••">
        </div>

        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-shield-lock me-1"></i> Parolayı Sıfırla
        </button>
    </form>
</x-guest-layout>
