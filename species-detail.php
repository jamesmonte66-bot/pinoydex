
<?php

require_once __DIR__ . '/config/database.php';

// =============================================
// VALIDATE SPECIES ID
// =============================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: species.php');
    exit;
}

// =============================================
// HELPER FUNCTIONS
// =============================================

function escape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function field($value): string
{
    $value = trim((string)($value ?? ''));

    return escape(
        $value !== '' ? $value : 'Not yet recorded'
    );
}

// =============================================
// GET SPECIES INFORMATION
// =============================================

$stmt = $pdo->prepare("
    SELECT
        s.*,
        f.family_name,
        cs.status_name
    FROM species s
    INNER JOIN family f
        ON s.family_id = f.id
    INNER JOIN conservation_status cs
        ON s.status_id = cs.id
    WHERE s.id = :id
    LIMIT 1
");

$stmt->execute(['id' => $id]);

$species = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$species) {
    header('Location: species.php');
    exit;
}

// =============================================
// GET LOCAL NAMES
// =============================================

$localStmt = $pdo->prepare("
    SELECT
        name,
        language
    FROM local_name
    WHERE species_id = :id
    ORDER BY language ASC, name ASC
");

$localStmt->execute(['id' => $id]);

$localNames = $localStmt->fetchAll(PDO::FETCH_ASSOC);

// =============================================
// GET DISTRIBUTION REGIONS
// =============================================

$regionStmt = $pdo->prepare("
    SELECT
        r.region_name
    FROM species_region sr
    INNER JOIN region r
        ON sr.region_id = r.id
    WHERE sr.species_id = :id
    ORDER BY r.region_name ASC
");

$regionStmt->execute(['id' => $id]);

$distributionRegions = $regionStmt->fetchAll(PDO::FETCH_ASSOC);

// =============================================
// CONSERVATION STATUS INFORMATION
// =============================================

$categories = [

    'LC' => [
        'Least Concern',
        'Evaluated and not currently meeting threatened or near threatened criteria.',
        'status-lc'
    ],

    'NT' => [
        'Near Threatened',
        'Close to qualifying for a threatened category.',
        'status-nt'
    ],

    'VU' => [
        'Vulnerable',
        'Faces a high risk of extinction in the wild.',
        'status-vu'
    ],

    'EN' => [
        'Endangered',
        'Faces a very high risk of extinction in the wild.',
        'status-en'
    ],

    'CR' => [
        'Critically Endangered',
        'Faces an extremely high risk of extinction in the wild.',
        'status-cr'
    ],

    'EW' => [
        'Extinct in the Wild',
        'Known to survive only in captivity, cultivation, or outside its former range.',
        'status-neutral'
    ],

    'EX' => [
        'Extinct',
        'No reasonable doubt that the last individual has died.',
        'status-neutral'
    ],

    'DD' => [
        'Data Deficient',
        'Available information is insufficient to assess extinction risk.',
        'status-neutral'
    ],

    'NE' => [
        'Not Evaluated',
        'Not yet evaluated against the Red List criteria.',
        'status-neutral'
    ]

];

$status = trim((string)$species['status_name']);

$category = null;
$statusCode = '';

foreach ($categories as $code => $entry) {

    if (
        strcasecmp($status, $code) === 0 ||
        strcasecmp($status, $entry[0]) === 0 ||
        strcasecmp($status, $entry[0] . ' (' . $code . ')') === 0 ||
        strcasecmp($status, $code . ' - ' . $entry[0]) === 0
    ) {

        $category = $entry;
        $statusCode = $code;

        break;
    }
}

// =============================================
// IMAGE VALIDATION
// =============================================

$imageUrl = trim((string)($species['image_url'] ?? ''));

$imageScheme = strtolower(
    parse_url($imageUrl, PHP_URL_SCHEME) ?? ''
);

$hasImage = (
    $imageUrl !== '' &&
    filter_var($imageUrl, FILTER_VALIDATE_URL) &&
    in_array($imageScheme, ['http', 'https'], true)
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Explore the biological characteristics, conservation status, local names, and geographic distribution of <?= escape($species['common_name']) ?> in the PinoyDex Philippine Reef Fish Database.">

    <title>
        <?= escape($species['common_name']) ?> | PinoyDex
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest" defer></script>

    <style>

        /* =====================================
           DESIGN SYSTEM
        ===================================== */

        :root {

            --ocean-dark: #071E2D;
            --ocean-navy: #0B3C49;

            --teal: #0D9488;
            --teal-dark: #0F766E;
            --aqua: #5EEAD4;

            --surface: #F3F7F9;
            --white: #FFFFFF;

            --text: #183744;
            --muted: #647884;

            --border: #E0E9ED;

            --shadow:
                0 8px 28px rgba(7, 30, 45, .06);

        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body.pd-detail {
            margin: 0;
            background: var(--surface);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            line-height: 1.7;
        }

        .pd-detail a {
            text-decoration: none;
        }

        .pd-detail h1,
        .pd-detail h2,
        .pd-detail h3,
        .pd-detail p {
            margin-top: 0;
        }

        .pd-container {
            width: min(1200px, calc(100% - 64px));
            margin-inline: auto;
        }

        .pd-detail a:focus-visible,
        .pd-detail button:focus-visible {
            outline: 3px solid var(--teal);
            outline-offset: 4px;
        }

        /* =====================================
           NAVIGATION
        ===================================== */

        .pd-header {
            position: sticky;
            top: 0;
            z-index: 1000;

            background: rgba(255,255,255,.97);

            border-bottom: 1px solid var(--border);

            backdrop-filter: blur(16px);
        }

        .pd-navbar {
            min-height: 82px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 25px;
        }

        .pd-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .pd-brand-icon {
            width: 46px;
            height: 46px;

            display: grid;
            place-items: center;

            border-radius: 13px;

            background: var(--ocean-navy);
            color: var(--aqua);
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

            line-height: 1.2;
            letter-spacing: -1px;
        }

        .pd-brand-name span {
            color: var(--teal);
        }

        .pd-brand-caption {
            display: block;
            margin-top: 5px;

            color: var(--muted);

            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .pd-nav {
            display: flex;
            align-items: center;
            gap: 28px;
        }

        .pd-nav a {
            position: relative;

            color: var(--muted);

            font-size: 13px;
            font-weight: 600;

            transition: .2s;
        }

        .pd-nav a:hover,
        .pd-nav a.active {
            color: var(--teal-dark);
        }

        .pd-nav a.active::after {
            content: "";

            position: absolute;
            bottom: -12px;
            left: 0;
            right: 0;

            height: 3px;

            border-radius: 3px;
            background: var(--teal);
        }

        .pd-admin {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            padding: 10px 16px;

            border: 1px solid var(--border);
            border-radius: 8px;
        }

        .pd-admin:hover {
            background: #E7F5F1;
        }

        .pd-admin svg {
            width: 17px;
            height: 17px;
        }

        .pd-menu-toggle {
            display: none;

            padding: 10px 13px;

            border: 1px solid var(--border);
            border-radius: 8px;

            background: white;
            color: var(--ocean-dark);

            cursor: pointer;
        }

        /* =====================================
           HERO BANNER
        ===================================== */

        .pd-banner {
            padding: 40px 0 90px;

            background:
                linear-gradient(
                    90deg,
                    rgba(7,30,45,.97),
                    rgba(7,30,45,.68)
                ),
                url("https://images.unsplash.com/photo-1546026423-cc4642628d2b?auto=format&fit=crop&w=2000&q=85");

            background-color: var(--ocean-dark);
            background-size: cover;
            background-position: center;
        }

        .pd-back-link {
            display: inline-flex;
            align-items: center;
            gap: 9px;

            color: #D2EBE9;

            font-size: 13px;
            font-weight: 600;

            margin-bottom: 28px;
        }

        .pd-back-link:hover {
            color: var(--aqua);
        }

        .pd-back-link svg {
            width: 17px;
            height: 17px;
        }

        .pd-kicker {
            display: block;

            color: var(--aqua);

            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;

            margin-bottom: 14px;
        }

        .pd-banner h1 {
            color: white;

            font-family: 'Plus Jakarta Sans', sans-serif;

            font-size: clamp(32px, 5vw, 52px);
            font-weight: 800;

            line-height: 1.2;
            letter-spacing: -1.5px;

            margin-bottom: 10px;

            overflow-wrap: anywhere;
        }

        .pd-scientific-name {
            color: #C7E5E7;

            font-size: 19px;
            font-style: italic;

            overflow-wrap: anywhere;
        }

        /* =====================================
           MAIN LAYOUT
        ===================================== */

        .pd-main {
            position: relative;

            margin-top: -45px;
            padding-bottom: 75px;
        }

        .pd-card {
            min-width: 0;

            background: white;

            border: 1px solid var(--border);
            border-radius: 16px;

            box-shadow: var(--shadow);
        }

        /* =====================================
           SPECIES PROFILE
        ===================================== */

        .pd-profile {
            display: grid;
            grid-template-columns: 1.1fr 1fr;

            overflow: hidden;
        }

        .pd-photo {
            margin: 0;
            min-width: 0;

            background: #E8F2F4;
        }

        .pd-image-wrapper {
            position: relative;

            display: flex;
            align-items: center;
            justify-content: center;

            aspect-ratio: 4 / 3;

            overflow: hidden;

            background: #E8F2F4;
        }

        .pd-species-image {
            position: absolute;
            inset: 0;

            width: 100%;
            height: 100%;

            object-fit: contain;
        }

        .pd-image-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;

            gap: 14px;

            color: var(--muted);
            font-size: 13px;
        }

        .pd-image-placeholder svg {
            width: 65px;
            height: 65px;
            stroke-width: 1.2;
        }

        .pd-image-credit {
            padding: 12px 20px;

            background: #F8FBFC;

            color: var(--muted);
            font-size: 11px;

            overflow-wrap: anywhere;
        }

        /* =====================================
           SECTION HEADINGS
        ===================================== */

        .pd-summary {
            padding: 30px;
            min-width: 0;
        }

        .pd-section-heading {
            display: flex;
            align-items: center;
            gap: 11px;

            margin-bottom: 22px;
        }

        .pd-section-heading svg {
            width: 23px;
            height: 23px;

            color: var(--teal-dark);
            flex-shrink: 0;
        }

        .pd-section-heading h2 {
            color: var(--ocean-dark);

            font-family: 'Plus Jakarta Sans', sans-serif;

            font-size: 19px;
            font-weight: 800;
            line-height: 1.4;

            margin: 0;
        }

        .pd-section-subtitle {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;

            margin-top: -13px;
            margin-bottom: 20px;
        }

        .pd-label {
            display: block;

            color: var(--muted);

            font-size: 10px;
            font-weight: 700;
            letter-spacing: .8px;
            text-transform: uppercase;

            margin-bottom: 8px;
        }

        .pd-muted {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        /* =====================================
           CONSERVATION STATUS
        ===================================== */

        .pd-status-box {
            padding: 19px;

            background: #F8FAFB;

            border: 1px solid var(--border);
            border-radius: 12px;

            margin-bottom: 22px;
        }

        .pd-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            padding: 7px 12px;
            margin: 5px 0 12px;

            border-radius: 7px;

            font-size: 12px;
            font-weight: 700;
        }

        .pd-status::before {
            content: "";

            width: 8px;
            height: 8px;

            border-radius: 50%;

            background: currentColor;
        }

        .status-lc {
            color: #166534;
            background: #DCFCE7;
        }

        .status-nt {
            color: #3F6212;
            background: #ECFCCB;
        }

        .status-vu {
            color: #92400E;
            background: #FEF3C7;
        }

        .status-en {
            color: #9A3412;
            background: #FFEDD5;
        }

        .status-cr {
            color: #991B1B;
            background: #FEE2E2;
        }

        .status-neutral {
            color: #475569;
            background: #E9EEF2;
        }

        .pd-iucn-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            margin-top: 12px;

            color: var(--teal-dark);
            font-size: 11px;
            font-weight: 700;
        }

        .pd-iucn-link:hover {
            text-decoration: underline;
        }

        .pd-iucn-link svg {
            width: 14px;
            height: 14px;
        }

        /* =====================================
           BASIC INFORMATION
        ===================================== */

        .pd-facts {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 12px;
        }

        .pd-fact {
            padding: 15px;

            background: #F4F8FA;

            border: 1px solid var(--border);
            border-radius: 10px;

            overflow-wrap: anywhere;
        }

        .pd-fact-icon {
            display: flex;
            align-items: center;
            gap: 8px;

            color: var(--muted);

            margin-bottom: 8px;
        }

        .pd-fact-icon svg {
            width: 17px;
            height: 17px;

            color: var(--teal-dark);
        }

        .pd-fact-icon span {
            font-size: 10px;
            font-weight: 600;
        }

        .pd-fact strong {
            color: var(--text);
            font-size: 13px;
        }

        /* =====================================
           ADDITIONAL CONTENT
        ===================================== */

        .pd-content-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;

            align-items: start;
            gap: 24px;

            margin-top: 24px;
        }

        .pd-stack {
            display: grid;
            gap: 24px;

            min-width: 0;
        }

        .pd-section {
            padding: 27px;
            min-width: 0;
        }

        .pd-description {
            color: #405B68;

            font-size: 13px;
            line-height: 1.95;

            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        /* =====================================
           PHYSICAL CHARACTERISTICS
        ===================================== */

        .pd-characteristics {
            display: grid;
            gap: 14px;

            margin-top: 25px;
        }

        .pd-characteristic {
            display: flex;
            align-items: flex-start;
            gap: 15px;

            padding: 17px;

            background: #F8FBFC;

            border: 1px solid var(--border);
            border-radius: 11px;
        }

        .pd-characteristic-icon {
            width: 43px;
            height: 43px;

            display: grid;
            place-items: center;

            flex-shrink: 0;

            color: var(--teal-dark);
            background: #E4F4F0;

            border-radius: 10px;
        }

        .pd-characteristic-icon svg {
            width: 22px;
            height: 22px;
        }

        .pd-characteristic h3 {
            color: var(--ocean-dark);

            font-size: 13px;
            font-weight: 700;

            margin-bottom: 6px;
        }

        .pd-characteristic p {
            color: var(--muted);

            font-size: 12px;
            line-height: 1.8;

            white-space: pre-line;
            overflow-wrap: anywhere;

            margin: 0;
        }

        /* =====================================
           LOCAL NAMES - IMPROVED DESIGN
        ===================================== */

        .pd-local-names-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 11px;
        }

        .pd-local-name {
            display: flex;
            align-items: center;
            gap: 13px;

            padding: 14px;

            background: #F5FAFA;

            border: 1px solid #E1ECEE;
            border-radius: 11px;

            transition: .2s ease;
        }

        .pd-local-name:hover {
            background: #EAF7F5;
            border-color: #0D9488;

            transform: translateY(-2px);
        }

        .pd-local-icon {
            width: 42px;
            height: 42px;

            min-width: 42px;

            display: grid;
            place-items: center;

            color: var(--teal-dark);
            background: #DDF5F0;

            border-radius: 10px;
        }

        .pd-local-icon svg {
            width: 20px;
            height: 20px;
        }

        .pd-local-details {
            display: flex;
            flex-direction: column;
            gap: 5px;

            min-width: 0;
        }

        .pd-local-details strong {
            color: var(--ocean-dark);
            font-size: 13px;

            overflow-wrap: anywhere;
        }

        .pd-language {
            display: inline-flex;
            align-items: center;

            width: fit-content;
            max-width: 100%;

            padding: 4px 9px;

            color: var(--teal-dark);
            background: #E1F5EF;

            border-radius: 6px;

            font-size: 10px;
            font-weight: 700;

            overflow-wrap: anywhere;
        }

        .pd-no-local-names {
            display: flex;
            align-items: flex-start;
            gap: 14px;

            padding: 18px;

            background: #F5F8FA;

            border: 1px dashed #C9D9DF;
            border-radius: 11px;
        }

        .pd-no-local-icon {
            width: 42px;
            height: 42px;

            min-width: 42px;

            display: grid;
            place-items: center;

            color: #647884;
            background: #E5EDF1;

            border-radius: 10px;
        }

        .pd-no-local-icon svg {
            width: 20px;
            height: 20px;
        }

        .pd-no-local-names strong {
            display: block;

            color: var(--ocean-dark);
            font-size: 12px;

            margin-bottom: 6px;
        }

        .pd-no-local-names p {
            color: var(--muted);

            font-size: 11px;
            line-height: 1.8;

            margin: 0;
        }

        /* =====================================
           GEOGRAPHIC DISTRIBUTION
        ===================================== */

        .pd-regions {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;

            margin-top: 17px;
        }

        .pd-region-tag {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            padding: 9px 12px;

            background: #E7F5F1;
            color: var(--teal-dark);

            border: 1px solid #D1EBE3;
            border-radius: 7px;

            font-size: 11px;
            font-weight: 600;
        }

        .pd-region-tag svg {
            width: 14px;
            height: 14px;
        }

        /* =====================================
           RESEARCH SOURCES
        ===================================== */

        .pd-source {
            padding: 17px;

            background: #F8FBFC;

            border: 1px solid var(--border);
            border-radius: 10px;

            color: #526B79;

            font-size: 12px;
            line-height: 1.9;

            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        /* =====================================
           BOTTOM ACTION
        ===================================== */

        .pd-bottom-actions {
            margin-top: 30px;

            display: flex;
            justify-content: flex-start;
        }

        .pd-back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;

            padding: 13px 21px;

            background: var(--teal-dark);

            border-radius: 8px;

            color: white;

            font-size: 12px;
            font-weight: 700;

            transition: .2s ease;
        }

        .pd-back-button:hover {
            background: #115E59;
            transform: translateY(-2px);
        }

        .pd-back-button svg {
            width: 17px;
            height: 17px;
        }

        /* =====================================
           FOOTER
        ===================================== */

        .pd-footer {
            background: var(--ocean-dark);
            color: #A9BEC8;

            padding: 30px 0;
        }

        .pd-footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;

            flex-wrap: wrap;
            gap: 15px;

            font-size: 11px;
        }

        .pd-footer-content p {
            margin: 0;
        }

        .pd-footer-note {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pd-footer-note svg {
            width: 17px;
            height: 17px;
            color: var(--aqua);
        }

        /* =====================================
           RESPONSIVE DESIGN
        ===================================== */

        @media(max-width: 950px) {

            .pd-menu-toggle {
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }

            .pd-menu-toggle svg {
                width: 18px;
                height: 18px;
            }

            .pd-navbar {
                flex-wrap: wrap;
                padding: 14px 0;
            }

            .pd-nav {
                display: none;

                flex-basis: 100%;
                flex-direction: column;
                align-items: stretch;

                gap: 19px;
                padding: 15px 0;
            }

            .pd-nav.is-open {
                display: flex;
            }

            .pd-nav a.active::after {
                display: none;
            }

            .pd-profile {
                grid-template-columns: 1fr;
            }

            .pd-content-grid {
                grid-template-columns: 1fr;
            }

        }

        @media(max-width: 600px) {

            .pd-container {
                width: calc(100% - 32px);
            }

            .pd-brand-name {
                font-size: 22px;
            }

            .pd-brand-caption {
                font-size: 8px;
            }

            .pd-banner {
                padding: 30px 0 75px;
            }

            .pd-banner h1 {
                font-size: 32px;
            }

            .pd-scientific-name {
                font-size: 16px;
            }

            .pd-summary,
            .pd-section {
                padding: 21px;
            }

            .pd-facts {
                grid-template-columns: 1fr;
            }

            .pd-characteristic {
                padding: 14px;
                gap: 12px;
            }

            .pd-content-grid,
            .pd-stack {
                gap: 17px;
            }

            .pd-main {
                padding-bottom: 45px;
            }

            .pd-footer-content {
                flex-direction: column;
                align-items: flex-start;
            }

        }

        @media(prefers-reduced-motion: reduce) {

            .pd-detail *,
            .pd-detail *::before,
            .pd-detail *::after {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important;
            }

        }

    </style>

</head>

<body class="pd-detail">

    <!-- =====================================
         NAVIGATION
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
                Menu
                <i data-lucide="menu"></i>
            </button>

            <nav
                class="pd-nav"
                id="mainNav"
                aria-label="Main navigation"
            >

                <a href="index.php">
                    Home
                </a>

                <a
                    href="species.php"
                    class="active"
                    aria-current="page"
                >
                    Explore Species
                </a>

                <a href="statistics.php">
                    Statistics
                </a>

                <a href="about.php">
                    About
                </a>

                <a
                    href="admin/login.php"
                    class="pd-admin"
                >
                    <i data-lucide="shield-check"></i>
                    Admin Login
                </a>

            </nav>

        </div>

    </header>

    <!-- =====================================
         SPECIES BANNER
    ====================================== -->

    <section class="pd-banner">

        <div class="pd-container">

            <a href="species.php" class="pd-back-link">

                <i data-lucide="arrow-left"></i>

                Back to Species Directory

            </a>

            <span class="pd-kicker">
                MARINE BIODIVERSITY / SPECIES PROFILE
            </span>

            <h1>
                <?= field($species['common_name']) ?>
            </h1>

            <p class="pd-scientific-name">

                <?= field($species['scientific_name']) ?>

            </p>

        </div>

    </section>

    <!-- =====================================
         MAIN CONTENT
    ====================================== -->

    <main class="pd-container pd-main">

        <!-- SPECIES PROFILE -->

        <section class="pd-card pd-profile">

            <!-- SPECIES IMAGE -->

            <figure class="pd-photo">

                <div class="pd-image-wrapper">

                    <div
                        class="pd-image-placeholder"
                        id="imagePlaceholder"
                    >

                        <i data-lucide="fish"></i>

                        <span>Image not available</span>

                    </div>

                    <?php if ($hasImage): ?>

                        <img
                            class="pd-species-image"
                            id="speciesImage"
                            src="<?= escape($imageUrl) ?>"
                            alt="<?= escape($species['common_name']) ?>"
                        >

                    <?php endif; ?>

                </div>

                <?php if (!empty($species['image_credit'])): ?>

                    <figcaption class="pd-image-credit">

                        Image credit:

                        <?= escape($species['image_credit']) ?>

                    </figcaption>

                <?php endif; ?>

            </figure>

            <!-- SPECIES SUMMARY -->

            <div class="pd-summary">

                <div class="pd-section-heading">

                    <i data-lucide="book-open"></i>

                    <h2>Species at a Glance</h2>

                </div>

                <!-- CONSERVATION STATUS -->

                <div class="pd-status-box">

                    <span class="pd-label">
                        Conservation Status
                    </span>

                    <span class="pd-status <?= escape(
                        $category[2] ?? 'status-neutral'
                    ) ?>">

                        <?= field($category[0] ?? $status) ?>

                        <?php if ($statusCode !== ''): ?>
                            (<?= escape($statusCode) ?>)
                        <?php endif; ?>

                    </span>

                    <p class="pd-muted">

                        <?= escape(
                            $category[1] ??
                            'No category explanation is available for this record.'
                        ) ?>

                    </p>

                    <a
                        href="https://www.iucnredlist.org/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="pd-iucn-link"
                    >

                        Consult the IUCN Red List

                        <i data-lucide="external-link"></i>

                    </a>

                </div>

                <!-- BASIC INFORMATION -->

                <div class="pd-facts">

                    <div class="pd-fact">

                        <div class="pd-fact-icon">

                            <i data-lucide="network"></i>

                            <span>Taxonomic Family</span>

                        </div>

                        <strong>
                            <?= field($species['family_name']) ?>
                        </strong>

                    </div>

                    <div class="pd-fact">

                        <div class="pd-fact-icon">

                            <i data-lucide="ruler"></i>

                            <span>Body Size</span>

                        </div>

                        <strong>
                            <?= field($species['fish_size'] ?? null) ?>
                        </strong>

                    </div>

                    <div class="pd-fact">

                        <div class="pd-fact-icon">

                            <i data-lucide="alert-triangle"></i>

                            <span>Venomous or Toxic</span>

                        </div>

                        <strong>
                            <?= field($species['venomous_or_toxic'] ?? null) ?>
                        </strong>

                    </div>

                    <div class="pd-fact">

                        <div class="pd-fact-icon">

                            <i data-lucide="map-pin"></i>

                            <span>Philippine Endemic</span>

                        </div>

                        <strong>
                            <?= field($species['is_endemic'] ?? null) ?>
                        </strong>

                    </div>

                </div>

            </div>

        </section>

        <!-- =================================
             ADDITIONAL INFORMATION
        ================================== -->

        <div class="pd-content-grid">

            <!-- LEFT COLUMN -->

            <div class="pd-stack">

                <!-- SPECIES DESCRIPTION -->

                <section class="pd-card pd-section">

                    <div class="pd-section-heading">

                        <i data-lucide="file-text"></i>

                        <h2>Species Description</h2>

                    </div>

                    <p class="pd-description"><?= field(
                        $species['description'] ?? null
                    ) ?></p>

                    <!-- PHYSICAL CHARACTERISTICS -->

                    <div class="pd-characteristics">

                        <!-- SIZE -->

                        <div class="pd-characteristic">

                            <div class="pd-characteristic-icon">

                                <i data-lucide="ruler"></i>

                            </div>

                            <div>

                                <h3>Size and Length</h3>

                                <p><?= field(
                                    $species['fish_size'] ?? null
                                ) ?></p>

                            </div>

                        </div>

                        <!-- COLOR -->

                        <div class="pd-characteristic">

                            <div class="pd-characteristic-icon">

                                <i data-lucide="palette"></i>

                            </div>

                            <div>

                                <h3>Color and Appearance</h3>

                                <p><?= field(
                                    $species['fish_color'] ?? null
                                ) ?></p>

                            </div>

                        </div>

                        <!-- HABITAT -->

                        <div class="pd-characteristic">

                            <div class="pd-characteristic-icon">

                                <i data-lucide="waves"></i>

                            </div>

                            <div>

                                <h3>Natural Habitat</h3>

                                <p><?= field(
                                    $species['habitat'] ?? null
                                ) ?></p>

                            </div>

                        </div>

                    </div>

                </section>

                <!-- RESEARCH SOURCES -->

                <section class="pd-card pd-section">

                    <div class="pd-section-heading">

                        <i data-lucide="book-open"></i>

                        <h2>Research Sources</h2>

                    </div>

                    <div class="pd-source"><?= field(
                        $species['source'] ?? null
                    ) ?></div>

                </section>

            </div>

            <!-- RIGHT COLUMN -->

            <div class="pd-stack">

                <!-- LOCAL NAMES -->

                <section class="pd-card pd-section">

                    <div class="pd-section-heading">

                        <i data-lucide="languages"></i>

                        <h2>Local Names</h2>

                    </div>

                    <p class="pd-section-subtitle">
                        Regional and language-specific names
                        recorded for this species.
                    </p>

                    <?php if (!empty($localNames)): ?>

                        <div class="pd-local-names-grid">

                            <?php foreach ($localNames as $local): ?>

                                <div class="pd-local-name">

                                    <div class="pd-local-icon">

                                        <i data-lucide="languages"></i>

                                    </div>

                                    <div class="pd-local-details">

                                        <strong>
                                            <?= field($local['name']) ?>
                                        </strong>

                                        <span class="pd-language">
                                            <?= field($local['language']) ?>
                                        </span>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="pd-no-local-names">

                            <div class="pd-no-local-icon">

                                <i data-lucide="book-open"></i>

                            </div>

                            <div>

                                <strong>
                                    No documented local name available
                                </strong>

                                <p>
                                    No verified Philippine regional or
                                    language-specific name has been
                                    recorded for this species in the database.
                                </p>

                            </div>

                        </div>

                    <?php endif; ?>

                </section>

                <!-- GEOGRAPHIC DISTRIBUTION -->

                <section class="pd-card pd-section">

                    <div class="pd-section-heading">

                        <i data-lucide="map-pinned"></i>

                        <h2>Geographic Distribution</h2>

                    </div>

                    <p class="pd-section-subtitle">
                        Documented distribution within Philippine waters.
                    </p>

                    <?php if (!empty($distributionRegions)): ?>

                        <div class="pd-regions">

                            <?php foreach ($distributionRegions as $region): ?>

                                <span class="pd-region-tag">

                                    <i data-lucide="map-pin"></i>

                                    <?= field($region['region_name']) ?>

                                </span>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="pd-muted">
                            No geographic distribution records
                            are currently available.
                        </p>

                    <?php endif; ?>

                </section>

            </div>

        </div>

        <!-- BACK TO DIRECTORY -->

        <div class="pd-bottom-actions">

            <a href="species.php" class="pd-back-button">

                <i data-lucide="arrow-left"></i>

                Back to Species Directory

            </a>

        </div>

    </main>

    <!-- =====================================
         FOOTER
    ====================================== -->

    <footer class="pd-footer">

        <div class="pd-container pd-footer-content">

            <p>
                &copy; <?= date('Y') ?> PinoyDex.
                All rights reserved.
            </p>

            <p class="pd-footer-note">

                <i data-lucide="waves"></i>

                Philippine Reef Fish Biodiversity Database

            </p>

        </div>

    </footer>

    <!-- =====================================
         JAVASCRIPT
    ====================================== -->

    <script>

        document.addEventListener(
            'DOMContentLoaded',
            function () {

                // Initialize Lucide icons

                if (window.lucide) {
                    window.lucide.createIcons();
                }

                // Image fallback

                const speciesImage =
                    document.getElementById('speciesImage');

                const imagePlaceholder =
                    document.getElementById('imagePlaceholder');

                if (speciesImage) {

                    speciesImage.addEventListener(
                        'load',
                        function () {
                            imagePlaceholder.style.display = 'none';
                        }
                    );

                    speciesImage.addEventListener(
                        'error',
                        function () {
                            speciesImage.style.display = 'none';
                            imagePlaceholder.style.display = 'flex';
                        }
                    );

                    if (speciesImage.complete && speciesImage.naturalWidth > 0) {
                        imagePlaceholder.style.display = 'none';
                    }

                }

                // Mobile navigation

                const menuToggle =
                    document.getElementById('menuToggle');

                const mainNav =
                    document.getElementById('mainNav');

                function updateMenu(isOpen) {

                    mainNav.classList.toggle(
                        'is-open',
                        isOpen
                    );

                    menuToggle.setAttribute(
                        'aria-expanded',
                        String(isOpen)
                    );

                    menuToggle.innerHTML = isOpen
                        ? 'Close <i data-lucide="x"></i>'
                        : 'Menu <i data-lucide="menu"></i>';

                    if (window.lucide) {
                        window.lucide.createIcons();
                    }

                }

                menuToggle.addEventListener(
                    'click',
                    function () {

                        updateMenu(
                            !mainNav.classList.contains('is-open')
                        );

                    }
                );

                document.addEventListener(
                    'keydown',
                    function (event) {

                        if (
                            event.key === 'Escape' &&
                            mainNav.classList.contains('is-open')
                        ) {

                            updateMenu(false);
                            menuToggle.focus();

                        }

                    }
                );

                window.addEventListener(
                    'resize',
                    function () {

                        if (window.innerWidth > 950) {
                            updateMenu(false);
                        }

                    }
                );

            }
        );

    </script>

</body>

</html>
