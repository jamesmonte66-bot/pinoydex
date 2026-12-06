
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// ==========================================
// ADMIN AUTHENTICATION
// ==========================================

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ==========================================
// CSRF TOKEN
// ==========================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==========================================
// HELPER FUNCTION
// ==========================================

function escape($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==========================================
// ADMIN INFORMATION
// ==========================================

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$adminInitial = strtoupper(substr($adminName, 0, 1));

// ==========================================
// SEARCH AND FILTERS
// ==========================================

$search = trim($_GET['search'] ?? '');
$family = $_GET['family'] ?? '';
$status = $_GET['status'] ?? '';

$familyId = filter_var($family, FILTER_VALIDATE_INT);
$statusId = filter_var($status, FILTER_VALIDATE_INT);

if ($familyId === false || $familyId < 1) {
    $familyId = null;
}

if ($statusId === false || $statusId < 1) {
    $statusId = null;
}

// ==========================================
// GET FAMILIES
// ==========================================

$families = $pdo->query("
    SELECT id, family_name
    FROM family
    ORDER BY family_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET CONSERVATION STATUSES
// ==========================================

$statuses = $pdo->query("
    SELECT id, status_name
    FROM conservation_status
    ORDER BY status_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET SPECIES RECORDS
// ==========================================

$sql = "
    SELECT
        s.id,
        s.common_name,
        s.scientific_name,
        s.is_endemic,
        f.family_name,
        cs.status_name

    FROM species s

    INNER JOIN family f
        ON s.family_id = f.id

    INNER JOIN conservation_status cs
        ON s.status_id = cs.id

    WHERE 1 = 1
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            s.common_name LIKE :search1
            OR s.scientific_name LIKE :search2
        )
    ";

    $params['search1'] = '%' . $search . '%';
    $params['search2'] = '%' . $search . '%';
}

if ($familyId !== null) {
    $sql .= " AND s.family_id = :family";
    $params['family'] = $familyId;
}

if ($statusId !== null) {
    $sql .= " AND s.status_id = :status";
    $params['status'] = $statusId;
}

$sql .= " ORDER BY s.common_name ASC, s.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$speciesList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalSpecies = count($speciesList);

// ==========================================
// DATABASE STATISTICS
// ==========================================

$totalDatabaseSpecies = (int)$pdo->query("
    SELECT COUNT(*) FROM species
")->fetchColumn();

$totalEndemic = (int)$pdo->query("
    SELECT COUNT(*)
    FROM species
    WHERE is_endemic = 'Yes'
")->fetchColumn();

$totalFamilies = (int)$pdo->query("
    SELECT COUNT(*) FROM family
")->fetchColumn();

// ==========================================
// NOTIFICATIONS
// ==========================================

$successMessages = [
    'added' => 'Species successfully added.',
    'updated' => 'Species successfully updated.',
    'deleted' => 'Species successfully deleted.'
];

$errorMessages = [
    'invalid_request' => 'Invalid request. Please try again.',
    'invalid_id' => 'Invalid species ID.',
    'not_found' => 'Species record not found.',
    'delete_failed' => 'Unable to delete the species record.'
];

$successMessage = '';
$errorMessage = '';

$successKey = $_GET['success'] ?? '';

if (isset($successMessages[$successKey])) {
    $successMessage = $successMessages[$successKey];
}

foreach ($successMessages as $key => $message) {
    if (isset($_GET[$key])) {
        $successMessage = $message;
        break;
    }
}

$errorKey = $_GET['error'] ?? '';

if (isset($errorMessages[$errorKey])) {
    $errorMessage = $errorMessages[$errorKey];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<meta name="theme-color" content="#092C3E">

<title>Manage Species | PinoyDex</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<script src="https://unpkg.com/lucide@latest" defer></script>

<style>

/* ==========================================
   GLOBAL DESIGN
========================================== */

:root {
    --navy: #092C3E;
    --navy-light: #0D4055;

    --teal: #0D9488;
    --teal-light: #14B8A6;
    --aqua: #5EEAD4;

    --blue: #1687B5;

    --background: #F0F5F7;
    --white: #FFFFFF;

    --text: #183747;
    --muted: #718795;

    --border: #E1EAF0;

    --shadow: 0 5px 20px rgba(9,44,62,.055);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    background: var(--background);
    color: var(--text);
    font-family: 'Inter', sans-serif;
}

a {
    text-decoration: none;
}

button,
input,
select {
    font-family: inherit;
}

/* ==========================================
   SIDEBAR
========================================== */

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;

    width: 255px;
    padding: 27px 18px;

    background: linear-gradient(
        180deg,
        #062638,
        #0A3B50 55%,
        #07545C
    );

    color: white;

    display: flex;
    flex-direction: column;

    z-index: 1000;
    overflow-y: auto;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 7px;
}

.brand-icon {
    width: 45px;
    height: 45px;

    display: grid;
    place-items: center;

    color: var(--aqua);

    background: rgba(94,234,212,.13);

    border: 1px solid rgba(94,234,212,.3);

    border-radius: 12px;
}

.brand-icon svg {
    width: 25px;
    height: 25px;
}

.logo {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -1px;
    color: white;
}

.logo span {
    color: var(--aqua);
}

.sidebar-subtitle {
    margin: 9px 0 38px 63px;

    color: #91B6C4;

    font-size: 9px;
    font-weight: 700;
    letter-spacing: 1px;
}

.menu-label {
    margin: 15px 12px;

    color: #80A6B5;

    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;

    text-transform: uppercase;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 13px;

    padding: 13px 14px;

    color: #C2D8E0;

    font-size: 13px;
    font-weight: 500;

    border-radius: 9px;

    transition: .2s;
}

.sidebar a svg {
    width: 19px;
    height: 19px;
}

.sidebar a:hover {
    color: white;
    background: rgba(255,255,255,.09);
}

.sidebar a.active {
    color: white;

    background: linear-gradient(
        110deg,
        #0D9488,
        #14B8A6
    );

    box-shadow: 0 5px 16px rgba(20,184,166,.24);
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 20px;

    border-top: 1px solid rgba(255,255,255,.12);
}

.sidebar-bottom a:last-child {
    color: #FFB5B5;
}

/* ==========================================
   MAIN CONTENT
========================================== */

.main {
    min-height: 100vh;
    margin-left: 255px;
    padding: 30px 38px;
}

/* ==========================================
   TOPBAR
========================================== */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 20px;

    padding-bottom: 23px;
    margin-bottom: 27px;

    border-bottom: 1px solid #DCE7EC;
}

.topbar-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.page-heading h1 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 25px;
    font-weight: 800;

    color: var(--navy);

    margin-bottom: 7px;
}

.page-heading p {
    font-size: 12px;
    color: var(--muted);
    line-height: 1.6;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 11px;

    padding: 9px 14px;

    background: linear-gradient(135deg,#FFF,#EFFAF8);

    border: 1px solid #D9EBE7;
    border-radius: 11px;

    box-shadow: var(--shadow);
}

.admin-avatar {
    width: 40px;
    height: 40px;

    display: grid;
    place-items: center;

    border-radius: 50%;

    background: linear-gradient(135deg,#087E9B,#0D9488);

    color: white;
    font-weight: 800;
}

.admin-info strong {
    display: block;
    color: var(--navy);
    font-size: 12px;
    margin-bottom: 4px;
}

.admin-info span {
    font-size: 10px;
    color: var(--muted);
}

.mobile-menu-btn {
    display: none;

    width: 42px;
    height: 42px;

    place-items: center;

    background: white;
    color: var(--navy);

    border: 1px solid var(--border);
    border-radius: 9px;
}

/* ==========================================
   SUMMARY CARDS
========================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.stat-card {
    position: relative;
    overflow: hidden;

    padding: 23px;

    background: white;

    border: 1px solid var(--border);
    border-radius: 13px;

    box-shadow: var(--shadow);

    transition: .25s;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(9,44,62,.09);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;

    margin-bottom: 20px;
}

.stat-label {
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
}

.stat-icon {
    width: 43px;
    height: 43px;

    display: grid;
    place-items: center;

    border-radius: 11px;
}

.stat-icon svg {
    width: 21px;
    height: 21px;
}

.icon-blue {
    background: #E0F2FE;
    color: #0284C7;
}

.icon-teal {
    background: #CCFBF1;
    color: #0D9488;
}

.icon-purple {
    background: #EDE9FE;
    color: #7C3AED;
}

.stat-number {
    color: var(--navy);

    font-family: 'Plus Jakarta Sans', sans-serif;

    font-size: 31px;
    font-weight: 800;
}

.stat-description {
    margin-top: 6px;
    color: #91A3AD;
    font-size: 10px;
}

/* ==========================================
   SECTION HEADING
========================================== */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;

    flex-wrap: wrap;
    gap: 15px;

    margin-bottom: 17px;
}

.section-heading h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--navy);
    font-size: 18px;
    font-weight: 800;
}

.section-heading p {
    margin-top: 6px;
    color: var(--muted);
    font-size: 11px;
}

/* ==========================================
   BUTTONS
========================================== */

.button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;

    padding: 11px 16px;

    border: none;
    border-radius: 8px;

    font-size: 12px;
    font-weight: 700;

    cursor: pointer;
    transition: .2s;
}

.button svg {
    width: 16px;
    height: 16px;
}

.add-button {
    color: white;

    background: linear-gradient(
        110deg,
        #087E9B,
        #0D9488
    );

    box-shadow: 0 4px 12px rgba(13,148,136,.15);
}

.add-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 16px rgba(13,148,136,.22);
}

/* ==========================================
   SEARCH AND FILTERS
========================================== */

.filters {
    display: grid;

    grid-template-columns:
        minmax(220px,1fr)
        minmax(150px,200px)
        minmax(150px,200px)
        auto
        auto;

    gap: 10px;

    padding: 16px;
    margin-bottom: 17px;

    background: white;

    border: 1px solid var(--border);
    border-radius: 11px;

    box-shadow: var(--shadow);
}

.filters input,
.filters select {
    width: 100%;
    min-width: 0;

    padding: 11px 12px;

    background: #F9FBFC;

    border: 1px solid #DCE6EB;
    border-radius: 7px;

    color: var(--text);

    font-size: 12px;

    outline: none;
}

.filters input:focus,
.filters select:focus {
    border-color: var(--teal);
    box-shadow: 0 0 0 3px rgba(13,148,136,.10);
}

.filter-button {
    background: var(--navy);
    color: white;
}

.reset-button {
    background: #EDF3F6;
    color: #496473;
}

/* ==========================================
   SPECIES TABLE
========================================== */

.table-container {
    background: white;

    border: 1px solid var(--border);
    border-radius: 12px;

    overflow: hidden;

    box-shadow: var(--shadow);
}

.table-scroll {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
}

th,
td {
    padding: 15px 13px;

    border-bottom: 1px solid #E8EEF2;

    text-align: left;
    vertical-align: middle;

    font-size: 12px;
}

th {
    background: #EAF4F7;

    color: #31566B;

    font-size: 10px;
    font-weight: 800;

    text-transform: uppercase;
    letter-spacing: .6px;

    white-space: nowrap;
}

tbody tr:nth-child(even) {
    background: #FBFDFE;
}

tbody tr:hover {
    background: #EFF9F7;
}

tbody tr:last-child td {
    border-bottom: none;
}

.number-column {
    width: 65px;
    text-align: center;
    color: #8295A0;
}

.common-name {
    color: var(--navy);
    font-weight: 700;
}

.scientific-name {
    color: #526D7B;
}

/* ==========================================
   BADGES
========================================== */

.status-label,
.endemic-yes,
.endemic-no {
    display: inline-flex;
    align-items: center;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 700;

    white-space: nowrap;
}

.status-label {
    background: #EAF3F8;
    color: #31566B;
}

.endemic-yes {
    background: #DCFCE7;
    color: #166534;
}

.endemic-no {
    background: #F1F5F9;
    color: #64748B;
}

/* ==========================================
   ACTION BUTTONS
========================================== */

.actions {
    white-space: nowrap;
}

.action-link,
.delete-button {
    display: inline-flex;
    align-items: center;
    gap: 5px;

    padding: 8px 10px;
    margin: 2px;

    border: none;
    border-radius: 6px;

    font-size: 11px;
    font-weight: 700;

    cursor: pointer;
    transition: .2s;
}

.action-link svg,
.delete-button svg {
    width: 13px;
    height: 13px;
}

.edit {
    background: #DBEAFE;
    color: #1D4ED8;
}

.view {
    background: #DCFCE7;
    color: #166534;
}

.delete-button {
    background: #FEE2E2;
    color: #991B1B;
}

.action-link:hover,
.delete-button:hover {
    filter: brightness(.96);
    transform: translateY(-1px);
}

/* ==========================================
   NOTIFICATIONS
========================================== */

.notice {
    display: flex;
    align-items: center;
    gap: 10px;

    padding: 13px 16px;
    margin-bottom: 17px;

    border: 1px solid #BBF7D0;
    border-radius: 8px;

    background: #DCFCE7;
    color: #166534;

    font-size: 12px;
}

.notice.error {
    background: #FEE2E2;
    color: #991B1B;
    border-color: #FECACA;
}

/* ==========================================
   EMPTY STATE
========================================== */

.empty {
    text-align: center;
    padding: 55px 20px;
    color: var(--muted);
}

.empty-icon {
    width: 65px;
    height: 65px;

    display: grid;
    place-items: center;

    margin: 0 auto 16px;

    background: #E3F4F1;
    color: var(--teal);

    border-radius: 18px;
}

.empty-icon svg {
    width: 32px;
    height: 32px;
}

.empty h3 {
    color: var(--navy);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 18px;
    font-weight: 800;
    margin-bottom: 8px;
}

.empty p {
    font-size: 12px;
    line-height: 1.7;
    margin-bottom: 20px;
}

/* ==========================================
   TABLE FOOTER
========================================== */

.table-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 12px;

    padding: 14px 18px;

    background: #FBFDFE;

    border-top: 1px solid var(--border);

    color: var(--muted);
    font-size: 11px;
}

/* ==========================================
   FOOTER
========================================== */

.dashboard-footer {
    display: flex;
    justify-content: space-between;

    gap: 12px;
    flex-wrap: wrap;

    margin-top: 32px;
    padding: 20px 0;

    border-top: 1px solid #DCE8ED;

    color: #91A3AD;
    font-size: 10px;
}

/* ==========================================
   MOBILE SIDEBAR
========================================== */

.sidebar-overlay {
    display: none;

    position: fixed;
    inset: 0;

    z-index: 999;

    background: rgba(3,22,32,.5);
}

.sidebar-overlay.show {
    display: block;
}

/* ==========================================
   RESPONSIVE DESIGN
========================================== */

@media(max-width:1150px) {

    .main {
        padding: 25px;
    }

    .filters {
        grid-template-columns: 1fr 1fr;
    }

    .filters .search-field {
        grid-column: 1 / -1;
    }

}

@media(max-width:900px) {

    .sidebar {
        transform: translateX(-100%);
        transition: transform .3s;
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
    }

    .mobile-menu-btn {
        display: grid;
    }

    .stats-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

}

@media(max-width:650px) {

    .main {
        padding: 20px 15px;
    }

    .topbar {
        align-items: flex-start;
    }

    .page-heading h1 {
        font-size: 21px;
    }

    .admin-profile {
        padding: 7px;
    }

    .admin-avatar {
        width: 34px;
        height: 34px;
    }

    .filters {
        grid-template-columns: 1fr;
    }

    .filters .search-field {
        grid-column: auto;
    }

    .section-heading {
        align-items: flex-start;
    }

    .section-heading .button {
        width: 100%;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .table-footer {
        align-items: flex-start;
        flex-direction: column;
    }

}

@media(prefers-reduced-motion:reduce) {

    *,
    *::before,
    *::after {
        transition: none !important;
        animation: none !important;
    }

}

</style>

</head>

<body>

<!-- ==========================================
     SIDEBAR
========================================== -->

<aside class="sidebar" id="sidebar">

    <div class="brand">

        <div class="brand-icon">
            <i data-lucide="fish"></i>
        </div>

        <div class="logo">
            Pinoy<span>Dex</span>
        </div>

    </div>

    <div class="sidebar-subtitle">
        REEF FISH DATABASE ADMINISTRATION
    </div>

    <p class="menu-label">Main Menu</p>

    <nav class="sidebar-menu">

        <a href="dashboard.php">
            <i data-lucide="layout-dashboard"></i>
            Dashboard
        </a>

        <a href="species.php" class="active">
            <i data-lucide="fish"></i>
            Manage Species
        </a>

        <a href="families.php">
            <i data-lucide="dna"></i>
            Manage Families
        </a>

        <a href="regions.php">
            <i data-lucide="map"></i>
            Manage Regions
        </a>

    </nav>

    <div class="sidebar-bottom">

        <p class="menu-label">Website</p>

        <a href="../index.php" target="_blank" rel="noopener noreferrer">
            <i data-lucide="globe"></i>
            View Website
        </a>

        <a href="logout.php">
            <i data-lucide="log-out"></i>
            Logout
        </a>

    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ==========================================
     MAIN CONTENT
========================================== -->

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="topbar-left">

            <button
                class="mobile-menu-btn"
                id="menuButton"
                type="button"
                aria-label="Open navigation"
                aria-expanded="false"
            >
                <i data-lucide="menu"></i>
            </button>

            <div class="page-heading">

                <h1>Manage Species</h1>

                <p>
                    Add, update, view, and organize Philippine reef fish records.
                </p>

            </div>

        </div>

        <div class="admin-profile">

            <div class="admin-avatar">
                <?= escape($adminInitial) ?>
            </div>

            <div class="admin-info">

                <strong><?= escape($adminName) ?></strong>

                <span>System Administrator</span>

            </div>

        </div>

    </header>

    <!-- SUCCESS NOTIFICATION -->

    <?php if ($successMessage !== ''): ?>

        <div class="notice">
            <i data-lucide="check-circle"></i>
            <?= escape($successMessage) ?>
        </div>

    <?php endif; ?>

    <!-- ERROR NOTIFICATION -->

    <?php if ($errorMessage !== ''): ?>

        <div class="notice error">
            <i data-lucide="alert-circle"></i>
            <?= escape($errorMessage) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS CARDS -->

    <section class="stats-grid">

        <div class="stat-card">

            <div class="stat-top">

                <span class="stat-label">
                    Total Species
                </span>

                <div class="stat-icon icon-blue">
                    <i data-lucide="fish"></i>
                </div>

            </div>

            <div class="stat-number">
                <?= number_format($totalDatabaseSpecies) ?>
            </div>

            <p class="stat-description">
                All recorded species
            </p>

        </div>

        <div class="stat-card">

            <div class="stat-top">

                <span class="stat-label">
                    Endemic Species
                </span>

                <div class="stat-icon icon-teal">
                    <i data-lucide="leaf"></i>
                </div>

            </div>

            <div class="stat-number">
                <?= number_format($totalEndemic) ?>
            </div>

            <p class="stat-description">
                Philippine endemic records
            </p>

        </div>

        <div class="stat-card">

            <div class="stat-top">

                <span class="stat-label">
                    Fish Families
                </span>

                <div class="stat-icon icon-purple">
                    <i data-lucide="dna"></i>
                </div>

            </div>

            <div class="stat-number">
                <?= number_format($totalFamilies) ?>
            </div>

            <p class="stat-description">
                Registered family classifications
            </p>

        </div>

    </section>

    <!-- SPECIES RECORDS -->

    <section>

        <div class="section-heading">

            <div>

                <h2>Species Records</h2>

                <p>
                    Search, filter, and manage your biodiversity database.
                </p>

            </div>

            <a href="add-species.php" class="button add-button">

                <i data-lucide="plus"></i>

                Add New Species

            </a>

        </div>

        <!-- SEARCH AND FILTER -->

        <form method="GET" class="filters">

            <input
                class="search-field"
                type="search"
                name="search"
                placeholder="Search common or scientific name..."
                value="<?= escape($search) ?>"
                aria-label="Search species"
            >

            <select name="family" aria-label="Filter by family">

                <option value="">All Families</option>

                <?php foreach ($families as $f): ?>

                    <option
                        value="<?= (int)$f['id'] ?>"
                        <?= $familyId !== null && $familyId == $f['id'] ? 'selected' : '' ?>
                    >
                        <?= escape($f['family_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <select name="status" aria-label="Filter by conservation status">

                <option value="">All Conservation Statuses</option>

                <?php foreach ($statuses as $s): ?>

                    <option
                        value="<?= (int)$s['id'] ?>"
                        <?= $statusId !== null && $statusId == $s['id'] ? 'selected' : '' ?>
                    >
                        <?= escape($s['status_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="button filter-button">

                <i data-lucide="search"></i>

                Apply

            </button>

            <a href="species.php" class="button reset-button">

                <i data-lucide="rotate-ccw"></i>

                Reset

            </a>

        </form>

        <!-- SPECIES TABLE -->

        <div class="table-container">

            <?php if (!empty($speciesList)): ?>

                <div class="table-scroll">

                    <table>

                        <thead>

                            <tr>

                                <th class="number-column">No.</th>

                                <th>Common Name</th>

                                <th>Scientific Name</th>

                                <th>Family</th>

                                <th>Conservation Status</th>

                                <th>Endemic</th>

                                <th>Actions</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($speciesList as $index => $fish): ?>

                            <tr>

                                <td class="number-column">
                                    <?= $index + 1 ?>
                                </td>

                                <td class="common-name">
                                    <?= escape($fish['common_name']) ?>
                                </td>

                                <td class="scientific-name">
                                    <em><?= escape($fish['scientific_name']) ?></em>
                                </td>

                                <td>
                                    <?= escape($fish['family_name']) ?>
                                </td>

                                <td>

                                    <span class="status-label">
                                        <?= escape($fish['status_name']) ?>
                                    </span>

                                </td>

                                <td>

                                    <?php if ($fish['is_endemic'] === 'Yes'): ?>

                                        <span class="endemic-yes">
                                            Philippine Endemic
                                        </span>

                                    <?php else: ?>

                                        <span class="endemic-no">
                                            Non-Endemic
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="actions">

                                    <a
                                        href="edit-species.php?id=<?= (int)$fish['id'] ?>"
                                        class="action-link edit"
                                    >

                                        <i data-lucide="pencil"></i>
                                        Edit

                                    </a>

                                    <a
                                        href="../species-detail.php?id=<?= (int)$fish['id'] ?>"
                                        class="action-link view"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        <i data-lucide="eye"></i>
                                        View

                                    </a>

                                    <form
                                        method="POST"
                                        action="delete-species.php"
                                        style="display:inline"
                                        onsubmit="return confirm('Are you sure you want to delete this species? This action cannot be undone.');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$fish['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= escape($_SESSION['csrf_token']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="delete-button"
                                        >

                                            <i data-lucide="trash-2"></i>
                                            Delete

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <div class="table-footer">

                    <span>
                        Showing <?= number_format($totalSpecies) ?> matching record(s)
                    </span>

                    <span>
                        Sorted alphabetically by common name
                    </span>

                </div>

            <?php else: ?>

                <div class="empty">

                    <div class="empty-icon">
                        <i data-lucide="fish"></i>
                    </div>

                    <h3>No Species Found</h3>

                    <p>

                        <?php if ($search !== '' || $familyId !== null || $statusId !== null): ?>

                            No matching species were found.
                            Try changing your search or filters.

                        <?php else: ?>

                            Your species database is currently empty.
                            Add your first reef fish species to begin.

                        <?php endif; ?>

                    </p>

                    <?php if ($search !== '' || $familyId !== null || $statusId !== null): ?>

                        <a href="species.php" class="button add-button">

                            <i data-lucide="rotate-ccw"></i>
                            Clear Filters

                        </a>

                    <?php else: ?>

                        <a href="add-species.php" class="button add-button">

                            <i data-lucide="plus"></i>
                            Add Your First Species

                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- FOOTER -->

    <footer class="dashboard-footer">

        <span>
            &copy; <?= date('Y') ?> PinoyDex Admin Dashboard.
        </span>

        <span>
            Philippine Reef Fish Biodiversity Database
        </span>

    </footer>

</main>

<!-- ==========================================
     JAVASCRIPT
========================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    // Initialize Lucide icons
    if (window.lucide) {
        window.lucide.createIcons();
    }

    // Mobile sidebar controls
    const sidebar = document.getElementById('sidebar');
    const button = document.getElementById('menuButton');
    const overlay = document.getElementById('sidebarOverlay');

    function setSidebar(open) {

        sidebar.classList.toggle('open', open);
        overlay.classList.toggle('show', open);

        button.setAttribute(
            'aria-expanded',
            String(open)
        );

        document.body.style.overflow =
            open ? 'hidden' : '';

    }

    button.addEventListener('click', function () {

        setSidebar(!sidebar.classList.contains('open'));

    });

    overlay.addEventListener('click', function () {

        setSidebar(false);

    });

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            setSidebar(false);
        }

    });

    window.addEventListener('resize', function () {

        if (window.innerWidth > 900) {
            setSidebar(false);
        }

    });

});

</script>

</body>
</html>
