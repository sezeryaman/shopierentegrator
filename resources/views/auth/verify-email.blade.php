<x-guest-layout>
    <h5 class="mb-1" style="color: #1e293b; font-weight: 700;">Email Doğrulama</h5>
    <p class="mb-4" style="color: #94a3b8; font-size: 0.82rem;">
        Kaydınız için teşekkürler! Başlamadan önce, size az önce gönderdiğimiz bağlantıya tıklayarak email adresinizi doğrulayabilir misiniz? Emaili almadıysanız, size yeni bir tane gönderebiliriz.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success mb-3" style="font-size: 0.82rem;">
            Kayıt sırasında verdiğiniz email adresine yeni bir doğrulama bağlantısı gönderildi.
        </div>
    @endif

    <div class="d-flex align-items-center justify-content-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-envelope me-1"></i> Tekrar Gönder
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary" style="font-size: 0.82rem;">
                Çıkış Yap
            </button>
        </form>
    </div>
</x-guest-layout>
