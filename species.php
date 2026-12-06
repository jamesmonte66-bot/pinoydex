
<?php
require_once __DIR__ . '/config/database.php';

/* =========================================
   HELPER FUNCTIONS
========================================= */

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function getParam(string $name): string
{
    $value = $_GET[$name] ?? '';

    return is_string($value) ? trim($value) : '';
}

function statusClass(string $status): string
{
    $status = strtolower(trim($status));

    $classes = [
        'least concern'        => 'status-lc',
        'lc'                   => 'status-lc',

        'near threatened'      => 'status-nt',
        'nt'                   => 'status-nt',

        'vulnerable'           => 'status-vu',
        'vu'                   => 'status-vu',

        'endangered'           => 'status-en',
        'en'                   => 'status-en',

        'critically endangered' => 'status-cr',
        'cr'                    => 'status-cr',

        'extinct in the wild'  => 'status-ew',
        'ew'                   => 'status-ew',

        'extinct'              => 'status-ex',
        'ex'                   => 'status-ex',

        'data deficient'       => 'status-dd',
        'dd'                   => 'status-dd',

        'not evaluated'        => 'status-ne',
        'ne'                   => 'status-ne'
    ];

    return $classes[$status] ?? 'status-default';
}

/* =========================================
   SEARCH AND FILTER PARAMETERS
========================================= */

$search = getParam('search');
$family = getParam('family');
$status = getParam('status');

$page = max(1, (int) getParam('page'));
$perPage = 12;

$where = " WHERE 1=1";
$params = [];

/* Search common, scientific and local names */

if ($search !== '') {

    $where .= " AND (
        s.common_name LIKE :common_search
        OR s.scientific_name LIKE :scientific_search
        OR EXISTS (
            SELECT 1
            FROM local_name ln
            WHERE ln.species_id = s.id
            AND ln.name LIKE :local_search
        )
    )";

    $params['common_search'] = "%$search%";
    $params['scientific_search'] = "%$search%";
    $params['local_search'] = "%$search%";
}

/* Family filter */

if ($family !== '') {
    $where .= " AND s.family_id = :family";
    $params['family'] = $family;
}

/* Conservation status filter */

if ($status !== '') {
    $where .= " AND s.status_id = :status";
    $params['status'] = $status;
}

$from = "
    FROM species s

    INNER JOIN family f
        ON s.family_id = f.id

    INNER JOIN conservation_status cs
        ON s.status_id = cs.id
";

/* =========================================
   COUNT SEARCH RESULTS
========================================= */

$countSql = "SELECT COUNT(*) " . $from . $where;

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);

$totalSpecies = (int) $countStmt->fetchColumn();

$totalPages = max(
    1,
    (int) ceil($totalSpecies / $perPage)
);

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

/* =========================================
   FETCH SPECIES RECORDS
========================================= */

$sql = "
    SELECT
        s.id,
        s.scientific_name,
        s.common_name,
        s.description,
        s.image_url,
        f.family_name,
        cs.status_name
    " . $from . $where . "
    ORDER BY s.common_name ASC, s.id ASC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {

    $stmt->bindValue(
        ':' . $key,
        $value,
        PDO::PARAM_STR
    );
}

$stmt->bindValue(
    ':limit',
    $perPage,
    PDO::PARAM_INT
);

$stmt->bindValue(
    ':offset',
    $offset,
    PDO::PARAM_INT
);

$stmt->execute();

$species = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   FILTER OPTIONS
========================================= */

$families = $pdo->query("
    SELECT id, family_name
    FROM family
    ORDER BY family_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$statuses = $pdo->query("
    SELECT id, status_name
    FROM conservation_status
    ORDER BY status_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   PAGINATION URL
========================================= */

function pageUrl(int $page): string
{
    global $search, $family, $status;

    return 'species.php?' . http_build_query(
        array_filter([
            'search' => $search,
            'family' => $family,
            'status' => $status,
            'page' => $page
        ], function ($value) {
            return $value !== '';
        })
    );
}

$hasFilters = (
    $search !== ''
    || $family !== ''
    || $status !== ''
);

$firstResult = $totalSpecies > 0 ? $offset + 1 : 0;

$lastResult = min(
    $offset + $perPage,
    $totalSpecies
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="Explore Philippine reef fish species, scientific classifications, families, and conservation status."
    >

    <title>Explore Species | PinoyDex</title>

    <!-- Existing CSS -->

    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Google Fonts -->

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- Lucide Icons -->

    <script src="https://unpkg.com/lucide@latest" defer></script>

    <style>

        /* =====================================
           DESIGN SYSTEM
        ===================================== */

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

        body.pinoydex-directory {
            margin: 0;
            background: var(--surface);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .pinoydex-directory h1,
        .pinoydex-directory h2,
        .pinoydex-directory h3,
        .pinoydex-directory p {
            margin: 0;
        }

        .pinoydex-directory a {
            text-decoration: none;
        }

        .pinoydex-directory button,
        .pinoydex-directory input,
        .pinoydex-directory select {
            font-family: inherit;
        }

        .pd-container {
            width: min(1200px, calc(100% - 64px));
            margin-inline: auto;
        }

        .pinoydex-directory a:focus-visible,
        .pinoydex-directory button:focus-visible {
            outline: 3px solid var(--teal);
            outline-offset: 4px;
        }

        /* =====================================
           NAVIGATION BAR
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
            color: var(--ocean-dark);
            letter-spacing: -1px;
            line-height: 1.2;
        }

        .pd-brand-name span {
            color: var(--teal);
        }

        .pd-brand-caption {
            display: block;
            margin-top: 4px;
            color: var(--muted);
            font-size: 9px;
            letter-spacing: 1.1px;
            font-weight: 600;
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
            transition: color .2s;
        }

        .pd-nav a:hover,
        .pd-nav a.active {
            color: var(--teal-dark);
        }

        .pd-nav a.active::after {
            content: "";
            position: absolute;
            bottom: -13px;
            left: 0;
            right: 0;
            height: 3px;
            border-radius: 3px;
            background: var(--teal);
        }

        .pd-nav .pd-admin {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 19px;
            border: 1px solid var(--border);
            border-radius: 9px;
            color: var(--ocean-navy);
        }

        .pd-nav .pd-admin:hover {
            background: var(--ocean-navy);
            color: white;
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

        /* =====================================
           PAGE BANNER
        ===================================== */

        .pd-page-banner {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            background-color: var(--ocean-dark);
            background-image:
                linear-gradient(
                    90deg,
                    rgba(7,30,45,.97),
                    rgba(7,30,45,.83),
                    rgba(7,30,45,.50)
                ),
                url("https://images.unsplash.com/photo-1546026423-cc4642628d2b?auto=format&fit=crop&w=2000&q=85");

            background-size: cover;
            background-position: center 45%;
            padding: 48px 0 95px;
        }

        .pd-breadcrumb {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 9px;
            color: #a9c7cf;
            font-size: 12px;
            margin-bottom: 30px;
        }

        .pd-breadcrumb a {
            color: #d0e1e8;
        }

        .pd-breadcrumb a:hover {
            color: var(--aqua);
        }

        .pd-breadcrumb svg {
            width: 14px;
            height: 14px;
        }

        .pd-breadcrumb .current {
            color: var(--aqua);
        }

        .pd-page-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--aqua);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.7px;
            text-transform: uppercase;
            margin-bottom: 17px;
        }

        .pd-page-label svg {
            width: 17px;
            height: 17px;
        }

        .pd-page-banner h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(32px, 4vw, 49px);
            font-weight: 800;
            letter-spacing: -1.8px;
            line-height: 1.2;
            color: white;
            margin-bottom: 17px;
        }

        .pd-page-description {
            max-width: 680px;
            color: #c0d9df;
            font-size: 15px;
            line-height: 1.85;
        }

        /* =====================================
           SEARCH FILTER PANEL
        ===================================== */

        .pd-directory {
            padding-bottom: 90px;
        }

        .pd-filter-panel {
            position: relative;
            margin-top: -42px;
            z-index: 5;
            padding: 28px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 10px 35px rgba(7,30,45,.06);
        }

        .pd-filter-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 24px;
        }

        .pd-filter-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pd-filter-title svg {
            width: 20px;
            height: 20px;
            color: var(--teal-dark);
        }

        .pd-filter-title h2 {
            color: var(--ocean-dark);
            font-size: 17px;
            font-weight: 700;
        }

        .pd-filter-caption {
            color: var(--muted);
            font-size: 12px;
        }

        .pd-filter-form {
            display: grid;
            grid-template-columns:
                minmax(0, 2fr)
                minmax(0, 1fr)
                minmax(0, 1.2fr)
                auto;

            align-items: end;
            gap: 16px;
        }

        .pd-field {
            min-width: 0;
        }

        .pd-field label {
            display: block;
            color: var(--text);
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .pd-input-wrapper {
            position: relative;
        }

        .pd-input-wrapper > svg {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: var(--muted);
            pointer-events: none;
        }

        .pd-field input,
        .pd-field select {
            width: 100%;
            min-width: 0;
            height: 48px;
            background: #f9fbfc;
            border: 1px solid #dce5e9;
            border-radius: 8px;
            padding: 0 13px;
            font-size: 13px;
            color: var(--text);
            outline: none;
            transition: .2s ease;
        }

        .pd-field input {
            padding-left: 42px;
        }

        .pd-field input::placeholder {
            color: #82939e;
        }

        .pd-field input:focus,
        .pd-field select:focus {
            background: white;
            border-color: var(--teal);
            box-shadow: 0 0 0 3px rgba(13,148,136,.10);
        }

        .pd-field select {
            cursor: pointer;
        }

        .pd-search-btn {
            height: 48px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 0 22px;
            background: var(--teal-dark);
            color: white;
            border: 0;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s ease;
        }

        .pd-search-btn:hover {
            background: #115e59;
        }

        .pd-search-btn svg {
            width: 17px;
            height: 17px;
        }

        .pd-filter-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            padding-top: 19px;
            margin-top: 22px;
            border-top: 1px solid var(--border);
        }

        .pd-filter-tip {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .pd-filter-tip svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            color: var(--teal);
        }

        .pd-clear-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--teal-dark);
            font-size: 12px;
            font-weight: 700;
        }

        .pd-clear-btn:hover {
            text-decoration: underline;
        }

        .pd-clear-btn svg {
            width: 15px;
            height: 15px;
        }

        /* =====================================
           RESULTS HEADER
        ===================================== */

        .pd-results-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            margin: 40px 0 25px;
        }

        .pd-results-header h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ocean-dark);
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.7px;
            margin-bottom: 8px;
        }

        .pd-results-description {
            color: var(--muted);
            font-size: 13px;
        }

        .pd-result-count {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            color: var(--teal-dark);
            background: #e7f5f1;
            border: 1px solid #d2eae4;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .pd-result-count svg {
            width: 17px;
            height: 17px;
        }

        /* =====================================
           SPECIES CARD GRID
        ===================================== */

        .pd-species-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 24px;
        }

        .pd-species-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            transition: .25s ease;
            box-shadow: 0 3px 10px rgba(7,30,45,.025);
        }

        .pd-species-card:hover {
            transform: translateY(-5px);
            border-color: #a9d4cc;
            box-shadow: 0 12px 30px rgba(7,30,45,.08);
        }

        /* Species image */

        .pd-image-wrapper {
            position: relative;
            overflow: hidden;
            aspect-ratio: 4 / 3;
            background: #e4eff2;
        }

        .pd-species-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .5s ease;
        }

        .pd-species-card:hover .pd-species-image {
            transform: scale(1.05);
        }

        .pd-image-placeholder {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            background: linear-gradient(
                135deg,
                #e6f3f2,
                #dcebf1
            );
            color: #71929e;
            font-size: 12px;
        }

        .pd-image-placeholder svg {
            width: 48px;
            height: 48px;
            stroke-width: 1.2;
        }

        /* Species information */

        .pd-card-content {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 21px;
        }

        .pd-card-content h3 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ocean-dark);
            font-weight: 800;
            font-size: 18px;
            line-height: 1.4;
            overflow-wrap: anywhere;
            margin-bottom: 7px;
        }

        .pd-scientific-name {
            color: var(--muted);
            font-style: italic;
            font-size: 13px;
            line-height: 1.6;
            overflow-wrap: anywhere;
            margin-bottom: 19px !important;
        }

        .pd-species-meta {
            display: flex;
            flex-direction: column;
            gap: 16px;
            border-top: 1px solid var(--border);
            padding-top: 19px;
            margin-bottom: 22px;
        }

        .pd-meta-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .pd-meta-row > svg {
            width: 17px;
            height: 17px;
            color: #78929b;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .pd-meta-label {
            display: block;
            color: var(--muted);
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .6px;
            margin-bottom: 6px;
        }

        .pd-meta-value {
            color: var(--text);
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /* =====================================
           CONSERVATION STATUS COLORS
        ===================================== */

        .pd-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 9px;
            border-radius: 5px;
            font-size: 10px;
            font-weight: 700;
            line-height: 1.4;
        }

        .pd-status::before {
            content: "";
            width: 6px;
            height: 6px;
            flex-shrink: 0;
            border-radius: 50%;
            background: currentColor;
        }

        .status-lc {
            background: #dcfce7;
            color: #166534;
        }

        .status-nt {
            background: #ecfccb;
            color: #3f6212;
        }

        .status-vu {
            background: #fef3c7;
            color: #92400e;
        }

        .status-en {
            background: #ffedd5;
            color: #9a3412;
        }

        .status-cr {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-ew {
            background: #f3e8ff;
            color: #6b21a8;
        }

        .status-ex {
            background: #1f2937;
            color: #ffffff;
        }

        .status-dd,
        .status-ne,
        .status-default {
            background: #e9eef2;
            color: #475569;
        }

        /* =====================================
           VIEW DETAILS BUTTON
        ===================================== */

        .pd-details-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: auto;
            padding: 12px 14px;
            background: #f0f8f6;
            border: 1px solid #dceee8;
            color: var(--teal-dark);
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            transition: .2s ease;
        }

        .pd-details-link svg {
            width: 17px;
            height: 17px;
            transition: transform .2s;
        }

        .pd-details-link:hover {
            color: white;
            background: var(--teal-dark);
            border-color: var(--teal-dark);
        }

        .pd-details-link:hover svg {
            transform: translateX(3px);
        }

        /* =====================================
           EMPTY STATE
        ===================================== */

        .pd-empty {
            grid-column: 1 / -1;
            padding: 75px 25px;
            background: white;
            border: 1px dashed #cedde2;
            border-radius: 16px;
            text-align: center;
        }

        .pd-empty-icon {
            display: grid;
            place-items: center;
            width: 82px;
            height: 82px;
            margin: 0 auto 25px;
            background: #eaf5f3;
            color: var(--teal-dark);
            border-radius: 50%;
        }

        .pd-empty-icon svg {
            width: 36px;
            height: 36px;
            stroke-width: 1.5;
        }

        .pd-empty h3 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ocean-dark);
            font-size: 24px;
            margin-bottom: 13px;
        }

        .pd-empty p {
            max-width: 430px;
            margin: 0 auto 25px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .pd-empty a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--teal-dark);
            color: white;
            padding: 13px 22px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .pd-empty a svg {
            width: 16px;
            height: 16px;
        }

        /* =====================================
           PAGINATION
        ===================================== */

        .pd-pagination-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 38px;
            padding-top: 26px;
            border-top: 1px solid var(--border);
        }

        .pd-pagination-info {
            color: var(--muted);
            font-size: 13px;
        }

        .pd-pagination {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 7px;
        }

        .pd-page-link {
            min-width: 39px;
            height: 39px;
            padding: 0 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: white;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .pd-page-link svg {
            width: 17px;
            height: 17px;
        }

        .pd-page-link:hover {
            border-color: var(--teal);
            color: var(--teal-dark);
        }

        .pd-page-link.active {
            color: white;
            background: var(--teal-dark);
            border-color: var(--teal-dark);
        }

        .pd-page-link.disabled {
            opacity: .4;
            pointer-events: none;
        }

        /* =====================================
           FOOTER
        ===================================== */

        .pd-footer {
            background: var(--ocean-dark);
            color: #a9bec8;
            padding: 45px 0 0;
            text-align: left;
        }

        .pd-footer-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 30px;
            padding-bottom: 30px;
        }

        .pd-footer .pd-brand-name {
            color: white;
        }

        .pd-footer .pd-brand-name span {
            color: var(--aqua);
        }

        .pd-footer .pd-brand-caption {
            color: #a9bec8;
        }

        .pd-footer-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
        }

        .pd-footer-nav a {
            color: #a9bec8;
            font-size: 13px;
        }

        .pd-footer-nav a:hover {
            color: var(--aqua);
        }

        .pd-footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            border-top: 1px solid rgba(255,255,255,.1);
            padding: 24px 0;
            font-size: 12px;
        }

        .pd-footer-note {
            display: inline-flex;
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

        @media (max-width: 1100px) {

            .pd-species-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .pd-filter-form {
                grid-template-columns: 1fr 1fr;
            }

        }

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
                background: white;
                border-bottom: 1px solid var(--border);
                flex-direction: column;
                align-items: stretch;
                gap: 24px;
                box-shadow: 0 12px 20px rgba(0,0,0,.06);
            }

            .pd-nav.is-open {
                display: flex;
            }

            .pd-nav a.active::after {
                display: none;
            }

        }

        @media (max-width: 768px) {

            .pd-container {
                width: calc(100% - 40px);
            }

            .pd-page-banner {
                padding: 35px 0 85px;
            }

            .pd-page-banner h1 {
                letter-spacing: -1px;
            }

            .pd-filter-panel {
                padding: 22px;
            }

            .pd-filter-caption {
                display: none;
            }

            .pd-species-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 16px;
            }

            .pd-card-content {
                padding: 17px;
            }

            .pd-directory {
                padding-bottom: 60px;
            }

            .pd-pagination-wrapper {
                justify-content: center;
            }

        }

        @media (max-width: 520px) {

            .pd-container {
                width: calc(100% - 32px);
            }

            .pd-brand-name {
                font-size: 22px;
            }

            .pd-brand-caption {
                font-size: 8px;
            }

            .pd-filter-form {
                grid-template-columns: 1fr;
            }

            .pd-search-btn {
                width: 100%;
            }

            .pd-species-grid {
                grid-template-columns: 1fr;
            }

            .pd-card-content {
                padding: 22px;
            }

            .pd-results-header h2 {
                font-size: 22px;
            }

            .pd-footer-bottom {
                flex-direction: column;
                align-items: flex-start;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .pinoydex-directory * {
                animation: none !important;
                transition: none !important;
            }

        }

    </style>

</head>

<body class="pinoydex-directory">

    <!-- =====================================
         NAVIGATION
    ====================================== -->

    <header class="pd-header">

        <div class="pd-container pd-navbar">

            <a href="index.php" class="pd-brand">

                <div class="pd-brand-icon">
                    <i data-lucide="fish"
                       aria-hidden="true"></i>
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

            <nav class="pd-nav"
                 id="mainNav"
                 aria-label="Main navigation">

                <a href="index.php">
                    Home
                </a>

                <a href="species.php"
                   class="active"
                   aria-current="page">
                    Explore Species
                </a>

                <a href="statistics.php">
                    Statistics
                </a>

                <a href="about.php">
                    About
                </a>

                <a href="admin/login.php"
                   class="pd-admin">

                    <i data-lucide="shield-check"></i>

                    Admin Login

                </a>

            </nav>

        </div>

    </header>

    <main>

        <!-- =================================
             PAGE BANNER
        ================================== -->

        <section class="pd-page-banner">

            <div class="pd-container">

                <div class="pd-breadcrumb">

                    <a href="index.php">
                        Home
                    </a>

                    <i data-lucide="chevron-right"></i>

                    <span class="current">
                        Explore Species
                    </span>

                </div>

                <div class="pd-page-label">

                    <i data-lucide="fish"></i>

                    Marine Biodiversity Directory

                </div>

                <h1>
                    Explore Philippine Reef Fish
                </h1>

                <p class="pd-page-description">

                    Discover, identify, and learn about the diverse
                    reef fish species found in Philippine waters.
                    Explore scientific classifications, families,
                    and conservation status.

                </p>

            </div>

        </section>

        <div class="pd-container pd-directory">

            <!-- =============================
                 SEARCH AND FILTERS
            ============================== -->

            <section class="pd-filter-panel"
                     aria-label="Species filters">

                <div class="pd-filter-heading">

                    <div class="pd-filter-title">

                        <i data-lucide="sliders-horizontal"></i>

                        <h2>Find a Species</h2>

                    </div>

                    <span class="pd-filter-caption">
                        Refine your search results
                    </span>

                </div>

                <form
                    method="GET"
                    action="species.php"
                    class="pd-filter-form"
                >

                    <!-- Search -->

                    <div class="pd-field">

                        <label for="search">
                            Search Species
                        </label>

                        <div class="pd-input-wrapper">

                            <i data-lucide="search"></i>

                            <input
                                type="search"
                                id="search"
                                name="search"
                                placeholder="Common, scientific, or local name..."
                                value="<?= e($search) ?>"
                            >

                        </div>

                    </div>

                    <!-- Family filter -->

                    <div class="pd-field">

                        <label for="family">
                            Fish Family
                        </label>

                        <select id="family" name="family">

                            <option value="">
                                All Families
                            </option>

                            <?php foreach ($families as $f): ?>

                                <option
                                    value="<?= e($f['id']) ?>"

                                    <?= $family === (string) $f['id']
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= e($f['family_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Status filter -->

                    <div class="pd-field">

                        <label for="status">
                            Conservation Status
                        </label>

                        <select id="status" name="status">

                            <option value="">
                                All Statuses
                            </option>

                            <?php foreach ($statuses as $s): ?>

                                <option
                                    value="<?= e($s['id']) ?>"

                                    <?= $status === (string) $s['id']
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= e($s['status_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Submit -->

                    <button type="submit"
                            class="pd-search-btn">

                        <i data-lucide="search"></i>

                        Search

                    </button>

                </form>

                <div class="pd-filter-bottom">

                    <div class="pd-filter-tip">

                        <i data-lucide="info"></i>

                        Search using English, scientific,
                        or recorded local fish names.

                    </div>

                    <?php if ($hasFilters): ?>

                        <a href="species.php"
                           class="pd-clear-btn">

                            <i data-lucide="rotate-ccw"></i>

                            Clear All Filters

                        </a>

                    <?php endif; ?>

                </div>

            </section>

            <!-- =============================
                 RESULTS HEADER
            ============================== -->

            <section class="pd-results-header">

                <div>

                    <h2>Species Directory</h2>

                    <p class="pd-results-description">

                        <?php if ($search !== ''): ?>

                            Search results for
                            “<?= e($search) ?>”

                        <?php else: ?>

                            Browse available reef fish profiles.

                        <?php endif; ?>

                    </p>

                </div>

                <div class="pd-result-count">

                    <i data-lucide="fish"></i>

                    <?= number_format($totalSpecies) ?>

                    <?= $totalSpecies === 1
                        ? 'species found'
                        : 'species found' ?>

                </div>

            </section>

            <!-- =============================
                 SPECIES GRID
            ============================== -->

            <section class="pd-species-grid"
                     aria-label="Species search results">

                <?php if (!empty($species)): ?>

                    <?php foreach ($species as $fish): ?>

                        <article class="pd-species-card">

                            <!-- Species image -->

                            <div class="pd-image-wrapper">

                                <div class="pd-image-placeholder">

                                    <i data-lucide="fish"></i>

                                    <span>Image not available</span>

                                </div>

                                <?php if (!empty($fish['image_url'])): ?>

                                    <img
                                        class="pd-species-image"
                                        src="<?= e($fish['image_url']) ?>"
                                        alt="<?= e($fish['common_name']) ?>"
                                        loading="lazy"
                                        decoding="async"
                                        style="position:relative;"
                                        onerror="this.style.display='none';"
                                    >

                                <?php endif; ?>

                            </div>

                            <!-- Species information -->

                            <div class="pd-card-content">

                                <h3>
                                    <?= e($fish['common_name']) ?>
                                </h3>

                                <p class="pd-scientific-name">

                                    <?= e($fish['scientific_name']) ?>

                                </p>

                                <div class="pd-species-meta">

                                    <!-- Family -->

                                    <div class="pd-meta-row">

                                        <i data-lucide="network"></i>

                                        <div>

                                            <span class="pd-meta-label">
                                                Family
                                            </span>

                                            <span class="pd-meta-value">

                                                <?= e($fish['family_name']) ?>

                                            </span>

                                        </div>

                                    </div>

                                    <!-- Conservation status -->

                                    <div class="pd-meta-row">

                                        <i data-lucide="shield-check"></i>

                                        <div>

                                            <span class="pd-meta-label">

                                                Conservation Status

                                            </span>

                                            <span class="pd-status <?= e(
                                                statusClass(
                                                    (string) $fish['status_name']
                                                )
                                            ) ?>">

                                                <?= e($fish['status_name']) ?>

                                            </span>

                                        </div>

                                    </div>

                                </div>

                                <!-- Details -->

                                <a
                                    class="pd-details-link"
                                    href="species-detail.php?id=<?= (int) $fish['id'] ?>"
                                    aria-label="View details of <?= e($fish['common_name']) ?>"
                                >

                                    View Species Details

                                    <i data-lucide="arrow-right"></i>

                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <!-- Empty search results -->

                    <div class="pd-empty">

                        <div class="pd-empty-icon">

                            <i data-lucide="search-x"></i>

                        </div>

                        <h3>No species found</h3>

                        <p>

                            <?php if ($hasFilters): ?>

                                We couldn't find any species matching
                                your search or selected filters.
                                Try a different keyword or clear your filters.

                            <?php else: ?>

                                There are currently no species records
                                available in the directory.

                            <?php endif; ?>

                        </p>

                        <a href="species.php">

                            <i data-lucide="rotate-ccw"></i>

                            <?= $hasFilters
                                ? 'Reset Search Filters'
                                : 'Refresh Directory' ?>

                        </a>

                    </div>

                <?php endif; ?>

            </section>

            <!-- =============================
                 PAGINATION
            ============================== -->

            <?php if ($totalSpecies > 0): ?>

                <div class="pd-pagination-wrapper">

                    <p class="pd-pagination-info">

                        Showing

                        <strong><?= $firstResult ?></strong>

                        to

                        <strong><?= $lastResult ?></strong>

                        of

                        <strong>
                            <?= number_format($totalSpecies) ?>
                        </strong>

                        species

                    </p>

                    <?php if ($totalPages > 1): ?>

                        <nav class="pd-pagination"
                             aria-label="Species pagination">

                            <!-- Previous -->

                            <?php if ($page > 1): ?>

                                <a
                                    class="pd-page-link"
                                    href="<?= e(pageUrl($page - 1)) ?>"
                                    aria-label="Previous page"
                                >

                                    <i data-lucide="chevron-left"></i>

                                </a>

                            <?php else: ?>

                                <span class="pd-page-link disabled"
                                      aria-disabled="true">

                                    <i data-lucide="chevron-left"></i>

                                </span>

                            <?php endif; ?>

                            <!-- Page numbers -->

                            <?php
                            $startPage = max(1, $page - 2);

                            $endPage = min(
                                $totalPages,
                                $page + 2
                            );
                            ?>

                            <?php if ($startPage > 1): ?>

                                <a class="pd-page-link"
                                   href="<?= e(pageUrl(1)) ?>">
                                    1
                                </a>

                                <?php if ($startPage > 2): ?>
                                    <span>...</span>
                                <?php endif; ?>

                            <?php endif; ?>

                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                                <a
                                    href="<?= e(pageUrl($i)) ?>"

                                    class="pd-page-link <?= $i === $page
                                        ? 'active'
                                        : '' ?>"

                                    <?= $i === $page
                                        ? 'aria-current="page"'
                                        : '' ?>
                                >

                                    <?= $i ?>

                                </a>

                            <?php endfor; ?>

                            <?php if ($endPage < $totalPages): ?>

                                <?php if ($endPage < $totalPages - 1): ?>
                                    <span>...</span>
                                <?php endif; ?>

                                <a class="pd-page-link"
                                   href="<?= e(pageUrl($totalPages)) ?>">

                                    <?= $totalPages ?>

                                </a>

                            <?php endif; ?>

                            <!-- Next -->

                            <?php if ($page < $totalPages): ?>

                                <a
                                    class="pd-page-link"
                                    href="<?= e(pageUrl($page + 1)) ?>"
                                    aria-label="Next page"
                                >

                                    <i data-lucide="chevron-right"></i>

                                </a>

                            <?php else: ?>

                                <span class="pd-page-link disabled"
                                      aria-disabled="true">

                                    <i data-lucide="chevron-right"></i>

                                </span>

                            <?php endif; ?>

                        </nav>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </main>

    <!-- =====================================
         FOOTER
    ====================================== -->

    <footer class="pd-footer">

        <div class="pd-container">

            <div class="pd-footer-top">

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

                <div class="pd-footer-nav">

                    <a href="index.php">Home</a>

                    <a href="species.php">Explore Species</a>

                    <a href="statistics.php">Statistics</a>

                    <a href="about.php">About</a>

                </div>

            </div>

            <div class="pd-footer-bottom">

                <p>

                    &copy; <?= date('Y') ?> PinoyDex.
                    All rights reserved.

                </p>

                <p class="pd-footer-note">

                    <i data-lucide="waves"></i>

                    Exploring Philippine Marine Biodiversity

                </p>

            </div>

        </div>

    </footer>

    <!-- =====================================
         JAVASCRIPT
    ====================================== -->

    <script>

        document.addEventListener(
            "DOMContentLoaded",
            function () {

                // Initialize icons

                if (window.lucide) {
                    window.lucide.createIcons();
                }

                const menuToggle =
                    document.getElementById("menuToggle");

                const mainNav =
                    document.getElementById("mainNav");

                function updateMenu(isOpen) {

                    mainNav.classList.toggle(
                        "is-open",
                        isOpen
                    );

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

                }

                menuToggle.addEventListener(
                    "click",
                    function () {

                        updateMenu(
                            !mainNav.classList.contains("is-open")
                        );

                    }
                );

                mainNav.querySelectorAll("a").forEach(
                    function (link) {

                        link.addEventListener(
                            "click",
                            function () {
                                updateMenu(false);
                            }
                        );

                    }
                );

                document.addEventListener(
                    "keydown",
                    function (event) {

                        if (
                            event.key === "Escape"
                            && mainNav.classList.contains("is-open")
                        ) {

                            updateMenu(false);
                            menuToggle.focus();

                        }

                    }
                );

                window.addEventListener(
                    "resize",
                    function () {

                        if (
                            window.innerWidth > 950
                            && mainNav.classList.contains("is-open")
                        ) {
                            updateMenu(false);
                        }

                    }
                );

            }
        );

    </script>

</body>

</html>
