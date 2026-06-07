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

        <!-- Custom CSS -->
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">

        <style>
            body {
                margin: 0;
                padding: 0;
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: #f1f5f9;
            }

            .auth-wrapper {
                display: flex;
                min-height: 100vh;
            }

            .auth-brand-panel {
                width: 42%;
                background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #1e1b4b 100%);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 2rem;
                position: relative;
                overflow: hidden;
            }

            .auth-brand-panel::before {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: radial-gradient(circle at 30% 50%, rgba(99, 102, 241, 0.15) 0%, transparent 50%);
                pointer-events: none;
            }

            .auth-brand-logo {
                position: relative;
                z-index: 1;
                margin-bottom: 1.5rem;
            }

            .auth-brand-text {
                position: relative;
                z-index: 1;
                color: #ffffff;
                font-size: 2.5rem;
                font-weight: 700;
                letter-spacing: -0.5px;
                margin-bottom: 0.75rem;
            }

            .auth-brand-tagline {
                position: relative;
                z-index: 1;
                color: rgba(255, 255, 255, 0.6);
                font-size: 0.95rem;
                font-weight: 400;
            }

            .auth-form-panel {
                flex: 1;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 2rem;
                background: #f1f5f9;
            }

            .auth-form-container {
                width: 100%;
                max-width: 420px;
            }

            .auth-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -4px rgba(0, 0, 0, 0.04);
                padding: 2rem;
            }

            .auth-card .form-control {
                border-radius: 10px;
                border: 1px solid #e2e8f0;
                padding: 0.6rem 0.875rem;
                font-size: 0.875rem;
                transition: all 0.2s ease;
            }

            .auth-card .form-control:focus {
                border-color: #4f46e5;
                box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
                background-color: rgba(79, 70, 229, 0.02);
            }

            .auth-card .form-label {
                font-size: 0.82rem;
                font-weight: 500;
                color: #1e293b;
                margin-bottom: 0.4rem;
            }

            .auth-card .btn-primary {
                background: linear-gradient(135deg, #4f46e5, #4338ca);
                border: none;
                border-radius: 10px;
                padding: 0.65rem 1.5rem;
                font-weight: 600;
                font-size: 0.875rem;
                box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.3);
                transition: all 0.2s ease;
            }

            .auth-card .btn-primary:hover {
                background: linear-gradient(135deg, #4338ca, #3730a3);
                box-shadow: 0 6px 10px -2px rgba(79, 70, 229, 0.4);
                transform: translateY(-1px);
            }

            .auth-card .form-check-input:checked {
                background-color: #4f46e5;
                border-color: #4f46e5;
            }

            .auth-card .form-check-input:focus {
                box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
                border-color: #4f46e5;
            }

            .auth-card a {
                color: #4f46e5;
                text-decoration: none;
                font-weight: 500;
                transition: color 0.2s ease;
            }

            .auth-card a:hover {
                color: #4338ca;
            }

            .auth-copyright {
                text-align: center;
                margin-top: 1.25rem;
                color: #94a3b8;
                font-size: 0.78rem;
            }

            .auth-copyright a {
                color: #64748b;
                text-decoration: none;
                font-weight: 600;
            }

            .auth-copyright a:hover {
                color: #4f46e5;
            }

            /* Mobile brand (shown only on small screens) */
            .auth-mobile-brand {
                display: none;
                text-align: center;
                margin-bottom: 1.5rem;
            }

            .auth-mobile-brand .brand-text {
                color: #1e293b;
                font-size: 1.75rem;
                font-weight: 700;
                letter-spacing: -0.5px;
            }

            @media (max-width: 991.98px) {
                .auth-brand-panel {
                    display: none;
                }

                .auth-form-panel {
                    padding: 1.5rem;
                }

                .auth-mobile-brand {
                    display: block;
                }
            }
        </style>
    </head>
    <body>
        <div class="auth-wrapper">
            <!-- Left Branding Panel (desktop only) -->
            <div class="auth-brand-panel">
                <div class="auth-brand-logo">
                    <svg width="72" height="72" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <ellipse cx="50" cy="48" rx="38" ry="30" fill="url(#capGradAuth)"/>
                        <circle cx="36" cy="40" r="6" fill="rgba(255,255,255,0.35)"/>
                        <circle cx="55" cy="34" r="4.5" fill="rgba(255,255,255,0.25)"/>
                        <circle cx="66" cy="44" r="3.5" fill="rgba(255,255,255,0.2)"/>
                        <circle cx="42" cy="52" r="3" fill="rgba(255,255,255,0.15)"/>
                        <rect x="42" y="58" width="16" height="24" rx="6" fill="url(#stemGradAuth)"/>
                        <ellipse cx="50" cy="84" rx="20" ry="5" fill="#10b981" opacity="0.25"/>
                        <defs>
                            <linearGradient id="capGradAuth" x1="50" y1="18" x2="50" y2="58" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#6366f1"/><stop offset="1" stop-color="#4338ca"/>
                            </linearGradient>
                            <linearGradient id="stemGradAuth" x1="50" y1="58" x2="50" y2="82" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#f1f5f9"/><stop offset="1" stop-color="#cbd5e1"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </div>
                <div class="auth-brand-text">lärksopp</div>
                <div class="auth-brand-tagline">Yönetim Paneli</div>
            </div>

            <!-- Right Form Panel -->
            <div class="auth-form-panel">
                <div class="auth-form-container">
                    <!-- Mobile Brand (shown on small screens) -->
                    <div class="auth-mobile-brand">
                        <svg width="48" height="48" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <ellipse cx="50" cy="48" rx="38" ry="30" fill="url(#capGradMobile)"/>
                            <circle cx="36" cy="40" r="6" fill="rgba(255,255,255,0.35)"/>
                            <circle cx="55" cy="34" r="4.5" fill="rgba(255,255,255,0.25)"/>
                            <circle cx="66" cy="44" r="3.5" fill="rgba(255,255,255,0.2)"/>
                            <rect x="42" y="58" width="16" height="24" rx="6" fill="url(#stemGradMobile)"/>
                            <defs>
                                <linearGradient id="capGradMobile" x1="50" y1="18" x2="50" y2="58" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#6366f1"/><stop offset="1" stop-color="#4338ca"/>
                                </linearGradient>
                                <linearGradient id="stemGradMobile" x1="50" y1="58" x2="50" y2="82" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#f1f5f9"/><stop offset="1" stop-color="#cbd5e1"/>
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="brand-text">lärksopp</div>
                    </div>

                    <!-- Auth Card -->
                    <div class="auth-card">
                        {{ $slot }}
                    </div>

                    <p class="auth-copyright">
                        Copyright &copy; {{ date('Y') }}, Created by
                        <a href="https://miselium.io" target="_blank">Miselium Software</a>
                    </p>
                </div>
            </div>
        </div>

        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
</html>
