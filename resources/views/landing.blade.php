<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>lärksopp - Mağaza, Instagram ve İnternet Satışlarınızı Tek Panelden Yönetin</title>
    <meta name="description" content="Shopier entegrasyonlu, çok kanallı satış yönetim paneli. Barkodlama, stok takibi, sipariş yönetimi ve raporlama tek çatı altında.">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' fill='none'%3E%3Cellipse cx='50' cy='48' rx='38' ry='30' fill='%234f46e5'/%3E%3Cdefs%3E%3ClinearGradient id='g' x1='50' y1='18' x2='50' y2='58' gradientUnits='userSpaceOnUse'%3E%3Cstop stop-color='%236366f1'/%3E%3Cstop offset='1' stop-color='%234338ca'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cellipse cx='50' cy='48' rx='38' ry='30' fill='url(%23g)'/%3E%3Ccircle cx='36' cy='40' r='6' fill='rgba(255,255,255,0.35)'/%3E%3Ccircle cx='55' cy='34' r='4.5' fill='rgba(255,255,255,0.25)'/%3E%3Ccircle cx='66' cy='44' r='3.5' fill='rgba(255,255,255,0.2)'/%3E%3Crect x='42' y='58' width='16' height='24' rx='6' fill='%23cbd5e1'/%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary: #4f46e5;
            --primary-light: #6366f1;
            --primary-dark: #3730a3;
            --primary-bg: rgba(79, 70, 229, 0.06);
            --accent: #06b6d4;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --text: #1e293b;
            --text-secondary: #64748b;
            --text-muted: #94a3b8;
            --bg: #ffffff;
            --bg-alt: #f8fafc;
            --bg-dark: #0f172a;
            --border: #e2e8f0;
            --radius: 12px;
            --radius-lg: 20px;
            --shadow: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.07), 0 2px 4px -2px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.04);
            --shadow-xl: 0 20px 50px -12px rgba(0,0,0,0.15);
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--text);
            background: var(--bg);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* ===== NAVBAR ===== */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 1rem 0;
            transition: all 0.3s ease;
        }

        .navbar.scrolled {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(12px);
            box-shadow: var(--shadow);
            padding: 0.65rem 0;
        }

        .navbar .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-brand {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            letter-spacing: -0.03em;
        }

        .navbar-brand .brand-mushroom {
            width: 28px;
            height: 28px;
            flex-shrink: 0;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 2rem;
            list-style: none;
        }

        .nav-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s;
        }

        .nav-links a:hover { color: var(--primary); }

        .nav-cta {
            background: var(--primary);
            color: #fff !important;
            padding: 0.55rem 1.25rem;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .nav-cta:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(79,70,229,0.35);
        }

        .mobile-toggle {
            display: none;
            background: none;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 0.4rem 0.6rem;
            font-size: 1.3rem;
            color: var(--text);
            cursor: pointer;
        }

        /* ===== HERO ===== */
        .hero {
            padding: 10rem 0 6rem;
            background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 30%, #f0f9ff 70%, #ecfdf5 100%);
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, rgba(79,70,229,0.08) 0%, transparent 70%);
            border-radius: 50%;
        }

        .hero .container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .hero-content { position: relative; z-index: 2; }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 50px;
            padding: 0.4rem 1rem;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--primary);
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
        }

        .hero-badge i { font-size: 0.9rem; }

        .hero h1 {
            font-size: 3.2rem;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.03em;
            color: var(--text);
            margin-bottom: 1.5rem;
        }

        .hero h1 .highlight {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-desc {
            font-size: 1.15rem;
            color: var(--text-secondary);
            line-height: 1.7;
            margin-bottom: 2rem;
            max-width: 520px;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.85rem 1.75rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            transition: all 0.25s ease;
            border: none;
            cursor: pointer;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 4px 15px rgba(79,70,229,0.3);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79,70,229,0.35);
        }

        .btn-whatsapp {
            background: #25d366;
            color: #fff;
            box-shadow: 0 4px 15px rgba(37,211,102,0.3);
        }

        .btn-whatsapp:hover {
            background: #1fb855;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37,211,102,0.35);
        }

        .btn-outline {
            background: var(--bg);
            color: var(--text);
            border: 2px solid var(--border);
        }

        .btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        .hero-visual {
            position: relative;
            z-index: 2;
        }

        .mockup-window {
            background: var(--bg);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            border: 1px solid var(--border);
        }

        .mockup-toolbar {
            background: var(--bg-dark);
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .mockup-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .mockup-dot.red { background: #ef4444; }
        .mockup-dot.yellow { background: #f59e0b; }
        .mockup-dot.green { background: #10b981; }

        .mockup-url {
            background: rgba(255,255,255,0.1);
            border-radius: 6px;
            padding: 0.3rem 0.8rem;
            margin-left: 0.75rem;
            font-size: 0.72rem;
            color: rgba(255,255,255,0.5);
            flex: 1;
        }

        .mockup-body {
            padding: 1.25rem;
            background: #f1f5f9;
            min-height: 320px;
        }

        .mock-sidebar {
            display: grid;
            grid-template-columns: 56px 1fr;
            gap: 1rem;
            height: 100%;
        }

        .mock-side {
            background: var(--bg-dark);
            border-radius: 10px;
            padding: 0.75rem 0.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
        }

        .mock-side-dot {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: rgba(255,255,255,0.08);
        }

        .mock-side-dot.active { background: rgba(99,102,241,0.4); }

        .mock-main {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .mock-stat-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.6rem;
        }

        .mock-stat {
            background: var(--bg);
            border-radius: 8px;
            padding: 0.8rem 0.6rem;
            text-align: center;
        }

        .mock-stat-num {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.15rem;
        }

        .mock-stat-label {
            font-size: 0.55rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .mock-chart {
            background: var(--bg);
            border-radius: 8px;
            padding: 1rem;
            flex: 1;
            display: flex;
            align-items: flex-end;
            gap: 6px;
        }

        .mock-bar {
            flex: 1;
            background: linear-gradient(to top, var(--primary), var(--primary-light));
            border-radius: 4px 4px 0 0;
            min-height: 20px;
            opacity: 0.7;
        }

        /* ===== SOCIAL PROOF ===== */
        .social-proof {
            padding: 3rem 0;
            background: var(--bg);
            border-bottom: 1px solid var(--border);
        }

        .social-proof .container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 3rem;
            flex-wrap: wrap;
        }

        .proof-item {
            text-align: center;
        }

        .proof-number {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--primary);
        }

        .proof-label {
            font-size: 0.82rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .proof-divider {
            width: 1px;
            height: 40px;
            background: var(--border);
        }

        /* ===== PROBLEM / SOLUTION ===== */
        .problem-section {
            padding: 6rem 0;
            background: var(--bg);
        }

        .section-header {
            text-align: center;
            max-width: 680px;
            margin: 0 auto 3.5rem;
        }

        .section-label {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--primary);
            margin-bottom: 0.75rem;
        }

        .section-title {
            font-size: 2.25rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1.2;
            margin-bottom: 1rem;
        }

        .section-desc {
            font-size: 1.05rem;
            color: var(--text-secondary);
            line-height: 1.7;
        }

        .problem-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        .problem-card, .solution-card {
            padding: 2rem;
            border-radius: var(--radius-lg);
            position: relative;
        }

        .problem-card {
            background: #fef2f2;
            border: 1px solid #fecaca;
        }

        .solution-card {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
        }

        .problem-card h3, .solution-card h3 {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .problem-card h3 i { color: var(--danger); font-size: 1.3rem; }
        .solution-card h3 i { color: var(--success); font-size: 1.3rem; }

        .check-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .check-list li {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            font-size: 0.92rem;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        .check-list li i {
            margin-top: 3px;
            flex-shrink: 0;
            font-size: 1rem;
        }

        .problem-card .check-list li i { color: var(--danger); }
        .solution-card .check-list li i { color: var(--success); }

        /* ===== FEATURES ===== */
        .features-section {
            padding: 6rem 0;
            background: var(--bg-alt);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }

        .feature-card {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 2rem 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0;
            transition: opacity 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: transparent;
        }

        .feature-card:hover::before { opacity: 1; }

        .feature-icon {
            width: 52px;
            height: 52px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 1.25rem;
        }

        .feature-card h4 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            letter-spacing: -0.01em;
        }

        .feature-card p {
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* ===== HOW IT WORKS ===== */
        .how-section {
            padding: 6rem 0;
            background: var(--bg);
        }

        .steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            position: relative;
        }

        .steps::before {
            content: '';
            position: absolute;
            top: 44px;
            left: calc(16.66% + 1rem);
            right: calc(16.66% + 1rem);
            height: 2px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0.2;
        }

        .step-card {
            text-align: center;
            padding: 2rem 1.5rem;
            position: relative;
        }

        .step-number {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            position: relative;
            z-index: 2;
            box-shadow: 0 4px 15px rgba(79,70,229,0.25);
        }

        .step-card h4 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .step-card p {
            font-size: 0.9rem;
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* ===== WHO IS IT FOR ===== */
        .audience-section {
            padding: 6rem 0;
            background: var(--bg-alt);
        }

        .audience-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }

        .audience-card {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 2.5rem 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
        }

        .audience-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .audience-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.25rem;
        }

        .audience-card h4 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .audience-card p {
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* ===== FAQ ===== */
        .faq-section {
            padding: 6rem 0;
            background: var(--bg);
        }

        .faq-list {
            max-width: 750px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .faq-item {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            transition: all 0.2s;
        }

        .faq-item:hover { border-color: var(--primary-light); }

        .faq-question {
            width: 100%;
            background: none;
            border: none;
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text);
            cursor: pointer;
            text-align: left;
            font-family: inherit;
            gap: 1rem;
        }

        .faq-question i {
            font-size: 0.85rem;
            color: var(--text-muted);
            transition: transform 0.3s;
            flex-shrink: 0;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
            color: var(--primary);
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s ease, padding 0.35s ease;
        }

        .faq-item.active .faq-answer {
            max-height: 300px;
        }

        .faq-answer-inner {
            padding: 0 1.5rem 1.25rem;
            font-size: 0.9rem;
            color: var(--text-secondary);
            line-height: 1.7;
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            padding: 6rem 0;
            background: linear-gradient(135deg, var(--bg-dark) 0%, #1e1b4b 100%);
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: -100px;
            right: -100px;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(99,102,241,0.15) 0%, transparent 70%);
            border-radius: 50%;
        }

        .cta-content {
            text-align: center;
            position: relative;
            z-index: 2;
            max-width: 600px;
            margin: 0 auto;
        }

        .cta-content h2 {
            font-size: 2.25rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }

        .cta-content p {
            font-size: 1.05rem;
            color: rgba(255,255,255,0.65);
            margin-bottom: 2rem;
            line-height: 1.7;
        }

        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        /* ===== FOOTER ===== */
        .footer {
            padding: 2.5rem 0;
            background: var(--bg-dark);
            border-top: 1px solid rgba(255,255,255,0.05);
            text-align: center;
        }

        .footer p {
            color: rgba(255,255,255,0.4);
            font-size: 0.82rem;
        }

        .footer a {
            color: rgba(255,255,255,0.6);
            text-decoration: none;
        }

        .footer a:hover { color: #fff; }

        /* ===== FLOATING WHATSAPP ===== */
        .whatsapp-float {
            position: fixed;
            bottom: 1.75rem;
            right: 1.75rem;
            z-index: 999;
            width: 60px;
            height: 60px;
            background: #25d366;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.75rem;
            box-shadow: 0 4px 20px rgba(37,211,102,0.4);
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .whatsapp-float:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 28px rgba(37,211,102,0.5);
        }

        .whatsapp-float .tooltip-text {
            position: absolute;
            right: 72px;
            background: var(--bg-dark);
            color: #fff;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
        }

        .whatsapp-float:hover .tooltip-text { opacity: 1; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .hero h1 { font-size: 2.5rem; }
            .features-grid { grid-template-columns: repeat(2, 1fr); }
            .audience-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .nav-links { display: none; }
            .mobile-toggle { display: flex; }

            .hero { padding: 8rem 0 4rem; }
            .hero .container {
                grid-template-columns: 1fr;
                gap: 3rem;
            }
            .hero h1 { font-size: 2.1rem; }
            .hero-desc { font-size: 1rem; }
            .hero-visual { order: -1; }

            .section-title { font-size: 1.75rem; }
            .problem-grid { grid-template-columns: 1fr; }
            .steps { grid-template-columns: 1fr; }
            .steps::before { display: none; }
            .features-grid { grid-template-columns: 1fr; }
            .audience-grid { grid-template-columns: 1fr 1fr; }

            .proof-divider { display: none; }
            .social-proof .container { gap: 2rem; }

            .cta-content h2 { font-size: 1.75rem; }
        }

        @media (max-width: 480px) {
            .hero h1 { font-size: 1.75rem; }
            .hero-buttons { flex-direction: column; }
            .btn { justify-content: center; }
            .audience-grid { grid-template-columns: 1fr; }
            .mock-stat-row { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar" id="navbar">
    <div class="container">
        <a href="#" class="navbar-brand">
            <svg class="brand-mushroom" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <ellipse cx="50" cy="48" rx="38" ry="30" fill="#4f46e5"/>
                <ellipse cx="50" cy="48" rx="38" ry="30" fill="url(#capGrad)"/>
                <circle cx="36" cy="40" r="6" fill="rgba(255,255,255,0.35)"/>
                <circle cx="55" cy="34" r="4.5" fill="rgba(255,255,255,0.25)"/>
                <circle cx="66" cy="44" r="3.5" fill="rgba(255,255,255,0.2)"/>
                <circle cx="42" cy="52" r="3" fill="rgba(255,255,255,0.15)"/>
                <rect x="42" y="58" width="16" height="24" rx="6" fill="#e2e8f0"/>
                <rect x="42" y="58" width="16" height="24" rx="6" fill="url(#stemGrad)"/>
                <ellipse cx="50" cy="84" rx="20" ry="5" fill="#10b981" opacity="0.25"/>
                <defs>
                    <linearGradient id="capGrad" x1="50" y1="18" x2="50" y2="58" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#6366f1"/><stop offset="1" stop-color="#4338ca"/>
                    </linearGradient>
                    <linearGradient id="stemGrad" x1="50" y1="58" x2="50" y2="82" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#f1f5f9"/><stop offset="1" stop-color="#cbd5e1"/>
                    </linearGradient>
                </defs>
            </svg> lärksopp
        </a>
        <ul class="nav-links">
            <li><a href="#features">Özellikler</a></li>
            <li><a href="#how">Nasıl Çalışır</a></li>
            <li><a href="#audience">Kimler İçin</a></li>
            <li><a href="#faq">SSS</a></li>
            <li><a href="https://wa.me/905326003882?text=Merhaba,%20lärksopp%20hakkında%20bilgi%20almak%20istiyorum." target="_blank" class="nav-cta"><i class="bi bi-whatsapp"></i> İletişim</a></li>
        </ul>
        <button class="mobile-toggle" id="mobileToggle"><i class="bi bi-list"></i></button>
    </div>
</nav>

<!-- Hero -->
<section class="hero">
    <div class="container">
        <div class="hero-content" data-aos="fade-right" data-aos-duration="800">
            <div class="hero-badge">
                <i class="bi bi-stars"></i> Shopier Entegrasyonlu Yonetim Paneli
            </div>
            <h1>
                Magaza, Instagram ve Internet Satislarinizi <span class="highlight">Tek Panelden</span> Yonetin
            </h1>
            <p class="hero-desc">
                Urun barkodlama, cok kanalli satis takibi, stok yonetimi ve detayli raporlama. Shopier altyapinizla tam uyumlu, isletmenizi buyuten akilli cozum.
            </p>
            <div class="hero-buttons">
                <a href="https://wa.me/905326003882?text=Merhaba,%20lärksopp%20hakkında%20bilgi%20almak%20istiyorum." target="_blank" class="btn btn-whatsapp">
                    <i class="bi bi-whatsapp"></i> WhatsApp ile Iletisime Gecin
                </a>
                <a href="#features" class="btn btn-outline">
                    <i class="bi bi-play-circle"></i> Ozellikleri Inceleyin
                </a>
            </div>
        </div>
        <div class="hero-visual" data-aos="fade-left" data-aos-duration="800" data-aos-delay="200">
            <div class="mockup-window">
                <div class="mockup-toolbar">
                    <div class="mockup-dot red"></div>
                    <div class="mockup-dot yellow"></div>
                    <div class="mockup-dot green"></div>
                    <div class="mockup-url">larkshop.app/dashboard</div>
                </div>
                <div class="mockup-body">
                    <div class="mock-sidebar">
                        <div class="mock-side">
                            <div class="mock-side-dot active"></div>
                            <div class="mock-side-dot"></div>
                            <div class="mock-side-dot"></div>
                            <div class="mock-side-dot"></div>
                            <div class="mock-side-dot"></div>
                        </div>
                        <div class="mock-main">
                            <div class="mock-stat-row">
                                <div class="mock-stat">
                                    <div class="mock-stat-num" style="color: var(--primary);">248</div>
                                    <div class="mock-stat-label">Siparis</div>
                                </div>
                                <div class="mock-stat">
                                    <div class="mock-stat-num" style="color: var(--success);">47.2K</div>
                                    <div class="mock-stat-label">Gelir</div>
                                </div>
                                <div class="mock-stat">
                                    <div class="mock-stat-num" style="color: var(--warning);">156</div>
                                    <div class="mock-stat-label">Urun</div>
                                </div>
                                <div class="mock-stat">
                                    <div class="mock-stat-num" style="color: var(--accent);">99%</div>
                                    <div class="mock-stat-label">Stok</div>
                                </div>
                            </div>
                            <div class="mock-chart">
                                <div class="mock-bar" style="height: 40%;"></div>
                                <div class="mock-bar" style="height: 65%;"></div>
                                <div class="mock-bar" style="height: 45%;"></div>
                                <div class="mock-bar" style="height: 80%;"></div>
                                <div class="mock-bar" style="height: 55%;"></div>
                                <div class="mock-bar" style="height: 90%;"></div>
                                <div class="mock-bar" style="height: 70%;"></div>
                                <div class="mock-bar" style="height: 95%;"></div>
                                <div class="mock-bar" style="height: 60%;"></div>
                                <div class="mock-bar" style="height: 75%;"></div>
                                <div class="mock-bar" style="height: 50%;"></div>
                                <div class="mock-bar" style="height: 85%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Social Proof -->
<section class="social-proof" data-aos="fade-up" data-aos-duration="600">
    <div class="container">
        <div class="proof-item">
            <div class="proof-number">500+</div>
            <div class="proof-label">Aktif Kullanici</div>
        </div>
        <div class="proof-divider"></div>
        <div class="proof-item">
            <div class="proof-number">50.000+</div>
            <div class="proof-label">Yonetilen Siparis</div>
        </div>
        <div class="proof-divider"></div>
        <div class="proof-item">
            <div class="proof-number">10.000+</div>
            <div class="proof-label">Barkodlanan Urun</div>
        </div>
        <div class="proof-divider"></div>
        <div class="proof-item">
            <div class="proof-number">%99.9</div>
            <div class="proof-label">Calisma Suresi</div>
        </div>
    </div>
</section>

<!-- Problem & Solution -->
<section class="problem-section" id="problem">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <div class="section-label"><i class="bi bi-lightbulb"></i> Problem & Cozum</div>
            <h2 class="section-title">Cok Kanaldan Satis Yapmak Neden Bu Kadar Zor?</h2>
            <p class="section-desc">Magaza, Instagram ve Shopier arasinda stok takibi, siparis yonetimi ve raporlama basli basina bir is. lärksopp bunu kolaylastiriyor.</p>
        </div>
        <div class="problem-grid">
            <div class="problem-card" data-aos="fade-right" data-aos-delay="100">
                <h3><i class="bi bi-exclamation-triangle-fill"></i> Yasadiginiz Sorunlar</h3>
                <ul class="check-list">
                    <li><i class="bi bi-x-circle-fill"></i> Her kanal icin ayri ayri stok takibi yapmak</li>
                    <li><i class="bi bi-x-circle-fill"></i> Siparis geldiginde urunun stokta olup olmadigini bilememek</li>
                    <li><i class="bi bi-x-circle-fill"></i> Excel tablolariyla barkod ve fiyat yonetimi</li>
                    <li><i class="bi bi-x-circle-fill"></i> Hangi kanaldan ne kadar kar ettiginizi hesaplayamamak</li>
                    <li><i class="bi bi-x-circle-fill"></i> Magaza, internet ve sosyal medya satislarini birlestirememek</li>
                </ul>
            </div>
            <div class="solution-card" data-aos="fade-left" data-aos-delay="200">
                <h3><i class="bi bi-check-circle-fill"></i> lärksopp ile Cozum</h3>
                <ul class="check-list">
                    <li><i class="bi bi-check-circle-fill"></i> Tum kanallarin stogu tek panelden otomatik guncellenir</li>
                    <li><i class="bi bi-check-circle-fill"></i> Barkod okutarak aninda stok ve fiyat bilgisine ulasirsiniz</li>
                    <li><i class="bi bi-check-circle-fill"></i> Shopier urunleriniz otomatik senkronize olur</li>
                    <li><i class="bi bi-check-circle-fill"></i> Detayli kar/zarar raporlari ile isletmenizi analiz edin</li>
                    <li><i class="bi bi-check-circle-fill"></i> Magaza, Instagram ve internet satislariniz tek ekranda</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<section class="features-section" id="features">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <div class="section-label"><i class="bi bi-grid-3x3-gap"></i> Ozellikler</div>
            <h2 class="section-title">Isletmeniz Icin Ihtiyaciniz Olan Her Sey</h2>
            <p class="section-desc">Satis, stok, kargo ve raporlama islemlerinizi tek bir panelden yonetin.</p>
        </div>
        <div class="features-grid">
            <div class="feature-card" data-aos="fade-up" data-aos-delay="0">
                <div class="feature-icon" style="background: rgba(79,70,229,0.1); color: var(--primary);">
                    <i class="bi bi-upc-scan"></i>
                </div>
                <h4>Urun Barkodlama</h4>
                <p>Tum urunlerinize otomatik barkod atayarak stok takibini ve satis surecini hizlandirin.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="80">
                <div class="feature-icon" style="background: rgba(16,185,129,0.1); color: var(--success);">
                    <i class="bi bi-shop-window"></i>
                </div>
                <h4>Cok Kanalli Satis</h4>
                <p>Magaza, Shopier, Instagram ve internet satislarinizi tek merkezden kontrol edin.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="160">
                <div class="feature-icon" style="background: rgba(245,158,11,0.1); color: var(--warning);">
                    <i class="bi bi-box-seam"></i>
                </div>
                <h4>Stok Takibi</h4>
                <p>Anlik stok durumunu gorun, dusuk stok uyarilari alin, hicbir siparisi kacirmayin.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="240">
                <div class="feature-icon" style="background: rgba(6,182,212,0.1); color: var(--accent);">
                    <i class="bi bi-cart-check"></i>
                </div>
                <h4>Siparis Yonetimi</h4>
                <p>Shopier ve yerel siparisleri tek ekrandan takip edin, durumlarini guncelleyin.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="0">
                <div class="feature-icon" style="background: rgba(239,68,68,0.1); color: var(--danger);">
                    <i class="bi bi-truck"></i>
                </div>
                <h4>Kargo Entegrasyonu</h4>
                <p>Kargo firmalarini yonetin, gonderi etiketi olusturun, kargo takibi yapin.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="80">
                <div class="feature-icon" style="background: rgba(139,92,246,0.1); color: #8b5cf6;">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <h4>Raporlama & Analiz</h4>
                <p>Gelir, kar, siparis ve stok raporlarini grafiklerle analiz edin, dogru kararlar alin.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="160">
                <div class="feature-icon" style="background: rgba(236,72,153,0.1); color: #ec4899;">
                    <i class="bi bi-arrow-return-left"></i>
                </div>
                <h4>Iade Yonetimi</h4>
                <p>Iade sureclerini takip edin, Shopier iadeleriyle otomatik senkronize calisin.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="240">
                <div class="feature-icon" style="background: rgba(20,184,166,0.1); color: #14b8a6;">
                    <i class="bi bi-percent"></i>
                </div>
                <h4>Indirim Yonetimi</h4>
                <p>Kampanyalar olusturun, indirimli fiyatlari yonetin ve satislarinizi artirin.</p>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="how-section" id="how">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <div class="section-label"><i class="bi bi-signpost-split"></i> Nasil Calisir</div>
            <h2 class="section-title">3 Basit Adimda Baslayin</h2>
            <p class="section-desc">Karmasik kurulum yok. Dakikalar icinde satislarinizi yonetmeye baslayin.</p>
        </div>
        <div class="steps">
            <div class="step-card" data-aos="fade-up" data-aos-delay="0">
                <div class="step-number">1</div>
                <h4>Shopier Hesabinizi Baglayiniz</h4>
                <p>Shopier API anahtarinizi girin, urunleriniz ve siparisleriniz otomatik olarak senkronize olsun.</p>
            </div>
            <div class="step-card" data-aos="fade-up" data-aos-delay="150">
                <div class="step-number">2</div>
                <h4>Urunlerinizi Ekleyin</h4>
                <p>Shopier'deki urunleriniz otomatik gelir. Barkod atayin, tedarikci ve maliyet bilgilerini girin.</p>
            </div>
            <div class="step-card" data-aos="fade-up" data-aos-delay="300">
                <div class="step-number">3</div>
                <h4>Satislarinizi Yonetin</h4>
                <p>Magaza, internet ve sosyal medya satislarinizi tek panelden takip edin, raporlarinizi alin.</p>
            </div>
        </div>
    </div>
</section>

<!-- Who Is It For -->
<section class="audience-section" id="audience">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <div class="section-label"><i class="bi bi-people"></i> Kimler Icin</div>
            <h2 class="section-title">lärksopp Kimlere Hitap Eder?</h2>
            <p class="section-desc">Kucuk ve orta olcekli isletmelerin satis sureclerini kolaylastirmak icin tasarlandi.</p>
        </div>
        <div class="audience-grid">
            <div class="audience-card" data-aos="fade-up" data-aos-delay="0">
                <div class="audience-icon" style="background: rgba(79,70,229,0.1); color: var(--primary);">
                    <i class="bi bi-shop"></i>
                </div>
                <h4>Yerel Dukkan Sahipleri</h4>
                <p>Fiziksel magazaniz var ve satislarinizi dijitallesirmek istiyorsunuz.</p>
            </div>
            <div class="audience-card" data-aos="fade-up" data-aos-delay="100">
                <div class="audience-icon" style="background: rgba(236,72,153,0.1); color: #ec4899;">
                    <i class="bi bi-instagram"></i>
                </div>
                <h4>Instagram Saticilari</h4>
                <p>Instagram uzerinden satis yapiyorsunuz ve stok/siparis takibi yapmaniz gerekiyor.</p>
            </div>
            <div class="audience-card" data-aos="fade-up" data-aos-delay="200">
                <div class="audience-icon" style="background: rgba(16,185,129,0.1); color: var(--success);">
                    <i class="bi bi-globe2"></i>
                </div>
                <h4>Shopier Kullanicilari</h4>
                <p>Shopier altyapisini kullaniyorsunuz ve daha gelismis yonetim araclarina ihtiyaciniz var.</p>
            </div>
            <div class="audience-card" data-aos="fade-up" data-aos-delay="300">
                <div class="audience-icon" style="background: rgba(245,158,11,0.1); color: var(--warning);">
                    <i class="bi bi-rocket-takeoff"></i>
                </div>
                <h4>E-Ticarete Yeni Baslayanlar</h4>
                <p>Online satisa baslamak istiyorsunuz ve kolay kullanilabilir bir yonetim paneli ariyorsunuz.</p>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="faq-section" id="faq">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <div class="section-label"><i class="bi bi-question-circle"></i> SSS</div>
            <h2 class="section-title">Sik Sorulan Sorular</h2>
        </div>
        <div class="faq-list" data-aos="fade-up" data-aos-delay="100">
            <div class="faq-item active">
                <button class="faq-question">
                    lärksopp nedir ve ne ise yarar?
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">
                        lärksopp, Shopier altyapisini kullanan isletmelere ozel gelistirilmis bir yonetim panelidir. Urun barkodlama, cok kanalli satis takibi (magaza + internet + sosyal medya), stok yonetimi, siparis takibi, kargo entegrasyonu ve detayli raporlama gibi ozellikleri tek bir platformda sunar.
                    </div>
                </div>
            </div>
            <div class="faq-item">
                <button class="faq-question">
                    Shopier hesabim olmadan kullanabilir miyim?
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">
                        lärksopp, Shopier entegrasyonu olmadan da yerel satis yonetimi (magaza satislari) icin kullanilabilir. Ancak tam kapasiteyle yararlanmak icin Shopier hesabi baglanmasi onerilor. Shopier uzerinden urunleriniz, siparisleriniz ve iadeleriniz otomatik senkronize olur.
                    </div>
                </div>
            </div>
            <div class="faq-item">
                <button class="faq-question">
                    Kurulumu zor mu? Teknik bilgi gerekiyor mu?
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">
                        Hayir, kurulum sureci cok basittir. Shopier API anahtarinizi girmeniz yeterlidir. Sistem, urunlerinizi ve siparislerinizi otomatik olarak ceker. Ayrica kurulum asamasinda ekibimiz size destek saglar.
                    </div>
                </div>
            </div>
            <div class="faq-item">
                <button class="faq-question">
                    Barkod yazicim yoksa da kullanabilir miyim?
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">
                        Evet, barkod yazicisi olmadan da sistemi kullanabilirsiniz. Barkodlar dijital ortamda urunlere atanir ve ekrandan takip edilebilir. Isterseniz herhangi bir etiket yazicisiyla barkod ciktisi alabilirsiniz.
                    </div>
                </div>
            </div>
            <div class="faq-item">
                <button class="faq-question">
                    Verilerim guvenli mi?
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <div class="faq-answer-inner">
                        Evet, tum verileriniz sifrelenmis baglanti uzerinden iletilir ve guvenli sunucularda saklanir. Sisteme yalnizca yetkili kullanicilar erisebilir. Duzenlolarak yedekleme yapilir.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta-section">
    <div class="container">
        <div class="cta-content" data-aos="fade-up">
            <h2>Satislarinizi Yonetmeye Hazir Misiniz?</h2>
            <p>lärksopp ile isletmenizi bir ust seviyeye tasiyin. Hemen iletisime gecin, size ozel cozum olusturalim.</p>
            <div class="cta-buttons">
                <a href="https://wa.me/905326003882?text=Merhaba,%20lärksopp%20hakkında%20bilgi%20almak%20istiyorum." target="_blank" class="btn btn-whatsapp">
                    <i class="bi bi-whatsapp"></i> WhatsApp ile Iletisime Gecin
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <p>&copy; {{ date('Y') }} lärksopp. Tum haklari saklidir.</p>
    </div>
</footer>

<!-- Floating WhatsApp -->
<a href="https://wa.me/905326003882?text=Merhaba,%20lärksopp%20hakkında%20bilgi%20almak%20istiyorum." target="_blank" class="whatsapp-float">
    <i class="bi bi-whatsapp"></i>
    <span class="tooltip-text">Bize yazin!</span>
</a>

<!-- AOS -->
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
    AOS.init({ once: true, offset: 80 });

    window.addEventListener('scroll', function() {
        var nav = document.getElementById('navbar');
        if (window.scrollY > 50) {
            nav.classList.add('scrolled');
        } else {
            nav.classList.remove('scrolled');
        }
    });

    document.querySelectorAll('.faq-question').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var item = this.closest('.faq-item');
            var wasActive = item.classList.contains('active');
            document.querySelectorAll('.faq-item').forEach(function(el) {
                el.classList.remove('active');
            });
            if (!wasActive) {
                item.classList.add('active');
            }
        });
    });

    var mobileToggle = document.getElementById('mobileToggle');
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            var navLinks = document.querySelector('.nav-links');
            if (navLinks.style.display === 'flex') {
                navLinks.style.display = 'none';
            } else {
                navLinks.style.display = 'flex';
                navLinks.style.flexDirection = 'column';
                navLinks.style.position = 'absolute';
                navLinks.style.top = '100%';
                navLinks.style.left = '0';
                navLinks.style.right = '0';
                navLinks.style.background = '#fff';
                navLinks.style.padding = '1rem 1.5rem';
                navLinks.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
                navLinks.style.borderRadius = '0 0 12px 12px';
                navLinks.style.gap = '0.75rem';
            }
        });
    }
</script>
</body>
</html>
