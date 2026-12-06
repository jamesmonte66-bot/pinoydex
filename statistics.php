
<?php
require_once __DIR__ . '/config/database.php';

/* =========================================
   1. HELPER FUNCTIONS
========================================= */

function escape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function percentage(int|float $value, int|float $total): float
{
    return $total > 0
        ? round(($value / $total) * 100, 1)
        : 0.0;
}

function conservationColor(string $status): string
{
    $status = strtolower(trim($status));

    $colors = [
        'least concern' => '#16a34a',
        'lc' => '#16a34a',
        'near threatened' => '#84cc16',
        'nt' => '#84cc16',
        'vulnerable' => '#eab308',
        'vu' => '#eab308',
        'endangered' => '#f97316',
        'en' => '#f97316',
        'critically endangered' => '#dc2626',
        'cr' => '#dc2626',
        'extinct in the wild' => '#7c3aed',
        'ew' => '#7c3aed',
        'extinct' => '#1f2937',
        'ex' => '#1f2937',
        'data deficient' => '#94a3b8',
        'dd' => '#94a3b8',
        'not evaluated' => '#cbd5e1',
        'ne' => '#cbd5e1'
    ];

    $status = preg_replace(
        '/\s*\([a-z]{2}\)\s*$/i',
        '',
        $status
    ) ?? '';

    return $colors[$status] ?? '#64748b';
}

function jsonData(mixed $value): string
{
    $json = json_encode(
        $value,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    return $json !== false ? $json : 'null';
}

/* =========================================
   2. SUMMARY STATISTICS
========================================= */

// Total recorded species
$totalSpecies = (int) $pdo->query("
    SELECT COUNT(*) FROM species
")->fetchColumn();

// Philippine endemic species
$totalEndemic = (int) $pdo->query("
    SELECT COUNT(*)
    FROM species
    WHERE is_endemic = 'Yes'
")->fetchColumn();

// Non-endemic species
$totalNonEndemic = (int) $pdo->query("
    SELECT COUNT(*)
    FROM species
    WHERE is_endemic = 'No'
")->fetchColumn();

// Unclassified endemic records
$totalUnknown = max(
    0,
    $totalSpecies - $totalEndemic - $totalNonEndemic
);

// Total fish families
$totalFamilies = (int) $pdo->query("
    SELECT COUNT(*) FROM family
")->fetchColumn();

// Total geographic regions
$totalRegions = (int) $pdo->query("
    SELECT COUNT(*) FROM region
")->fetchColumn();

/* =========================================
   3. CONSERVATION STATUS STATISTICS
========================================= */

$statusStmt = $pdo->query("
    SELECT
        cs.status_name,
        COUNT(s.id) AS total
    FROM conservation_status cs
    LEFT JOIN species s
        ON cs.id = s.status_id
    GROUP BY cs.id, cs.status_name
    ORDER BY cs.status_name ASC
");

$statusStats = $statusStmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   4. FISH FAMILY STATISTICS
========================================= */

$familyStmt = $pdo->query("
    SELECT
        f.family_name,
        COUNT(s.id) AS total
    FROM family f
    LEFT JOIN species s
        ON f.id = s.family_id
    GROUP BY f.id, f.family_name
    HAVING COUNT(s.id) > 0
    ORDER BY total DESC, f.family_name ASC
");

$familyStats = $familyStmt->fetchAll(PDO::FETCH_ASSOC);

$topFamilies = array_slice($familyStats, 0, 10);

/* =========================================
   5. GEOGRAPHIC DISTRIBUTION
========================================= */

$regionStats = [];
$totalSulu = 0;
$regionRelationshipAvailable = true;

try {

    $regionStmt = $pdo->query("
        SELECT
            r.region_name,
            COUNT(DISTINCT s.id) AS total
        FROM region r
        LEFT JOIN species_region sr
            ON r.id = sr.region_id
        LEFT JOIN species s
            ON sr.species_id = s.id
        GROUP BY r.id, r.region_name
        ORDER BY total DESC, r.region_name ASC
    ");

    $regionStats = $regionStmt->fetchAll(PDO::FETCH_ASSOC);

    // Sulu Archipelago species count
    $suluStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT s.id)
        FROM species s
        INNER JOIN species_region sr
            ON s.id = sr.species_id
        INNER JOIN region r
            ON sr.region_id = r.id
        WHERE LOWER(TRIM(r.region_name)) = :region
    ");

    $suluStmt->execute([
        'region' => 'sulu archipelago'
    ]);

    $totalSulu = (int) $suluStmt->fetchColumn();

} catch (PDOException $e) {

    // Keep the dashboard operational if the
    // geographic relationship table is unavailable.
    $regionRelationshipAvailable = false;

    $regionStats = [];
    $totalSulu = 0;

}

/* =========================================
   6. CHART DATA PREPARATION
========================================= */

// Conservation chart
$statusLabels = [];
$statusValues = [];
$statusColors = [];

foreach ($statusStats as $status) {

    $statusLabels[] = $status['status_name'];

    $statusValues[] = (int) $status['total'];

    $statusColors[] = conservationColor(
        (string) $status['status_name']
    );
}

// Include species without a conservation classification
$classifiedTotal = array_sum($statusValues);

$unclassifiedStatus = max(
    0,
    $totalSpecies - $classifiedTotal
);

if ($unclassifiedStatus > 0) {

    $statusLabels[] = 'Unclassified';

    $statusValues[] = $unclassifiedStatus;

    $statusColors[] = '#64748b';

}

// Family chart
$familyLabels = array_column(
    $topFamilies,
    'family_name'
);

$familyValues = array_map(
    'intval',
    array_column($topFamilies, 'total')
);

// Geographic chart
$activeRegions = array_values(
    array_filter(
        $regionStats,
        fn($region) => (int) $region['total'] > 0
    )
);

$topRegions = array_slice($activeRegions, 0, 10);

$regionLabels = array_column(
    $topRegions,
    'region_name'
);

$regionValues = array_map(
    'intval',
    array_column($topRegions, 'total')
);

/* =========================================
   7. SUMMARY CARDS
========================================= */

$summaryCards = [

    [
        'label' => 'Total Recorded Species',
        'value' => $totalSpecies,
        'icon' => 'fish',
        'color' => 'teal',
        'description' => 'Species stored in the database'
    ],

    [
        'label' => 'Philippine Endemic',
        'value' => $totalEndemic,
        'icon' => 'map-pin',
        'color' => 'green',
        'description' => percentage(
            $totalEndemic,
            $totalSpecies
        ) . '% of recorded species'
    ],

    [
        'label' => 'Non-Endemic Species',
        'value' => $totalNonEndemic,
        'icon' => 'waves',
        'color' => 'blue',
        'description' => percentage(
            $totalNonEndemic,
            $totalSpecies
        ) . '% of recorded species'
    ],

    [
        'label' => 'Fish Families',
        'value' => $totalFamilies,
        'icon' => 'network',
        'color' => 'purple',
        'description' => 'Registered taxonomic families'
    ],

    [
        'label' => 'Geographic Regions',
        'value' => $totalRegions,
        'icon' => 'map',
        'color' => 'orange',
        'description' => 'Registered geographic areas'
    ],

    [
        'label' => 'Sulu Archipelago',
        'value' => $totalSulu,
        'icon' => 'map-pinned',
        'color' => 'teal',
        'description' => 'Species linked to this region'
    ]

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Explore Philippine reef fish biodiversity, endemic species, conservation status, fish families, and geographic distribution.">

    <title>Biodiversity Statistics | PinoyDex</title>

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

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js" defer></script>

    <style>

        /* =====================================
           1. GLOBAL DESIGN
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

        body.pd-statistics {
            margin: 0;
            background: var(--surface);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .pd-statistics h1,
        .pd-statistics h2,
        .pd-statistics h3,
        .pd-statistics p {
            margin-top: 0;
        }

        .pd-statistics a {
            text-decoration: none;
        }

        .pd-container {
            width: min(1250px, calc(100% - 64px));
            margin-inline: auto;
        }

        .pd-statistics a:focus-visible,
        .pd-statistics button:focus-visible {
            outline: 3px solid var(--teal);
            outline-offset: 4px;
        }

        /* =====================================
           2. NAVIGATION BAR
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
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 82px;
            gap: 30px;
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
            flex-shrink: 0;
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
            color: var(--ocean-dark);
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
            line-height: 1.2;
        }

        .pd-brand-name span {
            color: var(--teal);
        }

        .pd-brand-caption {
            display: block;
            color: var(--muted);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 1px;
            margin-top: 5px;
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

        .pd-admin {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            border: 1px solid var(--border);
            border-radius: 8px;
        }

        .pd-admin:hover {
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
            background: white;
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--ocean-dark);
            padding: 10px 14px;
            cursor: pointer;
        }

        /* =====================================
           3. HERO BANNER
        ===================================== */

        .pd-banner {
            padding: 45px 0 100px;

            background-image:
                linear-gradient(
                    90deg,
                    rgba(7,30,45,.98),
                    rgba(7,30,45,.85),
                    rgba(7,30,45,.55)
                ),
                url("https://images.unsplash.com/photo-1546026423-cc4642628d2b?auto=format&fit=crop&w=2000&q=85");

            background-color: var(--ocean-dark);
            background-size: cover;
            background-position: center;
        }

        .pd-breadcrumb {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #a9c7cf;
            font-size: 12px;
            margin-bottom: 26px;
        }

        .pd-breadcrumb a {
            color: #d0e1e8;
        }

        .pd-breadcrumb a:hover {
            color: var(--aqua);
        }

        .pd-breadcrumb svg {
            width: 15px;
            height: 15px;
        }

        .pd-breadcrumb span {
            color: var(--aqua);
        }

        .pd-banner-label {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: var(--aqua);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.7px;
            margin-bottom: 17px;
        }

        .pd-banner-label svg {
            width: 18px;
            height: 18px;
        }

        .pd-banner h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(32px, 4.5vw, 49px);
            font-weight: 800;
            color: white;
            letter-spacing: -1.7px;
            margin-bottom: 16px;
        }

        .pd-banner p {
            max-width: 700px;
            color: #c0d9df;
            font-size: 15px;
            line-height: 1.85;
        }

        /* =====================================
           4. MAIN DASHBOARD
        ===================================== */

        .pd-dashboard {
            position: relative;
            margin-top: -48px;
            padding-bottom: 80px;
        }

        /* =====================================
           5. SUMMARY CARDS
        ===================================== */

        .pd-summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0,1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .pd-stat-card {
            min-width: 0;
            padding: 25px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(7,30,45,.04);
            transition: .25s ease;
        }

        .pd-stat-card:hover {
            transform: translateY(-4px);
            border-color: #abd6cc;
            box-shadow: 0 10px 25px rgba(7,30,45,.07);
        }

        .pd-stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 20px;
        }

        .pd-stat-icon {
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            border-radius: 12px;
        }

        .pd-stat-icon svg {
            width: 24px;
            height: 24px;
            stroke-width: 1.8;
        }

        .icon-teal {
            background: #e3f5f0;
            color: #0f766e;
        }

        .icon-green {
            background: #dcfce7;
            color: #15803d;
        }

        .icon-blue {
            background: #e0f2fe;
            color: #0369a1;
        }

        .icon-purple {
            background: #ede9fe;
            color: #7c3aed;
        }

        .icon-orange {
            background: #fff3df;
            color: #c2410c;
        }

        .pd-stat-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--muted);
            font-size: 10px;
            font-weight: 600;
        }

        .pd-stat-tag::before {
            content: "";
            width: 6px;
            height: 6px;
            background: var(--teal);
            border-radius: 50%;
        }

        .pd-stat-number {
            color: var(--ocean-dark);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 38px;
            font-weight: 800;
            letter-spacing: -1.4px;
            line-height: 1.2;
            margin-bottom: 10px;
            font-variant-numeric: tabular-nums;
        }

        .pd-stat-card h3 {
            color: var(--text);
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .pd-stat-description {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        /* =====================================
           6. SECTION HEADINGS
        ===================================== */

        .pd-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            margin: 38px 0 23px;
        }

        .pd-section-header h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ocean-dark);
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -.6px;
            margin-bottom: 8px;
        }

        .pd-section-header p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .pd-data-note {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--teal-dark);
            font-size: 12px;
            font-weight: 600;
        }

        .pd-data-note svg {
            width: 16px;
            height: 16px;
        }

        /* =====================================
           7. CHART CARDS
        ===================================== */

        .pd-chart-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 24px;
            margin-bottom: 25px;
        }

        .pd-card {
            min-width: 0;
            padding: 28px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(7,30,45,.035);
        }

        .pd-card-heading {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            margin-bottom: 24px;
        }

        .pd-card-heading-icon {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: #e7f5f1;
            color: var(--teal-dark);
            border-radius: 10px;
        }

        .pd-card-heading-icon svg {
            width: 21px;
            height: 21px;
        }

        .pd-card-heading h2 {
            color: var(--ocean-dark);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 18px;
            font-weight: 800;
            line-height: 1.5;
            margin-bottom: 4px;
        }

        .pd-card-heading p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .pd-chart-wrapper {
            position: relative;
            width: 100%;
            height: 320px;
        }

        .pd-chart-tall {
            height: 410px;
        }

        /* =====================================
           8. CHART LEGEND
        ===================================== */

        .pd-legend {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 13px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        .pd-legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font-size: 11px;
        }

        .pd-legend-dot {
            width: 10px;
            height: 10px;
            flex-shrink: 0;
            border-radius: 3px;
        }

        .pd-legend-name {
            flex: 1;
            overflow-wrap: anywhere;
        }

        .pd-legend-value {
            color: var(--text);
            font-weight: 700;
        }

        /* =====================================
           9. ENDEMIC DETAILS
        ===================================== */

        .pd-endemic-details {
            display: grid;
            gap: 16px;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        .pd-endemic-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            color: var(--muted);
            font-size: 12px;
        }

        .pd-endemic-name {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .pd-endemic-value {
            color: var(--ocean-dark);
            font-weight: 700;
        }

        /* =====================================
           10. SULU ARCHIPELAGO FEATURE
        ===================================== */

        .pd-sulu-panel {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
            padding: 32px;
            margin-bottom: 28px;
            border-radius: 16px;
            background: linear-gradient(
                120deg,
                #071e2d,
                #0b4d56
            );
        }

        .pd-sulu-panel::after {
            content: "";
            position: absolute;
            right: -70px;
            top: -120px;
            width: 280px;
            height: 280px;
            border: 38px solid rgba(94,234,212,.07);
            border-radius: 50%;
            z-index: -1;
        }

        .pd-sulu-label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--aqua);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 14px;
        }

        .pd-sulu-label svg {
            width: 18px;
            height: 18px;
        }

        .pd-sulu-content {
            max-width: 750px;
        }

        .pd-sulu-content h2 {
            color: white;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 27px;
            font-weight: 800;
            margin-bottom: 13px;
        }

        .pd-sulu-content p {
            color: #c0d9df;
            font-size: 13px;
            line-height: 1.85;
        }

        .pd-sulu-number {
            min-width: 150px;
            padding: 22px;
            text-align: center;
            border: 1px solid rgba(94,234,212,.2);
            border-radius: 13px;
            background: rgba(255,255,255,.06);
        }

        .pd-sulu-number strong {
            display: block;
            color: var(--aqua);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 42px;
            font-weight: 800;
        }

        .pd-sulu-number span {
            color: #c0d9df;
            font-size: 11px;
        }

        /* =====================================
           11. TABLES
        ===================================== */

        .pd-table-card {
            margin-bottom: 25px;
        }

        .pd-table-wrapper {
            overflow-x: auto;
        }

        .pd-table {
            width: 100%;
            min-width: 470px;
            border-collapse: collapse;
            text-align: left;
        }

        .pd-table thead {
            background: #f4f8fa;
        }

        .pd-table th {
            padding: 15px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .4px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .pd-table td {
            padding: 17px 15px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            font-size: 13px;
        }

        .pd-table tbody tr:hover {
            background: #f8fbfc;
        }

        .pd-table tbody tr:last-child td {
            border-bottom: none;
        }

        .pd-table .pd-number-cell {
            text-align: center;
            font-weight: 700;
        }

        .pd-table-name {
            font-weight: 600;
        }

        .pd-status-name {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .pd-progress {
            width: 100%;
            min-width: 90px;
            height: 7px;
            background: #e9f0f2;
            border-radius: 20px;
            overflow: hidden;
        }

        .pd-progress-fill {
            width: 0;
            height: 100%;
            background: var(--teal);
            border-radius: 20px;
            transition: width .5s ease;
        }

        .pd-percentage {
            color: var(--muted);
            font-size: 12px;
            white-space: nowrap;
        }

        /* =====================================
           12. EMPTY STATES
        ===================================== */

        .pd-empty {
            padding: 55px 20px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        .pd-empty svg {
            display: block;
            width: 42px;
            height: 42px;
            margin: 0 auto 15px;
            color: var(--teal);
            stroke-width: 1.4;
        }

        .pd-chart-error {
            display: none;
            padding: 20px;
            color: var(--muted);
            background: #f4f8fa;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.8;
        }

        /* =====================================
           13. INFORMATION PANEL
        ===================================== */

        .pd-information {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            background: #eaf5f3;
            border: 1px solid #d7eae5;
            border-radius: 12px;
            padding: 22px;
            margin-top: 30px;
        }

        .pd-information > svg {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            color: var(--teal-dark);
        }

        .pd-information h3 {
            color: var(--ocean-navy);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .pd-information p {
            color: #526b79;
            font-size: 12px;
            line-height: 1.9;
        }

        /* =====================================
           14. FOOTER
        ===================================== */

        .pd-footer {
            background: var(--ocean-dark);
            color: #a9bec8;
            padding: 30px 0;
        }

        .pd-footer-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            font-size: 12px;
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
           15. RESPONSIVE DESIGN
        ===================================== */

        @media (max-width: 950px) {

            .pd-menu-toggle {
                display: inline-flex;
            }

            .pd-navbar {
                flex-wrap: wrap;
                min-height: 75px;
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

            .pd-summary-grid {
                grid-template-columns: repeat(2, minmax(0,1fr));
            }

        }

        @media (max-width: 768px) {

            .pd-container {
                width: calc(100% - 40px);
            }

            .pd-chart-grid {
                grid-template-columns: 1fr;
            }

            .pd-card {
                padding: 24px;
            }

            .pd-dashboard {
                padding-bottom: 55px;
            }

            .pd-sulu-panel {
                flex-direction: column;
                align-items: flex-start;
            }

            .pd-sulu-number {
                width: 100%;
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

            .pd-banner {
                padding: 30px 0 85px;
            }

            .pd-summary-grid {
                gap: 12px;
            }

            .pd-stat-card {
                padding: 17px;
            }

            .pd-stat-number {
                font-size: 30px;
            }

            .pd-stat-card h3 {
                font-size: 12px;
            }

            .pd-stat-description {
                font-size: 11px;
            }

            .pd-stat-tag {
                display: none;
            }

            .pd-card {
                padding: 20px;
            }

            .pd-chart-wrapper {
                height: 290px;
            }

            .pd-chart-tall {
                height: 380px;
            }

            .pd-legend {
                grid-template-columns: 1fr;
            }

            .pd-section-header h2 {
                font-size: 23px;
            }

            .pd-footer-content {
                flex-direction: column;
                align-items: flex-start;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .pd-statistics * {
                transition: none !important;
                animation: none !important;
            }

        }

    </style>

</head>

<body class="pd-statistics">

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
            id="menuToggle"
            class="pd-menu-toggle"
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

            <a href="statistics.php"
               class="active"
               aria-current="page">
                Statistics
            </a>

            <a href="about.php">About</a>

            <a href="admin/login.php" class="pd-admin">
                <i data-lucide="shield-check"></i>
                Admin Login
            </a>

        </nav>

    </div>

</header>

<!-- =====================================
     HERO BANNER
====================================== -->

<section class="pd-banner">

    <div class="pd-container">

        <div class="pd-breadcrumb">

            <a href="index.php">Home</a>

            <i data-lucide="chevron-right"></i>

            <span>Statistics</span>

        </div>

        <div class="pd-banner-label">

            <i data-lucide="chart-no-axes-combined"></i>

            MARINE BIODIVERSITY / DATA ANALYTICS

        </div>

        <h1>Biodiversity Statistics</h1>

        <p>
            Explore Philippine reef fish biodiversity
            through database-generated statistics,
            conservation classifications, taxonomic
            diversity, and geographic distribution.
        </p>

    </div>

</section>

<!-- =====================================
     MAIN DASHBOARD
====================================== -->

<main class="pd-container pd-dashboard">

    <!-- SUMMARY CARDS -->

    <section class="pd-summary-grid"
             aria-label="Database summary statistics">

        <?php foreach ($summaryCards as $card): ?>

            <article class="pd-stat-card">

                <div class="pd-stat-top">

                    <div class="pd-stat-icon icon-<?= escape($card['color']) ?>">

                        <i data-lucide="<?= escape($card['icon']) ?>"></i>

                    </div>

                    <span class="pd-stat-tag">
                        Database
                    </span>

                </div>

                <div class="pd-stat-number">
                    <?= number_format($card['value']) ?>
                </div>

                <h3><?= escape($card['label']) ?></h3>

                <p class="pd-stat-description">
                    <?= escape($card['description']) ?>
                </p>

            </article>

        <?php endforeach; ?>

    </section>

    <!-- =================================
         BIODIVERSITY OVERVIEW
    ================================== -->

    <div class="pd-section-header">

        <div>

            <h2>Biodiversity Overview</h2>

            <p>
                Analyze conservation and endemic
                classifications of recorded species.
            </p>

        </div>

        <span class="pd-data-note">

            <i data-lucide="database"></i>

            Database-generated statistics

        </span>

    </div>

    <div class="pd-chart-grid">

        <!-- CONSERVATION STATUS -->

        <section class="pd-card">

            <div class="pd-card-heading">

                <div class="pd-card-heading-icon">
                    <i data-lucide="shield-check"></i>
                </div>

                <div>

                    <h2>Conservation Status</h2>

                    <p>
                        Species grouped by recorded
                        conservation category.
                    </p>

                </div>

            </div>

            <?php if (array_sum($statusValues) > 0): ?>

                <div class="pd-chart-wrapper">

                    <canvas
                        id="conservationChart"
                        role="img"
                        aria-label="Conservation status distribution chart">
                    </canvas>

                </div>

                <div class="pd-chart-error">
                    Chart unavailable. Conservation statistics
                    are listed below.
                </div>

                <div class="pd-legend">

                    <?php foreach ($statusLabels as $i => $label): ?>

                        <div class="pd-legend-item">

                            <span
                                class="pd-legend-dot"
                                data-color="<?= escape($statusColors[$i]) ?>">
                            </span>

                            <span class="pd-legend-name">
                                <?= escape($label) ?>
                            </span>

                            <span class="pd-legend-value">
                                <?= number_format($statusValues[$i]) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="pd-empty">
                    <i data-lucide="chart-pie"></i>
                    No conservation data is currently available.
                </div>

            <?php endif; ?>

        </section>

        <!-- ENDEMIC CLASSIFICATION -->

        <section class="pd-card">

            <div class="pd-card-heading">

                <div class="pd-card-heading-icon">
                    <i data-lucide="map-pin"></i>
                </div>

                <div>

                    <h2>Endemic Classification</h2>

                    <p>
                        Philippine endemic and non-endemic species.
                    </p>

                </div>

            </div>

            <?php if ($totalSpecies > 0): ?>

                <div class="pd-chart-wrapper">

                    <canvas
                        id="endemicChart"
                        role="img"
                        aria-label="Endemic species distribution chart">
                    </canvas>

                </div>

                <div class="pd-chart-error">
                    Chart unavailable. Endemic statistics
                    are listed below.
                </div>

                <div class="pd-endemic-details">

                    <div class="pd-endemic-row">

                        <span class="pd-endemic-name">

                            <span
                                class="pd-legend-dot"
                                data-color="#0d9488">
                            </span>

                            Philippine Endemic

                        </span>

                        <span class="pd-endemic-value">

                            <?= number_format($totalEndemic) ?>

                            (<?= percentage($totalEndemic, $totalSpecies) ?>%)

                        </span>

                    </div>

                    <div class="pd-endemic-row">

                        <span class="pd-endemic-name">

                            <span
                                class="pd-legend-dot"
                                data-color="#0284c7">
                            </span>

                            Non-Endemic

                        </span>

                        <span class="pd-endemic-value">

                            <?= number_format($totalNonEndemic) ?>

                            (<?= percentage($totalNonEndemic, $totalSpecies) ?>%)

                        </span>

                    </div>

                    <?php if ($totalUnknown > 0): ?>

                        <div class="pd-endemic-row">

                            <span class="pd-endemic-name">

                                <span
                                    class="pd-legend-dot"
                                    data-color="#94a3b8">
                                </span>

                                Unclassified

                            </span>

                            <span class="pd-endemic-value">

                                <?= number_format($totalUnknown) ?>

                                (<?= percentage($totalUnknown, $totalSpecies) ?>%)

                            </span>

                        </div>

                    <?php endif; ?>

                </div>

            <?php else: ?>

                <div class="pd-empty">
                    <i data-lucide="fish"></i>
                    No species classification records available.
                </div>

            <?php endif; ?>

        </section>

    </div>

    <!-- =================================
         TAXONOMIC AND GEOGRAPHIC DIVERSITY
    ================================== -->

    <div class="pd-section-header">

        <div>

            <h2>Species Diversity and Distribution</h2>

            <p>
                Explore taxonomic families and recorded
                geographic locations.
            </p>

        </div>

    </div>

    <div class="pd-chart-grid">

        <!-- FISH FAMILY CHART -->

        <section class="pd-card">

            <div class="pd-card-heading">

                <div class="pd-card-heading-icon">
                    <i data-lucide="network"></i>
                </div>

                <div>

                    <h2>Top Fish Families</h2>

                    <p>
                        Up to 10 families with the most
                        recorded species.
                    </p>

                </div>

            </div>

            <?php if (!empty($topFamilies)): ?>

                <div class="pd-chart-wrapper pd-chart-tall">

                    <canvas
                        id="familyChart"
                        role="img"
                        aria-label="Top fish families by species count">
                    </canvas>

                </div>

                <div class="pd-chart-error">
                    Chart unavailable. View the fish family table below.
                </div>

            <?php else: ?>

                <div class="pd-empty">
                    <i data-lucide="chart-bar"></i>
                    No fish family records available.
                </div>

            <?php endif; ?>

        </section>

        <!-- GEOGRAPHIC CHART -->

        <section class="pd-card">

            <div class="pd-card-heading">

                <div class="pd-card-heading-icon">
                    <i data-lucide="map-pinned"></i>
                </div>

                <div>

                    <h2>Geographic Distribution</h2>

                    <p>
                        Up to 10 geographic areas with
                        the most linked species.
                    </p>

                </div>

            </div>

            <?php if (!empty($topRegions)): ?>

                <div class="pd-chart-wrapper pd-chart-tall">

                    <canvas
                        id="regionChart"
                        role="img"
                        aria-label="Species by geographic area chart">
                    </canvas>

                </div>

                <div class="pd-chart-error">
                    Chart unavailable. View the geographic distribution table.
                </div>

            <?php elseif (!$regionRelationshipAvailable): ?>

                <div class="pd-empty">
                    <i data-lucide="database"></i>
                    Geographic relationship records are unavailable.
                    Please verify the species_region table.
                </div>

            <?php else: ?>

                <div class="pd-empty">
                    <i data-lucide="map"></i>
                    No geographic distribution records available.
                </div>

            <?php endif; ?>

        </section>

    </div>

    <!-- =================================
         SULU ARCHIPELAGO FEATURE
    ================================== -->

    <section class="pd-sulu-panel">

        <div class="pd-sulu-content">

            <div class="pd-sulu-label">

                <i data-lucide="waves"></i>

                GEOGRAPHIC BIODIVERSITY

            </div>

            <h2>Sulu Archipelago Reef Fish</h2>

            <p>
                Explore reef fish species with recorded
                geographic distribution in the Sulu Archipelago.
                This statistic represents species currently
                linked to the area in the PinoyDex database.
            </p>

        </div>

        <div class="pd-sulu-number">

            <strong>
                <?= number_format($totalSulu) ?>
            </strong>

            <span>Recorded species</span>

        </div>

    </section>

    <!-- =================================
         DETAILED STATISTICAL RECORDS
    ================================== -->

    <div class="pd-section-header">

        <div>

            <h2>Detailed Statistical Records</h2>

            <p>
                View the numerical breakdown of biodiversity records.
            </p>

        </div>

    </div>

    <!-- CONSERVATION TABLE -->

    <section class="pd-card pd-table-card">

        <div class="pd-card-heading">

            <div class="pd-card-heading-icon">
                <i data-lucide="shield-check"></i>
            </div>

            <div>

                <h2>Species by Conservation Status</h2>

                <p>
                    Recorded categories, species counts,
                    and percentage distribution.
                </p>

            </div>

        </div>

        <?php if (!empty($statusLabels)): ?>

            <div class="pd-table-wrapper">

                <table class="pd-table">

                    <thead>

                        <tr>

                            <th>Conservation Status</th>

                            <th class="pd-number-cell">
                                Species Count
                            </th>

                            <th>Distribution</th>

                            <th>Percentage</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($statusLabels as $i => $label): ?>

                            <?php
                            $count = $statusValues[$i];

                            $percent = percentage(
                                $count,
                                $totalSpecies
                            );

                            $color = $statusColors[$i];
                            ?>

                            <tr>

                                <td>

                                    <div class="pd-status-name">

                                        <span
                                            class="pd-legend-dot"
                                            data-color="<?= escape($color) ?>">
                                        </span>

                                        <span class="pd-table-name">
                                            <?= escape($label) ?>
                                        </span>

                                    </div>

                                </td>

                                <td class="pd-number-cell">
                                    <?= number_format($count) ?>
                                </td>

                                <td>

                                    <div class="pd-progress">

                                        <div
                                            class="pd-progress-fill"
                                            data-percent="<?= escape($percent) ?>"
                                            data-color="<?= escape($color) ?>">
                                        </div>

                                    </div>

                                </td>

                                <td class="pd-percentage">
                                    <?= $percent ?>%
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="pd-empty">
                <i data-lucide="database"></i>
                No conservation records available.
            </div>

        <?php endif; ?>

    </section>

    <!-- FISH FAMILY TABLE -->

    <section class="pd-card pd-table-card">

        <div class="pd-card-heading">

            <div class="pd-card-heading-icon">
                <i data-lucide="network"></i>
            </div>

            <div>

                <h2>Species by Fish Family</h2>

                <p>
                    Taxonomic families represented
                    in the species database.
                </p>

            </div>

        </div>

        <?php if (!empty($familyStats)): ?>

            <div class="pd-table-wrapper">

                <table class="pd-table">

                    <thead>

                        <tr>

                            <th>Rank</th>

                            <th>Fish Family</th>

                            <th class="pd-number-cell">
                                Species Count
                            </th>

                            <th>Distribution</th>

                            <th>Percentage</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($familyStats as $index => $family): ?>

                            <?php
                            $count = (int) $family['total'];

                            $percent = percentage(
                                $count,
                                $totalSpecies
                            );
                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td class="pd-table-name">
                                    <?= escape($family['family_name']) ?>
                                </td>

                                <td class="pd-number-cell">
                                    <?= number_format($count) ?>
                                </td>

                                <td>

                                    <div class="pd-progress">

                                        <div
                                            class="pd-progress-fill"
                                            data-percent="<?= escape($percent) ?>">
                                        </div>

                                    </div>

                                </td>

                                <td class="pd-percentage">
                                    <?= $percent ?>%
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="pd-empty">
                <i data-lucide="fish"></i>
                No species families have been recorded.
            </div>

        <?php endif; ?>

    </section>

    <!-- GEOGRAPHIC TABLE -->

    <section class="pd-card pd-table-card">

        <div class="pd-card-heading">

            <div class="pd-card-heading-icon">
                <i data-lucide="map"></i>
            </div>

            <div>

                <h2>Species by Geographic Area</h2>

                <p>
                    Recorded species distribution across
                    registered geographic areas.
                </p>

            </div>

        </div>

        <?php if (!empty($regionStats)): ?>

            <div class="pd-table-wrapper">

                <table class="pd-table">

                    <thead>

                        <tr>

                            <th>Geographic Area</th>

                            <th class="pd-number-cell">
                                Species Count
                            </th>

                            <th>Coverage</th>

                            <th>Percentage</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($regionStats as $region): ?>

                            <?php
                            $count = (int) $region['total'];

                            $percent = percentage(
                                $count,
                                $totalSpecies
                            );
                            ?>

                            <tr>

                                <td class="pd-table-name">
                                    <?= escape($region['region_name']) ?>
                                </td>

                                <td class="pd-number-cell">
                                    <?= number_format($count) ?>
                                </td>

                                <td>

                                    <div class="pd-progress">

                                        <div
                                            class="pd-progress-fill"
                                            data-percent="<?= escape($percent) ?>">
                                        </div>

                                    </div>

                                </td>

                                <td class="pd-percentage">
                                    <?= $percent ?>%
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php elseif (!$regionRelationshipAvailable): ?>

            <div class="pd-empty">
                <i data-lucide="database"></i>
                Unable to retrieve geographic distribution.
                Check the species_region table structure.
            </div>

        <?php else: ?>

            <div class="pd-empty">
                <i data-lucide="map-pin"></i>
                No geographic areas have been recorded.
            </div>

        <?php endif; ?>

    </section>

    <!-- =================================
         INFORMATION PANEL
    ================================== -->

    <div class="pd-information">

        <i data-lucide="info"></i>

        <div>

            <h3>Understanding These Statistics</h3>

            <p>
                All statistics presented on this page are generated
                from records stored in the PinoyDex database.
                These figures represent the database's current
                coverage and do not necessarily represent the
                complete marine biodiversity of the Philippines.

                A species may be associated with multiple
                geographic areas. Therefore, geographic
                distribution counts and percentages may exceed
                the total species count and 100%, respectively,
                when combined.

                Conservation classifications should be verified
                against their original scientific references
                and assessment dates.
            </p>

        </div>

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

document.addEventListener("DOMContentLoaded", function () {

    /* =================================
       1. LUCIDE ICONS
    ================================= */

    if (window.lucide) {
        window.lucide.createIcons();
    }

    /* =================================
       2. DYNAMIC PROGRESS BARS
    ================================= */

    document.querySelectorAll(".pd-progress-fill")
        .forEach(function (element) {

            const value = Number(element.dataset.percent);

            const percent = Number.isFinite(value)
                ? Math.min(100, Math.max(0, value))
                : 0;

            element.style.width = percent + "%";

            if (element.dataset.color) {

                element.style.backgroundColor =
                    element.dataset.color;

            }

        });

    /* =================================
       3. DYNAMIC LEGEND COLORS
    ================================= */

    document.querySelectorAll(".pd-legend-dot[data-color]")
        .forEach(function (element) {

            element.style.backgroundColor =
                element.dataset.color;

        });

    /* =================================
       4. MOBILE NAVIGATION
    ================================= */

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

        menuLabel.textContent = isOpen
            ? "Close"
            : "Menu";

        const icon = menuToggle.querySelector("svg");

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

    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            mainNav.classList.contains("is-open")
        ) {

            updateMenu(false);

            menuToggle.focus();

        }

    });

    window.addEventListener("resize", function () {

        if (
            window.innerWidth > 950 &&
            mainNav.classList.contains("is-open")
        ) {

            updateMenu(false);

        }

    });

    /* =================================
       5. CHART LIBRARY CHECK
    ================================= */

    if (typeof Chart === "undefined") {

        document.querySelectorAll(".pd-chart-wrapper")
            .forEach(function (element) {

                element.style.display = "none";

            });

        document.querySelectorAll(".pd-chart-error")
            .forEach(function (element) {

                element.style.display = "block";

            });

        return;

    }

    /* =================================
       6. CHART DEFAULT SETTINGS
    ================================= */

    Chart.defaults.font.family =
        "'Inter', sans-serif";

    Chart.defaults.color = "#647884";

    Chart.defaults.animation =
        window.matchMedia(
            "(prefers-reduced-motion: reduce)"
        ).matches
        ? false
        : { duration: 700 };

    const totalSpecies =
        <?= $totalSpecies ?>;

    /* =================================
       7. CENTER TEXT PLUGIN
    ================================= */

    const centerText = {

        id: "centerText",

        afterDraw(chart, args, options) {

            const { ctx, chartArea } = chart;

            if (!chartArea) return;

            const x = (
                chartArea.left +
                chartArea.right
            ) / 2;

            const y = (
                chartArea.top +
                chartArea.bottom
            ) / 2;

            ctx.save();

            ctx.textAlign = "center";
            ctx.textBaseline = "middle";

            ctx.fillStyle = "#071e2d";

            ctx.font =
                "800 34px Inter, sans-serif";

            ctx.fillText(
                Number(options.total || 0).toLocaleString(),
                x,
                y - 9
            );

            ctx.fillStyle = "#647884";

            ctx.font =
                "500 12px Inter, sans-serif";

            ctx.fillText(
                "Recorded Species",
                x,
                y + 22
            );

            ctx.restore();

        }

    };

    /* =================================
       8. CONSERVATION DOUGHNUT CHART
    ================================= */

    const conservationCanvas =
        document.getElementById("conservationChart");

    if (conservationCanvas) {

        new Chart(conservationCanvas, {

            type: "doughnut",

            data: {

                labels: <?= jsonData($statusLabels) ?>,

                datasets: [{

                    data: <?= jsonData($statusValues) ?>,

                    backgroundColor: <?= jsonData($statusColors) ?>,

                    borderColor: "#ffffff",

                    borderWidth: 4,

                    hoverOffset: 7

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: "72%",

                layout: {
                    padding: 10
                },

                plugins: {

                    legend: {
                        display: false
                    },

                    centerText: {
                        total: totalSpecies
                    },

                    tooltip: {

                        callbacks: {

                            label(context) {

                                const value =
                                    Number(context.raw);

                                const percent =
                                    totalSpecies > 0
                                    ? (
                                        value /
                                        totalSpecies *
                                        100
                                    ).toFixed(1)
                                    : "0";

                                return `${context.label}: ${value} species (${percent}%)`;

                            }

                        }

                    }

                }

            },

            plugins: [centerText]

        });

    }

    /* =================================
       9. ENDEMIC DOUGHNUT CHART
    ================================= */

    const endemicCanvas =
        document.getElementById("endemicChart");

    if (endemicCanvas) {

        new Chart(endemicCanvas, {

            type: "doughnut",

            data: {

                labels: [
                    "Philippine Endemic",
                    "Non-Endemic",
                    "Unclassified"
                ],

                datasets: [{

                    data: [

                        <?= $totalEndemic ?>,

                        <?= $totalNonEndemic ?>,

                        <?= $totalUnknown ?>

                    ],

                    backgroundColor: [
                        "#0d9488",
                        "#0284c7",
                        "#94a3b8"
                    ],

                    borderColor: "#ffffff",

                    borderWidth: 4,

                    hoverOffset: 7

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: "72%",

                layout: {
                    padding: 10
                },

                plugins: {

                    legend: {
                        display: false
                    },

                    centerText: {
                        total: totalSpecies
                    },

                    tooltip: {

                        callbacks: {

                            label(context) {

                                const value =
                                    Number(context.raw);

                                const percent =
                                    totalSpecies > 0
                                    ? (
                                        value /
                                        totalSpecies *
                                        100
                                    ).toFixed(1)
                                    : "0";

                                return `${context.label}: ${value} species (${percent}%)`;

                            }

                        }

                    }

                }

            },

            plugins: [centerText]

        });

    }

    /* =================================
       10. HORIZONTAL BAR CHART FUNCTION
    ================================= */

    function createBarChart(
        canvasId,
        labels,
        values,
        colors
    ) {

        const canvas =
            document.getElementById(canvasId);

        if (!canvas) return;

        new Chart(canvas, {

            type: "bar",

            data: {

                labels: labels,

                datasets: [{

                    label: "Recorded Species",

                    data: values,

                    backgroundColor: colors,

                    borderRadius: 6,

                    maxBarThickness: 23

                }]

            },

            options: {

                indexAxis: "y",

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {

                        callbacks: {

                            label(context) {

                                return `Recorded species: ${context.raw}`;

                            }

                        }

                    }

                },

                scales: {

                    x: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0,
                            font: {
                                size: 11
                            }
                        },

                        grid: {
                            color: "#edf2f5"
                        },

                        border: {
                            display: false
                        }

                    },

                    y: {

                        ticks: {

                            autoSkip: false,

                            font: {
                                size: 11
                            }

                        },

                        grid: {
                            display: false
                        },

                        border: {
                            display: false
                        }

                    }

                }

            }

        });

    }

    /* =================================
       11. FISH FAMILY CHART
    ================================= */

    const familyLabels =
        <?= jsonData($familyLabels) ?>;

    const familyValues =
        <?= jsonData($familyValues) ?>;

    const familyColors =
        familyLabels.map(function () {
            return "#0d9488";
        });

    createBarChart(
        "familyChart",
        familyLabels,
        familyValues,
        familyColors
    );

    /* =================================
       12. GEOGRAPHIC DISTRIBUTION CHART
    ================================= */

    const regionLabels =
        <?= jsonData($regionLabels) ?>;

    const regionValues =
        <?= jsonData($regionValues) ?>;

    const regionColors =
        regionLabels.map(function (region) {

            return region.toLowerCase().trim()
                === "sulu archipelago"
                ? "#0f766e"
                : "#38a5bc";

        });

    createBarChart(
        "regionChart",
        regionLabels,
        regionValues,
        regionColors
    );

});

</script>

</body>
</html>
