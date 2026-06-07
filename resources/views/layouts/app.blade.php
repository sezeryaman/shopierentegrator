<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>lärksopp</title>
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' fill='none'%3E%3Cellipse cx='50' cy='48' rx='38' ry='30' fill='%234f46e5'/%3E%3Cdefs%3E%3ClinearGradient id='g' x1='50' y1='18' x2='50' y2='58' gradientUnits='userSpaceOnUse'%3E%3Cstop stop-color='%236366f1'/%3E%3Cstop offset='1' stop-color='%234338ca'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cellipse cx='50' cy='48' rx='38' ry='30' fill='url(%23g)'/%3E%3Ccircle cx='36' cy='40' r='6' fill='rgba(255,255,255,0.35)'/%3E%3Ccircle cx='55' cy='34' r='4.5' fill='rgba(255,255,255,0.25)'/%3E%3Ccircle cx='66' cy='44' r='3.5' fill='rgba(255,255,255,0.2)'/%3E%3Crect x='42' y='58' width='16' height='24' rx='6' fill='%23cbd5e1'/%3E%3C/svg%3E">

        <!-- Google Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;450;500;600;700&display=swap" rel="stylesheet">

        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        
        <!-- Bootstrap Icons -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
        
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        
        <!-- Custom CSS -->
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">

        @stack('styles')
    </head>
    <body>
        @auth
        <div class="app-wrapper">
            <!-- Sidebar Overlay (mobile) -->
            <div class="sidebar-overlay" id="sidebarOverlay"></div>

            <!-- Sidebar -->
            <aside class="app-sidebar" id="appSidebar">
                <div class="sidebar-brand">
                    <svg width="24" height="24" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <ellipse cx="50" cy="48" rx="38" ry="30" fill="url(#capGradSb)"/>
                        <circle cx="36" cy="40" r="6" fill="rgba(255,255,255,0.35)"/>
                        <circle cx="55" cy="34" r="4.5" fill="rgba(255,255,255,0.25)"/>
                        <circle cx="66" cy="44" r="3.5" fill="rgba(255,255,255,0.2)"/>
                        <circle cx="42" cy="52" r="3" fill="rgba(255,255,255,0.15)"/>
                        <rect x="42" y="58" width="16" height="24" rx="6" fill="url(#stemGradSb)"/>
                        <ellipse cx="50" cy="84" rx="20" ry="5" fill="#10b981" opacity="0.25"/>
                        <defs>
                            <linearGradient id="capGradSb" x1="50" y1="18" x2="50" y2="58" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#6366f1"/><stop offset="1" stop-color="#4338ca"/>
                            </linearGradient>
                            <linearGradient id="stemGradSb" x1="50" y1="58" x2="50" y2="82" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#f1f5f9"/><stop offset="1" stop-color="#cbd5e1"/>
                            </linearGradient>
                        </defs>
                    </svg>
                    <span class="brand-text">lärksopp</span>
                </div>

                <nav class="sidebar-nav">
                    <div class="nav-section">Ana Menü</div>

                    <div class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>

                    <div class="nav-section">Yönetim</div>

                    <div class="nav-item {{ request()->routeIs('shopier.products.*') || request()->routeIs('products.*') || request()->routeIs('suppliers.*') ? 'open' : '' }}">
                        <a href="#" class="nav-link submenu-toggle {{ request()->routeIs('shopier.products.*') || request()->routeIs('products.*') || request()->routeIs('suppliers.*') ? 'active' : '' }}">
                            <i class="bi bi-box-seam-fill"></i>
                            <span>Ürünler</span>
                        </a>
                        <ul class="nav-submenu">
                            <li class="nav-item">
                                <a href="{{ route('shopier.products.grouped') }}" class="nav-link {{ request()->routeIs('shopier.products.*') ? 'active' : '' }}">
                                    <span>Ürün Listesi</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('suppliers.index') }}" class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                                    <span>Tedarikçiler</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="nav-item">
                        <a href="{{ route('discounts.index') }}" class="nav-link {{ request()->routeIs('discounts.*') ? 'active' : '' }}">
                            <i class="bi bi-percent"></i>
                            <span>İndirimler</span>
                        </a>
                    </div>

                    <div class="nav-item">
                        <a href="{{ route('optimization.dashboard') }}" class="nav-link {{ request()->routeIs('optimization.dashboard') || request()->routeIs('optimization.run') ? 'active' : '' }}">
                            <i class="bi bi-lightning-charge-fill"></i>
                            <span>Optimizasyon</span>
                        </a>
                    </div>

                    <div class="nav-section">Satış</div>

                    <div class="nav-item {{ request()->routeIs('orders.*') || request()->routeIs('refunds.*') ? 'open' : '' }}">
                        <a href="#" class="nav-link submenu-toggle {{ request()->routeIs('orders.*') || request()->routeIs('refunds.*') ? 'active' : '' }}">
                            <i class="bi bi-cart-check-fill"></i>
                            <span>Siparişler</span>
                        </a>
                        <ul class="nav-submenu">
                            <li class="nav-item">
                                <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                                    <span>Sipariş Listesi</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('refunds.index') }}" class="nav-link {{ request()->routeIs('refunds.*') ? 'active' : '' }}">
                                    <span>İadeler</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="nav-item">
                        <a href="{{ route('shippings.index') }}" class="nav-link {{ request()->routeIs('shippings.*') ? 'active' : '' }}">
                            <i class="bi bi-truck"></i>
                            <span>Kargo Yönetimi</span>
                        </a>
                    </div>

                    <div class="nav-item">
                        <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-line-fill"></i>
                            <span>Raporlama</span>
                        </a>
                    </div>
                </nav>

                <div class="sidebar-footer">
                    <div class="user-info">
                        <div class="user-avatar">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="user-name">{{ Auth::user()->name }}</div>
                            <div class="user-role">{{ Auth::user()->position ?? 'Yönetici' }}</div>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Main Content -->
            <div class="app-main">
                <!-- Header -->
                <header class="app-header">
                    <div class="header-left">
                        <button class="sidebar-toggle" id="sidebarToggle" type="button">
                            <i class="bi bi-list"></i>
                        </button>
                    </div>
                    <div class="header-right">
                        <div class="dropdown">
                            <a href="#" class="dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i>
                                {{ Auth::user()->name }}
                                <i class="bi bi-chevron-down" style="font-size: 0.7em;"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                        <i class="bi bi-person me-2"></i>Profil
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i>Çıkış Yap
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </header>

                <!-- Page Content -->
                <main class="app-content">
                    @if ($errors->any())
                        <div class="mb-3">
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif
                    @yield('content')
                </main>
            </div>
        </div>
        @else
        <main>
            @yield('content')
        </main>
        @endauth

        <!-- jQuery -->
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        
        <!-- SweetAlert2 CSS and JS -->
        <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
        
        <!-- Select2 CSS and JS -->
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var toggle = document.getElementById('sidebarToggle');
            var sidebar = document.getElementById('appSidebar');
            var overlay = document.getElementById('sidebarOverlay');

            if (toggle && sidebar && overlay) {
                toggle.addEventListener('click', function() {
                    sidebar.classList.toggle('show');
                    overlay.classList.toggle('show');
                });

                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                });
            }

            document.querySelectorAll('.submenu-toggle').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    this.closest('.nav-item').classList.toggle('open');
                });
            });
        });
        </script>
        
        @stack('scripts')
    </body>
</html>
