<x-guest-layout>
    <h5 class="mb-1" style="color: #1e293b; font-weight: 700;">Parola Onayı</h5>
    <p class="mb-4" style="color: #94a3b8; font-size: 0.82rem;">
        Bu güvenli bir alandır. Devam etmek için lütfen parolanızı onaylayın.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Password -->
        <div class="mb-3">
            <label class="form-label" for="password">Parola</label>
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            @error('password')
                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-check-circle me-1"></i> Onayla
        </button>
    </form>
</x-guest-layout>
