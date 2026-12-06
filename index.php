
<?php
require_once __DIR__ . '/config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Explore Philippine reef fish, marine biodiversity, conservation status, and species distribution with PinoyDex.">

    <title>PinoyDex | Philippine Reef Fish Database</title>

    <!-- Existing stylesheet -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest" defer></script>

    <style>
        /* ========================================
           DESIGN SYSTEM
        ======================================== */

        :root {
            --ocean-dark: #071e2d;
            --ocean-navy: #0b3c49;
            --teal: #0d9488;
            --teal-dark: #0f766e;
            --aqua: #5eead4;
            --surface: #f4f8fa;
            --white: #ffffff;
            --text: #183744;
            --muted: #647884;
            --border: #e0e9ed;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body.pinoydex-home {
            margin: 0;
            background: var(--surface);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .pinoydex-home h1,
        .pinoydex-home h2,
        .pinoydex-home h3,
        .pinoydex-home p {
            margin: 0;
        }

        .pinoydex-home a {
            text-decoration: none;
        }

        .pd-container {
            width: min(1200px, calc(100% - 64px));
            margin-inline: auto;
        }

        .pinoydex-home a:focus-visible,
        .pinoydex-home button:focus-visible {
            outline: 3px solid var(--teal);
            outline-offset: 5px;
        }

        /* ========================================
           NAVIGATION
        ======================================== */

        .pd-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.97);
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(16px);
        }

        .pd-navbar {
            min-height: 82px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
        }

        .pd-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .pd-brand-icon {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            background: var(--ocean-navy);
            color: var(--aqua);
            border-radius: 13px;
        }

        .pd-brand-icon svg {
            width: 27px;
            height: 27px;
        }

        .pd-brand-name {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
            color: var(--ocean-dark);
            line-height: 1.2;
        }

        .pd-brand-name span {
            color: var(--teal);
        }

        .pd-brand-caption {
            display: block;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 1.1px;
            color: var(--muted);
            margin-top: 4px;
        }

        .pd-nav {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .pd-nav a {
            position: relative;
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .pd-nav a:hover,
        .pd-nav a.active {
            color: var(--teal-dark);
        }

        .pd-nav a.active::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: -13px;
            height: 3px;
            background: var(--teal);
            border-radius: 3px;
        }

        .pd-nav .pd-admin {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 19px;
            color: var(--ocean-navy);
            border: 1px solid var(--border);
            border-radius: 9px;
            transition: 0.25s ease;
        }

        .pd-nav .pd-admin:hover {
            background: var(--ocean-navy);
            color: var(--white);
            border-color: var(--ocean-navy);
        }

        .pd-admin svg {
            width: 16px;
            height: 16px;
        }

        .pd-menu-toggle {
            display: none;
            background: transparent;
            border: 0;
            color: var(--ocean-dark);
            padding: 10px;
            cursor: pointer;
        }

        /* ========================================
           HERO SECTION
        ======================================== */

        .pd-hero {
            position: relative;
            min-height: 660px;
            display: flex;
            align-items: center;
            isolation: isolate;
            overflow: hidden;
            background-color: var(--ocean-dark);
            background-image:
                url("https://images.unsplash.com/photo-1546026423-cc4642628d2b?auto=format&fit=crop&w=2400&q=85");
            background-size: cover;
            background-position: center;
        }

        .pd-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background: linear-gradient(
                90deg,
                rgba(3, 23, 35, 0.97) 0%,
                rgba(3, 30, 44, 0.88) 32%,
                rgba(3, 35, 49, 0.48) 70%,
                rgba(3, 35, 49, 0.22) 100%
            );
        }

        .pd-hero-content {
            max-width: 800px;
            padding: 100px 0 130px;
        }

        .pd-hero-label {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 9px 15px;
            border: 1px solid rgba(94, 234, 212, 0.35);
            background: rgba(13, 148, 136, 0.15);
            border-radius: 50px;
            color: var(--aqua);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.4px;
            margin-bottom: 27px;
        }

        .pd-hero-label svg {
            width: 16px;
            height: 16px;
        }

        .pd-hero h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(40px, 5.3vw, 72px);
            line-height: 1.12;
            letter-spacing: -2.5px;
            font-weight: 800;
            color: var(--white);
            margin-bottom: 26px;
        }

        .pd-hero h1 span {
            color: var(--aqua);
        }

        .pd-hero-description {
            max-width: 610px;
            color: #d0e1e8;
            font-size: 17px;
            line-height: 1.9;
            margin-bottom: 35px !important;
        }

        .pd-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        .pd-btn {
            min-height: 54px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 11px;
            padding: 15px 24px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 700;
            transition: 0.25s ease;
        }

        .pd-btn svg {
            width: 19px;
            height: 19px;
        }

        .pd-btn-primary {
            background: var(--teal-dark);
            color: var(--white);
            border: 1px solid var(--teal);
        }

        .pd-btn-primary:hover {
            background: #115e59;
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
        }

        .pd-btn-outline {
            color: var(--white);
            border: 1px solid rgba(255, 255, 255, 0.45);
            background: rgba(255, 255, 255, 0.07);
            backdrop-filter: blur(8px);
        }

        .pd-btn-outline:hover {
            background: rgba(255, 255, 255, 0.16);
            transform: translateY(-3px);
        }

        /* ========================================
           INFORMATION STRIP
        ======================================== */

        .pd-info-wrapper {
            position: relative;
            z-index: 5;
            margin-top: -48px;
        }

        .pd-info-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 28px 15px;
            box-shadow: 0 12px 40px rgba(7, 30, 45, 0.08);
        }

        .pd-info-item {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            padding: 10px 20px;
        }

        .pd-info-item:not(:last-child) {
            border-right: 1px solid var(--border);
        }

        .pd-info-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: #e8f7f4;
            color: var(--teal-dark);
            border-radius: 12px;
        }

        .pd-info-item h3 {
            color: var(--ocean-dark);
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .pd-info-item p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        /* ========================================
           INTRODUCTION
        ======================================== */

        .pd-intro {
            padding: 105px 0 60px;
            text-align: center;
        }

        .pd-section-label {
            display: inline-block;
            color: var(--teal-dark);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 17px;
        }

        .pd-section-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(28px, 3.3vw, 43px);
            line-height: 1.3;
            font-weight: 800;
            letter-spacing: -1.5px;
            color: var(--ocean-dark);
            margin-bottom: 20px !important;
        }

        .pd-section-description {
            max-width: 760px;
            margin: 0 auto !important;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.9;
        }

        /* ========================================
           FEATURE CARDS
        ======================================== */

        .pd-features {
            padding-bottom: 100px;
        }

        .pd-feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .pd-feature-card {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            padding: 32px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px;
            transition: 0.3s ease;
        }

        .pd-feature-card:hover {
            transform: translateY(-6px);
            border-color: #99d5cb;
            box-shadow: 0 15px 35px rgba(7, 30, 45, 0.07);
        }

        .pd-feature-icon {
            width: 58px;
            height: 58px;
            display: grid;
            place-items: center;
            color: var(--teal-dark);
            background: #e8f7f4;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .pd-feature-icon svg {
            width: 27px;
            height: 27px;
            stroke-width: 1.7;
        }

        .pd-feature-card h3 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ocean-dark);
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 13px;
        }

        .pd-feature-card p {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.85;
            margin-bottom: 25px;
        }

        .pd-feature-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--teal-dark);
            font-size: 13px;
            font-weight: 700;
            margin-top: auto;
        }

        .pd-feature-link svg {
            width: 16px;
            height: 16px;
            transition: transform 0.2s ease;
        }

        .pd-feature-link:hover svg {
            transform: translateX(4px);
        }

        /* ========================================
           CONSERVATION SECTION
        ======================================== */

        .pd-conservation {
            padding: 0 0 100px;
        }

        .pd-conservation-panel {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 35px;
            padding: 55px;
            border-radius: 20px;
            background: linear-gradient(
                120deg,
                #071e2d,
                #0b4d56
            );
        }

        .pd-conservation-panel::after {
            content: "";
            position: absolute;
            width: 350px;
            height: 350px;
            right: -100px;
            top: -170px;
            border: 45px solid rgba(94, 234, 212, 0.07);
            border-radius: 50%;
            z-index: -1;
        }

        .pd-conservation-content {
            max-width: 700px;
        }

        .pd-conservation-content .pd-section-label {
            color: var(--aqua);
        }

        .pd-conservation-content h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--white);
            font-size: clamp(25px, 3vw, 35px);
            line-height: 1.4;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .pd-conservation-content p {
            color: #c0d9df;
            font-size: 15px;
            line-height: 1.8;
        }

        .pd-conservation-panel .pd-btn {
            flex-shrink: 0;
        }

        /* ========================================
           FOOTER
        ======================================== */

        .pd-footer {
            background: var(--ocean-dark);
            color: #a9bec8;
            padding: 60px 0 0;
            text-align: left;
        }

        .pd-footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 50px;
            padding-bottom: 45px;
        }

        .pd-footer .pd-brand-name {
            color: var(--white);
        }

        .pd-footer .pd-brand-name span {
            color: var(--aqua);
        }

        .pd-footer .pd-brand-caption {
            color: #a9bec8;
        }

        .pd-footer-description {
            max-width: 360px;
            font-size: 14px;
            line-height: 1.8;
            margin-top: 22px !important;
        }

        .pd-footer h3 {
            color: var(--white);
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 22px;
        }

        .pd-footer-links {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }

        .pd-footer-links a {
            color: #a9bec8;
            font-size: 13px;
            transition: color 0.2s ease;
        }

        .pd-footer-links a:hover {
            color: var(--aqua);
        }

        .pd-footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 24px 0;
            font-size: 12px;
        }

        .pd-footer-note {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .pd-footer-note svg {
            width: 16px;
            height: 16px;
            color: var(--aqua);
        }

        /* ========================================
           RESPONSIVE DESIGN
        ======================================== */

        @media (max-width: 950px) {

            .pd-menu-toggle {
                display: block;
            }

            .pd-nav {
                display: none;
                position: absolute;
                top: 82px;
                left: 0;
                right: 0;
                padding: 25px 32px;
                background: var(--white);
                border-bottom: 1px solid var(--border);
                box-shadow: 0 15px 20px rgba(0, 0, 0, 0.05);
                flex-direction: column;
                align-items: stretch;
                gap: 24px;
            }

            .pd-nav.is-open {
                display: flex;
            }

            .pd-nav a.active::after {
                display: none;
            }

            .pd-info-item {
                justify-content: flex-start;
                padding: 10px;
            }

            .pd-feature-grid {
                gap: 16px;
            }

            .pd-feature-card {
                padding: 25px;
            }
        }

        @media (max-width: 768px) {

            .pd-container {
                width: calc(100% - 40px);
            }

            .pd-hero {
                min-height: 580px;
                background-position: 65% center;
            }

            .pd-hero::before {
                background: linear-gradient(
                    90deg,
                    rgba(3, 23, 35, 0.95),
                    rgba(3, 30, 44, 0.65)
                );
            }

            .pd-hero-content {
                padding: 75px 0 110px;
            }

            .pd-hero h1 {
                font-size: clamp(36px, 8vw, 50px);
                letter-spacing: -1.5px;
            }

            .pd-hero-description {
                font-size: 15px;
            }

            .pd-hero-label {
                font-size: 9px;
                letter-spacing: 0.8px;
            }

            .pd-info-strip {
                grid-template-columns: 1fr;
                padding: 15px 22px;
            }

            .pd-info-item {
                padding: 18px 0;
            }

            .pd-info-item:not(:last-child) {
                border-right: none;
                border-bottom: 1px solid var(--border);
            }

            .pd-intro {
                padding: 70px 0 40px;
            }

            .pd-feature-grid {
                grid-template-columns: 1fr;
            }

            .pd-features,
            .pd-conservation {
                padding-bottom: 65px;
            }

            .pd-conservation-panel {
                flex-direction: column;
                align-items: flex-start;
                padding: 32px;
            }

            .pd-footer-grid {
                grid-template-columns: 1fr 1fr;
                gap: 35px;
            }

            .pd-footer-about {
                grid-column: 1 / -1;
            }

            .pd-footer-bottom {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 420px) {

            .pd-brand-name {
                font-size: 22px;
            }

            .pd-brand-caption {
                font-size: 8px;
            }

            .pd-hero-actions {
                flex-direction: column;
            }

            .pd-hero-actions .pd-btn {
                width: 100%;
            }

            .pd-footer-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            .pinoydex-home * {
                transition: none !important;
                animation: none !important;
            }
        }

    </style>
</head>

<body class="pinoydex-home">

    <!-- NAVIGATION -->

    <header class="pd-header">
        <div class="pd-container pd-navbar">

            <a href="index.php" class="pd-brand">
                <div class="pd-brand-icon">
                    <i data-lucide="fish" aria-hidden="true"></i>
                </div>

                <div>
                    <div class="pd-brand-name">
                        Pinoy<span>Dex</span>
                    </div>

                    <small class="pd-brand-caption">
                        PHILIPPINE REEF FISH DATABASE
                    </small>
                </div>
            </a>

            <button
                type="button"
                class="pd-menu-toggle"
                id="menuToggle"
                aria-label="Toggle navigation"
                aria-controls="mainNav"
                aria-expanded="false"
            >
                <i data-lucide="menu"></i>
            </button>

            <nav class="pd-nav" id="mainNav" aria-label="Main navigation">

                <a href="index.php" class="active" aria-current="page">
                    Home
                </a>

                <a href="species.php">
                    Explore Species
                </a>

                <a href="statistics.php">
                    Statistics
                </a>

                <a href="about.php">
                    About
                </a>

                <a href="admin/login.php" class="pd-admin">
                    <i data-lucide="shield-check"></i>
                    Admin Login
                </a>

            </nav>

        </div>
    </header>

    <main>

        <!-- HERO SECTION -->

        <section class="pd-hero">

            <div class="pd-container">

                <div class="pd-hero-content">

                    <div class="pd-hero-label">
                        <i data-lucide="waves"></i>
                        DISCOVER PHILIPPINE MARINE BIODIVERSITY
                    </div>

                    <h1>
                        Discover the Wonders of
                        <span>Philippine Reef Fish.</span>
                    </h1>

                    <p class="pd-hero-description">
                        Explore the rich marine biodiversity of the
                        Philippines through a digital database of reef
                        fish species, scientific classifications,
                        conservation status, and geographic distribution.
                    </p>

                    <div class="pd-hero-actions">

                        <a href="species.php" class="pd-btn pd-btn-primary">
                            <i data-lucide="search"></i>
                            Explore Species
                            <i data-lucide="arrow-right"></i>
                        </a>

                        <a href="statistics.php" class="pd-btn pd-btn-outline">
                            <i data-lucide="chart-no-axes-column"></i>
                            View Statistics
                        </a>

                    </div>

                </div>

            </div>

        </section>

        <!-- DATABASE HIGHLIGHTS -->

        <section class="pd-info-wrapper" aria-label="Database highlights">

            <div class="pd-container">

                <div class="pd-info-strip">

                    <div class="pd-info-item">
                        <div class="pd-info-icon">
                            <i data-lucide="fish"></i>
                        </div>

                        <div>
                            <h3>Marine Biodiversity</h3>
                            <p>Philippine reef fish species</p>
                        </div>
                    </div>

                    <div class="pd-info-item">
                        <div class="pd-info-icon">
                            <i data-lucide="book-open"></i>
                        </div>

                        <div>
                            <h3>Scientific Information</h3>
                            <p>Species profiles and classification</p>
                        </div>
                    </div>

                    <div class="pd-info-item">
                        <div class="pd-info-icon">
                            <i data-lucide="leaf"></i>
                        </div>

                        <div>
                            <h3>Conservation Awareness</h3>
                            <p>Understanding species status</p>
                        </div>
                    </div>

                </div>

            </div>

        </section>

        <!-- INTRODUCTION -->

        <section class="pd-intro">

            <div class="pd-container">

                <span class="pd-section-label">
                    Welcome to PinoyDex
                </span>

                <h2 class="pd-section-title">
                    Your Digital Guide to Philippine Reef Fish
                </h2>

                <p class="pd-section-description">
                    PinoyDex is a digital biodiversity database designed
                    to make information about Philippine reef fish more
                    accessible. Discover scientific and local names,
                    taxonomic families, conservation status, and
                    geographic distribution through an organized
                    and user-friendly platform.
                </p>

            </div>

        </section>

        <!-- DATABASE FEATURES -->

        <section class="pd-features" aria-label="Database features">

            <div class="pd-container">

                <div class="pd-feature-grid">

                    <!-- Species Identification -->

                    <article class="pd-feature-card">

                        <div class="pd-feature-icon">
                            <i data-lucide="fish"></i>
                        </div>

                        <h3>Species Identification</h3>

                        <p>
                            Browse reef fish profiles and discover their
                            scientific names, common names, local names,
                            and taxonomic families.
                        </p>

                        <a href="species.php" class="pd-feature-link">
                            Browse Species
                            <i data-lucide="arrow-right"></i>
                        </a>

                    </article>

                    <!-- Conservation Status -->

                    <article class="pd-feature-card">

                        <div class="pd-feature-icon">
                            <i data-lucide="shield-check"></i>
                        </div>

                        <h3>Conservation Status</h3>

                        <p>
                            Learn about the conservation status of reef
                            fish species and develop a better understanding
                            of marine biodiversity protection.
                        </p>

                        <a href="species.php" class="pd-feature-link">
                            Explore Conservation Status
                            <i data-lucide="arrow-right"></i>
                        </a>

                    </article>

                    <!-- Geographic Distribution -->

                    <article class="pd-feature-card">

                        <div class="pd-feature-icon">
                            <i data-lucide="map-pin"></i>
                        </div>

                        <h3>Geographic Distribution</h3>

                        <p>
                            Discover where reef fish species are found
                            and explore information about their
                            distribution across Philippine waters.
                        </p>

                        <a href="species.php" class="pd-feature-link">
                            Explore Species Distribution
                            <i data-lucide="arrow-right"></i>
                        </a>

                    </article>

                </div>

            </div>

        </section>

        <!-- CONSERVATION BANNER -->

        <section class="pd-conservation">

            <div class="pd-container">

                <div class="pd-conservation-panel">

                    <div class="pd-conservation-content">

                        <span class="pd-section-label">
                            Knowledge for Conservation
                        </span>

                        <h2>
                            Discover. Understand. Protect.
                        </h2>

                        <p>
                            Understanding our marine biodiversity is an
                            important step toward protecting Philippine
                            coral reefs and preserving marine life for
                            future generations.
                        </p>

                    </div>

                    <a href="about.php" class="pd-btn pd-btn-outline">
                        Learn About PinoyDex
                        <i data-lucide="arrow-right"></i>
                    </a>

                </div>

            </div>

        </section>

    </main>

    <!-- FOOTER -->

    <footer class="pd-footer">

        <div class="pd-container">

            <div class="pd-footer-grid">

                <div class="pd-footer-about">

                    <a href="index.php" class="pd-brand">

                        <div class="pd-brand-icon">
                            <i data-lucide="fish"></i>
                        </div>

                        <div>
                            <div class="pd-brand-name">
                                Pinoy<span>Dex</span>
                            </div>

                            <small class="pd-brand-caption">
                                PHILIPPINE REEF FISH DATABASE
                            </small>
                        </div>

                    </a>

                    <p class="pd-footer-description">
                        A digital platform dedicated to exploring
                        Philippine reef fish, promoting marine
                        biodiversity awareness, and making species
                        information more accessible.
                    </p>

                </div>

                <div>

                    <h3>Quick Links</h3>

                    <div class="pd-footer-links">
                        <a href="index.php">Home</a>
                        <a href="species.php">Explore Species</a>
                        <a href="statistics.php">Statistics</a>
                        <a href="about.php">About PinoyDex</a>
                    </div>

                </div>

                <div>

                    <h3>Resources</h3>

                    <div class="pd-footer-links">

                        <a href="https://www.iucnredlist.org/"
                           target="_blank"
                           rel="noopener noreferrer">
                            IUCN Red List
                        </a>

                        <a href="https://www.fishbase.se/"
                           target="_blank"
                           rel="noopener noreferrer">
                            FishBase
                        </a>

                        <a href="admin/login.php">
                            Administrator Login
                        </a>

                    </div>

                </div>

            </div>

            <div class="pd-footer-bottom">

                <p>
                    &copy; <?= date("Y"); ?> PinoyDex.
                    All rights reserved.
                </p>

                <p class="pd-footer-note">
                    <i data-lucide="waves"></i>
                    Exploring Philippine Marine Biodiversity
                </p>

            </div>

        </div>

    </footer>

    <!-- JAVASCRIPT -->

    <script>
        document.addEventListener("DOMContentLoaded", function () {

            // Initialize Lucide icons
            if (window.lucide) {
                window.lucide.createIcons();
            }

            const menuToggle = document.getElementById("menuToggle");
            const mainNav = document.getElementById("mainNav");

            function closeMenu() {
                mainNav.classList.remove("is-open");
                menuToggle.setAttribute("aria-expanded", "false");
                menuToggle.innerHTML = '<i data-lucide="menu"></i>';

                if (window.lucide) {
                    window.lucide.createIcons();
                }
            }

            menuToggle.addEventListener("click", function () {

                const isOpen = mainNav.classList.toggle("is-open");

                menuToggle.setAttribute(
                    "aria-expanded",
                    String(isOpen)
                );

                menuToggle.innerHTML = isOpen
                    ? '<i data-lucide="x"></i>'
                    : '<i data-lucide="menu"></i>';

                if (window.lucide) {
                    window.lucide.createIcons();
                }

            });

            // Close mobile navigation after selecting a link
            mainNav.querySelectorAll("a").forEach(function (link) {
                link.addEventListener("click", closeMenu);
            });

            // Close navigation using Escape
            document.addEventListener("keydown", function (event) {
                if (event.key === "Escape") {
                    closeMenu();
                }
            });

            // Reset mobile navigation on desktop
            window.addEventListener("resize", function () {
                if (window.innerWidth > 950) {
                    closeMenu();
                }
            });

        });
    </script>

</body>
</html>
