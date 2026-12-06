
<?php
require_once __DIR__ . '/config/database.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Learn about PinoyDex, a Philippine Reef Fish Biodiversity Database dedicated to documenting and presenting Philippine marine biodiversity.">

    <title>About PinoyDex | Philippine Reef Fish Database</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest" defer></script>

    <style>

        /* ======================================
           1. GLOBAL DESIGN
        ====================================== */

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

        body.pd-about {
            margin: 0;
            background: var(--surface);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .pd-about h1,
        .pd-about h2,
        .pd-about h3,
        .pd-about p {
            margin-top: 0;
        }

        .pd-container {
            width: min(1200px, calc(100% - 64px));
            margin: auto;
        }

        /* ======================================
           2. NAVIGATION BAR
        ====================================== */

        .pd-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(255,255,255,.97);
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(15px);
        }

        .pd-navbar {
            min-height: 82px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
        }

        .pd-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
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
            color: var(--ocean-dark);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .pd-brand-name span {
            color: var(--teal);
        }

        .pd-brand-caption {
            display: block;
            color: var(--muted);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-top: 3px;
        }

        .pd-nav {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .pd-nav a {
            position: relative;
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: .2s ease;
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
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 17px;
            border: 1px solid var(--border);
            border-radius: 8px;
        }

        .pd-nav .pd-admin:hover {
            background: #e7f5f1;
        }

        .pd-admin svg {
            width: 17px;
            height: 17px;
        }

        .pd-menu-toggle {
            display: none;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            background: white;
            color: var(--ocean-dark);
            border: 1px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
        }

        /* ======================================
           3. HERO SECTION
        ====================================== */

        .pd-about-hero {
            position: relative;
            min-height: 420px;
            display: flex;
            align-items: center;
            overflow: hidden;

            background:
                linear-gradient(
                    100deg,
                    rgba(7,30,45,.96),
                    rgba(7,30,45,.82),
                    rgba(7,30,45,.45)
                ),
                url("assets/images/reef.jpg") center/cover no-repeat;

            background-color: var(--ocean-dark);
        }

        .pd-hero-content {
            position: relative;
            z-index: 2;
            padding: 85px 0;
        }

        .pd-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: var(--aqua);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 20px;
        }

        .pd-eyebrow svg {
            width: 18px;
            height: 18px;
        }

        .pd-about-hero h1 {
            max-width: 750px;
            color: white;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(38px, 5vw, 58px);
            font-weight: 800;
            letter-spacing: -2px;
            line-height: 1.2;
            margin-bottom: 20px;
        }

        .pd-about-hero h1 span {
            color: var(--aqua);
        }

        .pd-about-hero p {
            max-width: 700px;
            color: #d1e2e8;
            font-size: 15px;
            line-height: 1.9;
            margin-bottom: 0;
        }

        /* ======================================
           4. BREADCRUMB
        ====================================== */

        .pd-breadcrumb {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #bdd0d8;
            font-size: 12px;
            margin-bottom: 28px;
        }

        .pd-breadcrumb a {
            color: white;
            text-decoration: none;
        }

        .pd-breadcrumb a:hover {
            color: var(--aqua);
        }

        .pd-breadcrumb svg {
            width: 14px;
            height: 14px;
        }

        .pd-breadcrumb span {
            color: var(--aqua);
        }

        /* ======================================
           5. MAIN CONTENT
        ====================================== */

        .pd-main {
            padding: 65px 0 80px;
        }

        .pd-section-heading {
            margin-bottom: 27px;
        }

        .pd-section-heading h2 {
            color: var(--ocean-dark);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -.7px;
            margin-bottom: 10px;
        }

        .pd-section-heading p {
            max-width: 750px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
            margin-bottom: 0;
        }

        .pd-content-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 34px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(7,30,45,.035);
        }

        .pd-content-card h2 {
            color: var(--ocean-dark);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 21px;
            font-weight: 800;
            margin-bottom: 17px;
        }

        .pd-content-card p {
            color: #607784;
            font-size: 14px;
            line-height: 1.95;
            margin-bottom: 15px;
        }

        .pd-content-card p:last-child {
            margin-bottom: 0;
        }

        /* ======================================
           6. ABOUT HIGHLIGHT
        ====================================== */

        .pd-highlight {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 23px;
            margin-top: 25px;
            background: #eaf5f3;
            border: 1px solid #d7eae5;
            border-radius: 11px;
        }

        .pd-highlight-icon {
            width: 39px;
            height: 39px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            background: white;
            color: var(--teal-dark);
            border-radius: 10px;
        }

        .pd-highlight-icon svg {
            width: 21px;
            height: 21px;
        }

        .pd-highlight p {
            color: #355f63;
            font-size: 13px;
            line-height: 1.85;
            margin: 0;
        }

        /* ======================================
           7. PURPOSE SECTION
        ====================================== */

        .pd-purpose-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-top: 25px;
        }

        .pd-purpose-item {
            padding: 22px;
            background: #f5f9fa;
            border: 1px solid var(--border);
            border-radius: 12px;
        }

        .pd-purpose-item svg {
            width: 25px;
            height: 25px;
            color: var(--teal);
            margin-bottom: 15px;
        }

        .pd-purpose-item h3 {
            color: var(--ocean-dark);
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .pd-purpose-item p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
            margin: 0;
        }

        /* ======================================
           8. WEBSITE FEATURES
        ====================================== */

        .pd-feature-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0,1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .pd-feature-card {
            padding: 25px;
            background: #f7fafb;
            border: 1px solid var(--border);
            border-radius: 13px;
            transition: .25s ease;
        }

        .pd-feature-card:hover {
            transform: translateY(-5px);
            border-color: #9bd8ce;
            box-shadow: 0 10px 25px rgba(7,30,45,.06);
        }

        .pd-feature-icon {
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            background: #e0f3ef;
            color: var(--teal-dark);
            border-radius: 12px;
            margin-bottom: 18px;
        }

        .pd-feature-icon svg {
            width: 24px;
            height: 24px;
            stroke-width: 1.8;
        }

        .pd-feature-card h3 {
            color: var(--ocean-dark);
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .pd-feature-card p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.85;
            margin: 0;
        }

        /* ======================================
           9. DATABASE STRUCTURE
        ====================================== */

        .pd-database-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0,1fr));
            gap: 15px;
            margin-top: 25px;
        }

        .pd-database-item {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            padding: 19px;
            background: #f6f9fa;
            border: 1px solid var(--border);
            border-radius: 11px;
            transition: .2s ease;
        }

        .pd-database-item:hover {
            border-color: #a8dcd3;
            background: #f0f9f7;
        }

        .pd-database-icon {
            width: 37px;
            height: 37px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            background: white;
            color: var(--teal-dark);
            border-radius: 9px;
        }

        .pd-database-icon svg {
            width: 19px;
            height: 19px;
        }

        .pd-database-item strong {
            display: block;
            color: var(--ocean-dark);
            font-size: 13px;
            margin-bottom: 6px;
        }

        .pd-database-item span {
            display: block;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.6;
        }

        /* ======================================
           10. RESEARCH REFERENCES
        ====================================== */

        .pd-reference-panel {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 23px;
            background: #f3f7fa;
            border: 1px solid var(--border);
            border-radius: 11px;
            margin-top: 20px;
        }

        .pd-reference-panel svg {
            width: 24px;
            height: 24px;
            flex-shrink: 0;
            color: var(--teal-dark);
        }

        .pd-reference-panel h3 {
            color: var(--ocean-dark);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .pd-reference-panel p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.85;
            margin: 0;
        }

        /* ======================================
           11. FOOTER
        ====================================== */

        .pd-footer {
            padding: 30px 0;
            background: var(--ocean-dark);
            color: #a9bec8;
        }

        .pd-footer-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }

        .pd-footer-content p {
            font-size: 12px;
            margin: 0;
        }

        .pd-footer-brand {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pd-footer-brand svg {
            width: 18px;
            height: 18px;
            color: var(--aqua);
        }

        /* ======================================
           12. RESPONSIVE DESIGN
        ====================================== */

        @media (max-width: 950px) {

            .pd-menu-toggle {
                display: flex;
            }

            .pd-navbar {
                flex-wrap: wrap;
                padding: 15px 0;
            }

            .pd-nav {
                display: none;
                flex-basis: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 20px;
                padding: 15px 0;
            }

            .pd-nav.is-open {
                display: flex;
            }

            .pd-nav a.active::after {
                display: none;
            }

            .pd-feature-grid {
                grid-template-columns: repeat(2, minmax(0,1fr));
            }

            .pd-database-grid {
                grid-template-columns: repeat(2, minmax(0,1fr));
            }

        }

        @media (max-width: 650px) {

            .pd-container {
                width: calc(100% - 36px);
            }

            .pd-about-hero {
                min-height: 370px;
            }

            .pd-hero-content {
                padding: 65px 0;
            }

            .pd-about-hero h1 {
                font-size: 38px;
            }

            .pd-main {
                padding: 40px 0 55px;
            }

            .pd-content-card {
                padding: 24px;
            }

            .pd-purpose-grid {
                grid-template-columns: 1fr;
            }

            .pd-feature-grid {
                grid-template-columns: 1fr;
            }

            .pd-database-grid {
                grid-template-columns: 1fr;
            }

            .pd-section-heading h2 {
                font-size: 23px;
            }

            .pd-footer-content {
                flex-direction: column;
                align-items: flex-start;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .pd-about * {
                transition: none !important;
                animation: none !important;
            }

        }

    </style>

</head>

<body class="pd-about">

<!-- ======================================
     NAVIGATION BAR
====================================== -->

<header class="pd-header">

    <div class="pd-container pd-navbar">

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

        <button
            type="button"
            class="pd-menu-toggle"
            id="menuToggle"
            aria-label="Toggle navigation"
            aria-controls="mainNav"
            aria-expanded="false"
        >

            <span id="menuLabel">Menu</span>

            <i data-lucide="menu"></i>

        </button>

        <nav class="pd-nav"
             id="mainNav"
             aria-label="Main navigation">

            <a href="index.php">Home</a>

            <a href="species.php">Explore Species</a>

            <a href="statistics.php">Statistics</a>

            <a href="about.php"
               class="active"
               aria-current="page">
                About
            </a>

            <a href="admin/login.php" class="pd-admin">
                <i data-lucide="shield-check"></i>
                Admin Login
            </a>

        </nav>

    </div>

</header>

<!-- ======================================
     HERO SECTION
====================================== -->

<section class="pd-about-hero">

    <div class="pd-container pd-hero-content">

        <div class="pd-breadcrumb">

            <a href="index.php">Home</a>

            <i data-lucide="chevron-right"></i>

            <span>About</span>

        </div>

        <div class="pd-eyebrow">

            <i data-lucide="waves"></i>

            PHILIPPINE MARINE BIODIVERSITY

        </div>

        <h1>
            Discover the Story Behind
            <span>PinoyDex</span>
        </h1>

        <p>
            A digital biodiversity database dedicated to documenting,
            organizing, and presenting information about reef fish
            found in Philippine waters.
        </p>

    </div>

</section>

<!-- ======================================
     MAIN CONTENT
====================================== -->

<main class="pd-container pd-main">

    <!-- ABOUT PINOYDEX -->

    <section class="pd-content-card">

        <div class="pd-section-heading">

            <h2>What is PinoyDex?</h2>

            <p>
                An organized digital reference for Philippine reef fish
                biodiversity.
            </p>

        </div>

        <p>
            PinoyDex is a Philippine Reef Fish Biodiversity Database
            developed as a digital reference platform for information
            about reef fish species recorded in the Philippines.
            It provides an organized and searchable collection of
            species-related information through a user-friendly
            website.
        </p>

        <p>
            Each species record presents relevant information such as
            scientific and common names, descriptions, taxonomic
            families, conservation statuses, endemicity, local names,
            geographic distribution records, and associated images.
        </p>

        <div class="pd-highlight">

            <div class="pd-highlight-icon">
                <i data-lucide="lightbulb"></i>
            </div>

            <p>
                PinoyDex aims to make information about Philippine
                reef fish more accessible while supporting awareness
                and appreciation of the country's marine biodiversity.
            </p>

        </div>

    </section>

    <!-- PURPOSE -->

    <section class="pd-content-card">

        <div class="pd-section-heading">

            <h2>Our Purpose</h2>

            <p>
                Making Philippine reef fish information easier to
                discover, understand, and explore.
            </p>

        </div>

        <p>
            The primary purpose of PinoyDex is to provide a centralized
            digital reference for exploring and understanding
            Philippine reef fish biodiversity.
        </p>

        <p>
            The platform is intended to support students, educators,
            researchers, and individuals interested in marine life
            by making species information easier to browse, search,
            and understand.
        </p>

        <p>
            It also promotes awareness of marine biodiversity and
            highlights the importance of responsible documentation
            and conservation of aquatic ecosystems.
        </p>

        <div class="pd-purpose-grid">

            <div class="pd-purpose-item">

                <i data-lucide="book-open"></i>

                <h3>Knowledge Access</h3>

                <p>
                    Provide an organized reference for learning
                    about Philippine reef fish.
                </p>

            </div>

            <div class="pd-purpose-item">

                <i data-lucide="search"></i>

                <h3>Easy Discovery</h3>

                <p>
                    Help users search and explore species
                    information efficiently.
                </p>

            </div>

            <div class="pd-purpose-item">

                <i data-lucide="leaf"></i>

                <h3>Biodiversity Awareness</h3>

                <p>
                    Encourage appreciation of marine life
                    and aquatic ecosystems.
                </p>

            </div>

        </div>

    </section>

    <!-- WEBSITE FEATURES -->

    <section class="pd-content-card">

        <div class="pd-section-heading">

            <h2>Website Features</h2>

            <p>
                Explore the tools and functions available
                throughout the PinoyDex platform.
            </p>

        </div>

        <div class="pd-feature-grid">

            <article class="pd-feature-card">

                <div class="pd-feature-icon">
                    <i data-lucide="fish"></i>
                </div>

                <h3>Species Directory</h3>

                <p>
                    Browse recorded reef fish species through an
                    organized directory featuring species images,
                    common names, and scientific names.
                </p>

            </article>

            <article class="pd-feature-card">

                <div class="pd-feature-icon">
                    <i data-lucide="search"></i>
                </div>

                <h3>Search and Filtering</h3>

                <p>
                    Locate species using common names, scientific
                    names, and available local names. Refine results
                    using family and conservation status filters.
                </p>

            </article>

            <article class="pd-feature-card">

                <div class="pd-feature-icon">
                    <i data-lucide="book-open"></i>
                </div>

                <h3>Species Information</h3>

                <p>
                    View species descriptions, taxonomic information,
                    conservation status, endemicity, local names,
                    distribution records, and image credits.
                </p>

            </article>

            <article class="pd-feature-card">

                <div class="pd-feature-icon">
                    <i data-lucide="chart-no-axes-combined"></i>
                </div>

                <h3>Biodiversity Statistics</h3>

                <p>
                    Explore summarized records showing the number
                    of species, endemic species, fish families,
                    regions, and conservation categories.
                </p>

            </article>

            <article class="pd-feature-card">

                <div class="pd-feature-icon">
                    <i data-lucide="database"></i>
                </div>

                <h3>Administrative Management</h3>

                <p>
                    Authorized administrators can add, update,
                    view, and manage species records and related
                    classification information.
                </p>

            </article>

            <article class="pd-feature-card">

                <div class="pd-feature-icon">
                    <i data-lucide="waves"></i>
                </div>

                <h3>Marine Biodiversity Awareness</h3>

                <p>
                    Provide an accessible educational reference
                    that encourages interest in Philippine reef
                    fish and marine biodiversity.
                </p>

            </article>

        </div>

    </section>

    <!-- DATABASE INFORMATION -->

    <section class="pd-content-card">

        <div class="pd-section-heading">

            <h2>About the Database</h2>

            <p>
                A relational database structure that organizes
                species information and associated classifications.
            </p>

        </div>

        <p>
            PinoyDex uses a relational database to organize
            species information and their associated classifications.
            Its database structure connects species records with
            taxonomic families, conservation statuses, local names,
            and geographic regions.
        </p>

        <div class="pd-database-grid">

            <div class="pd-database-item">

                <div class="pd-database-icon">
                    <i data-lucide="fish"></i>
                </div>

                <div>

                    <strong>Species</strong>

                    <span>
                        Species identification and descriptions
                    </span>

                </div>

            </div>

            <div class="pd-database-item">

                <div class="pd-database-icon">
                    <i data-lucide="network"></i>
                </div>

                <div>

                    <strong>Family</strong>

                    <span>
                        Taxonomic family classification
                    </span>

                </div>

            </div>

            <div class="pd-database-item">

                <div class="pd-database-icon">
                    <i data-lucide="shield-check"></i>
                </div>

                <div>

                    <strong>Conservation Status</strong>

                    <span>
                        Recorded conservation categories
                    </span>

                </div>

            </div>

            <div class="pd-database-item">

                <div class="pd-database-icon">
                    <i data-lucide="languages"></i>
                </div>

                <div>

                    <strong>Local Name</strong>

                    <span>
                        Commonly used local species names
                    </span>

                </div>

            </div>

            <div class="pd-database-item">

                <div class="pd-database-icon">
                    <i data-lucide="map"></i>
                </div>

                <div>

                    <strong>Region</strong>

                    <span>
                        Geographic region references
                    </span>

                </div>

            </div>

            <div class="pd-database-item">

                <div class="pd-database-icon">
                    <i data-lucide="map-pin"></i>
                </div>

                <div>

                    <strong>Species Region</strong>

                    <span>
                        Species-to-region relationships
                    </span>

                </div>

            </div>

        </div>

    </section>

    <!-- RESEARCH AND DATA REFERENCES -->

    <section class="pd-content-card">

        <div class="pd-section-heading">

            <h2>Research and Data References</h2>

            <p>
                Supporting the responsible presentation of
                biodiversity information.
            </p>

        </div>

        <p>
            Species information should be supported by reliable
            scientific references and relevant biodiversity resources.
            Individual records include research source information
            and image attribution whenever available.
        </p>

        <p>
            Image credits identify the respective photographers
            or contributors and applicable licenses where documented.
            Conservation information should be interpreted according
            to the cited assessment source.
        </p>

        <div class="pd-reference-panel">

            <i data-lucide="info"></i>

            <div>

                <h3>Educational Disclaimer</h3>

                <p>
                    PinoyDex is intended for educational and
                    informational purposes. Species records are
                    not a substitute for expert taxonomic
                    identification, official conservation
                    assessments, or professional scientific research.
                </p>

            </div>

        </div>

    </section>

    <!-- FINAL HIGHLIGHT -->

    <section class="pd-highlight">

        <div class="pd-highlight-icon">
            <i data-lucide="waves"></i>
        </div>

        <p>
            <strong>Explore Philippine Marine Biodiversity.</strong>
            Discover the fascinating reef fish species found
            in Philippine waters through the PinoyDex database.
        </p>

    </section>

</main>

<!-- ======================================
     FOOTER
====================================== -->

<footer class="pd-footer">

    <div class="pd-container pd-footer-content">

        <p>
            &copy; <?= date('Y') ?> PinoyDex.
            Philippine Reef Fish Biodiversity Database.
        </p>

        <p class="pd-footer-brand">

            <i data-lucide="waves"></i>

            Discover. Learn. Appreciate.

        </p>

    </div>

</footer>

<!-- ======================================
     JAVASCRIPT
====================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    /* Initialize Lucide icons */

    if (window.lucide) {
        window.lucide.createIcons();
    }

    /* Mobile navigation */

    const menuToggle =
        document.getElementById("menuToggle");

    const mainNav =
        document.getElementById("mainNav");

    const menuLabel =
        document.getElementById("menuLabel");

    function updateMenu(isOpen) {

        mainNav.classList.toggle("is-open", isOpen);

        menuToggle.setAttribute(
            "aria-expanded",
            String(isOpen)
        );

        menuLabel.textContent =
            isOpen ? "Close" : "Menu";

        const icon =
            menuToggle.querySelector("svg");

        if (icon) {

            icon.setAttribute(
                "data-lucide",
                isOpen ? "x" : "menu"
            );

        }

        if (window.lucide) {
            window.lucide.createIcons();
        }

    }

    menuToggle.addEventListener("click", function () {

        updateMenu(
            !mainNav.classList.contains("is-open")
        );

    });

    /* Close menu using Escape */

    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            mainNav.classList.contains("is-open")
        ) {

            updateMenu(false);

            menuToggle.focus();

        }

    });

    /* Reset navigation on desktop resize */

    window.addEventListener("resize", function () {

        if (
            window.innerWidth > 950 &&
            mainNav.classList.contains("is-open")
        ) {

            updateMenu(false);

        }

    });

});

</script>

</body>
</html>
