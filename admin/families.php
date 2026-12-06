
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// =============================================
// AUTHENTICATION
// =============================================

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// =============================================
// HELPER FUNCTION
// =============================================

function escape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// =============================================
// CSRF PROTECTION
// =============================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$error = '';
$formName = '';
$editFamily = null;
$editId = null;

// =============================================
// HANDLE POST REQUESTS
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($csrfToken, $token)
    ) {
        $error = 'Invalid request. Please refresh the page and try again.';

    } else {

        try {

            // =================================
            // ADD FAMILY
            // =================================

            if ($action === 'add') {

                $familyName = $_POST['family_name'] ?? '';

                $familyName = is_string($familyName)
                    ? trim($familyName)
                    : '';

                $formName = $familyName;

                if ($familyName === '') {

                    $error = 'Please enter a family name.';

                } elseif (mb_strlen($familyName) > 150) {

                    $error = 'Family name must not exceed 150 characters.';

                } else {

                    $stmt = $pdo->prepare("
                        INSERT INTO family (family_name)
                        VALUES (:family_name)
                    ");

                    $stmt->execute([
                        ':family_name' => $familyName
                    ]);

                    header('Location: families.php?added=1');
                    exit;
                }
            }

            // =================================
            // UPDATE FAMILY
            // =================================

            elseif ($action === 'update') {

                $familyId = filter_var(
                    $_POST['family_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $familyName = $_POST['family_name'] ?? '';

                $familyName = is_string($familyName)
                    ? trim($familyName)
                    : '';

                $formName = $familyName;
                $editId = $familyId ?: null;

                if (!$familyId || $familyId < 1) {

                    $error = 'Invalid family selected.';

                } elseif ($familyName === '') {

                    $error = 'Please enter a family name.';

                } elseif (mb_strlen($familyName) > 150) {

                    $error = 'Family name must not exceed 150 characters.';

                } else {

                    $check = $pdo->prepare("
                        SELECT id
                        FROM family
                        WHERE id = :id
                    ");

                    $check->execute([
                        ':id' => $familyId
                    ]);

                    if (!$check->fetchColumn()) {

                        $error = 'The selected family does not exist.';

                    } else {

                        $stmt = $pdo->prepare("
                            UPDATE family
                            SET family_name = :family_name
                            WHERE id = :id
                        ");

                        $stmt->execute([
                            ':family_name' => $familyName,
                            ':id' => $familyId
                        ]);

                        header('Location: families.php?updated=1');
                        exit;
                    }
                }
            }

            // =================================
            // DELETE FAMILY
            // =================================

            elseif ($action === 'delete') {

                $familyId = filter_var(
                    $_POST['family_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$familyId || $familyId < 1) {

                    $error = 'Invalid family selected.';

                } else {

                    $check = $pdo->prepare("
                        SELECT id
                        FROM family
                        WHERE id = :id
                    ");

                    $check->execute([
                        ':id' => $familyId
                    ]);

                    if (!$check->fetchColumn()) {

                        $error = 'The selected family does not exist.';

                    } else {

                        // Check assigned species

                        $checkSpecies = $pdo->prepare("
                            SELECT COUNT(*)
                            FROM species
                            WHERE family_id = :family_id
                        ");

                        $checkSpecies->execute([
                            ':family_id' => $familyId
                        ]);

                        $speciesCount = (int)$checkSpecies->fetchColumn();

                        if ($speciesCount > 0) {

                            $error = 'This family cannot be deleted because '
                                . $speciesCount
                                . ' species are assigned to it. Reassign those species first.';

                        } else {

                            $delete = $pdo->prepare("
                                DELETE FROM family
                                WHERE id = :id
                            ");

                            $delete->execute([
                                ':id' => $familyId
                            ]);

                            if ($delete->rowCount() > 0) {

                                header('Location: families.php?deleted=1');
                                exit;

                            } else {

                                $error = 'Family could not be deleted.';

                            }
                        }
                    }
                }
            }

            else {

                $error = 'Invalid operation requested.';

            }

        } catch (PDOException $e) {

            error_log(
                'PinoyDex family management error: ' . $e->getMessage()
            );

            if ($e->getCode() === '23000') {

                $error = 'This family name already exists or the record is still being used.';

            } else {

                $error = 'Unable to complete the operation. Please try again.';

            }
        }
    }
}

// =============================================
// LOAD FAMILY FOR EDITING
// =============================================

if ($editId === null && isset($_GET['edit'])) {

    $editId = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT
    );
}

if ($editId && $editId > 0) {

    $stmt = $pdo->prepare("
        SELECT id, family_name
        FROM family
        WHERE id = :id
    ");

    $stmt->execute([
        ':id' => $editId
    ]);

    $editFamily = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editFamily && $error === '') {
        $error = 'The selected family was not found.';
    }

    if ($editFamily && $formName === '') {
        $formName = $editFamily['family_name'];
    }
}

// =============================================
// GET FAMILY RECORDS
// =============================================

$stmt = $pdo->query("
    SELECT
        f.id,
        f.family_name,
        COUNT(s.id) AS species_count
    FROM family f
    LEFT JOIN species s
        ON f.id = s.family_id
    GROUP BY f.id, f.family_name
    ORDER BY f.family_name ASC
");

$families = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =============================================
// SUMMARY STATISTICS
// =============================================

$totalFamilies = count($families);

$totalFamilySpecies = 0;
$familiesWithSpecies = 0;

foreach ($families as $family) {

    $count = (int)$family['species_count'];

    $totalFamilySpecies += $count;

    if ($count > 0) {
        $familiesWithSpecies++;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#092C3E">

    <title>Manage Families | PinoyDex</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest" defer></script>

<style>

/* =============================================
   GLOBAL DESIGN
============================================= */

:root {
    --navy: #092C3E;
    --navy-light: #10465A;

    --teal: #0D9488;
    --teal-light: #14B8A6;
    --aqua: #5EEAD4;

    --background: #F1F6F8;
    --white: #FFFFFF;

    --text: #183747;
    --muted: #8195A1;

    --border: #E2EAF0;

    --shadow: 0 5px 20px rgba(9,44,62,.05);

    --sidebar-width: 255px;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: var(--background);
    color: var(--text);
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
}

button,
input {
    font-family: inherit;
}

a {
    text-decoration: none;
}

/* =============================================
   SIDEBAR
============================================= */

.sidebar {
    position: fixed;
    inset: 0 auto 0 0;

    width: var(--sidebar-width);
    height: 100vh;

    padding: 27px 18px;

    display: flex;
    flex-direction: column;

    background: linear-gradient(
        180deg,
        #092C3E 0%,
        #0B3549 55%,
        #10465A 100%
    );

    color: white;
    z-index: 100;

    overflow-y: auto;
}

/* PINOYDEX LOGO */

.brand-logo {
    display: flex;
    align-items: center;
    gap: 12px;

    padding: 0 0 30px;

    text-decoration: none;
}

.brand-icon {
    width: 46px;
    height: 46px;
    min-width: 46px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: rgba(20,184,166,.14);
    border: 1px solid rgba(94,234,212,.35);

    border-radius: 12px;
}

.brand-icon svg {
    width: 25px;
    height: 25px;

    color: #5EEAD4;
    stroke-width: 2;
}

.brand-content h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;

    font-size: 23px;
    font-weight: 800;
    letter-spacing: -1px;
    line-height: 1.2;

    color: white;
    margin-bottom: 5px;
}

.brand-content h2 span {
    color: #5EEAD4;
}

.brand-content p {
    color: #A6C6D2;

    font-size: 8px;
    font-weight: 700;

    letter-spacing: 1.1px;
    line-height: 1.4;
}

/* NAVIGATION */

.menu-label {
    margin: 15px 12px 11px;

    color: #8DAEBB;
    font-size: 10px;
    font-weight: 800;

    text-transform: uppercase;
    letter-spacing: 1.5px;
}

.sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.sidebar nav a,
.sidebar-bottom a {
    display: flex;
    align-items: center;
    gap: 13px;

    padding: 12px 14px;

    color: #D1E4EC;
    font-size: 12px;
    font-weight: 600;

    border-radius: 9px;
    transition: .2s;
}

.sidebar nav a svg,
.sidebar-bottom a svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

.sidebar nav a:hover,
.sidebar-bottom a:hover {
    background: rgba(255,255,255,.09);
    color: white;
}

.sidebar nav a.active {
    background: linear-gradient(
        110deg,
        #087E9B,
        #0D9488
    );

    color: white;
    box-shadow: 0 5px 15px rgba(0,0,0,.12);
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 22px;

    border-top: 1px solid rgba(255,255,255,.12);
}

/* =============================================
   MAIN CONTENT
============================================= */

.main {
    margin-left: var(--sidebar-width);
    min-height: 100vh;
    padding: 32px 38px;
}

.main-container {
    width: 100%;
    max-width: 1450px;
    margin: auto;
}

/* =============================================
   TOPBAR
============================================= */

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;

    margin-bottom: 30px;
}

.page-heading h1 {
    color: var(--navy);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 27px;
    font-weight: 800;
    margin-bottom: 7px;
}

.page-heading p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 11px;

    padding: 9px 15px;

    background: white;
    border: 1px solid var(--border);
    border-radius: 11px;
}

.admin-avatar {
    width: 39px;
    height: 39px;

    display: grid;
    place-items: center;

    background: linear-gradient(
        135deg,
        #0D9488,
        #14B8A6
    );

    color: white;
    border-radius: 50%;

    font-weight: 800;
}

.admin-info strong {
    display: block;
    color: var(--navy);
    font-size: 12px;
}

.admin-info span {
    color: var(--muted);
    font-size: 10px;
}

/* =============================================
   PAGE INTRODUCTION
============================================= */

.page-intro {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;

    padding: 19px 23px;
    margin-bottom: 24px;

    background: white;
    border: 1px solid var(--border);
    border-left: 4px solid var(--teal);

    border-radius: 11px;
    box-shadow: var(--shadow);
}

.intro-content h2 {
    color: var(--navy);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 16px;
    margin-bottom: 5px;
}

.intro-content p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

.intro-icon {
    width: 44px;
    height: 44px;

    display: grid;
    place-items: center;

    background: #DFF7F2;
    color: var(--teal);

    border-radius: 11px;
    flex-shrink: 0;
}

.intro-icon svg {
    width: 22px;
    height: 22px;
}

/* =============================================
   NOTIFICATIONS
============================================= */

.notice {
    display: flex;
    align-items: flex-start;
    gap: 10px;

    padding: 14px 16px;
    margin-bottom: 18px;

    background: #DCFCE7;
    color: #166534;

    border: 1px solid #BBF7D0;
    border-radius: 9px;

    font-size: 12px;
    line-height: 1.6;
}

.notice svg {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
}

.error-notice {
    background: #FEF2F2;
    color: #991B1B;
    border-color: #FECACA;
}

/* =============================================
   STATISTICS
============================================= */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 17px;

    margin-bottom: 23px;
}

.stat-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;

    padding: 22px;

    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;

    box-shadow: var(--shadow);
    transition: .2s;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(9,44,62,.08);
}

.stat-label {
    color: var(--muted);
    font-size: 11px;
    font-weight: 600;
    margin-bottom: 10px;
}

.stat-number {
    color: var(--navy);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 29px;
    font-weight: 800;
}

.stat-icon {
    width: 47px;
    height: 47px;

    display: grid;
    place-items: center;

    background: #E0F5F1;
    color: var(--teal);

    border-radius: 11px;
}

.stat-icon.blue {
    background: #E5F1FA;
    color: #1876A4;
}

.stat-icon.purple {
    background: #F0EAFE;
    color: #7955BD;
}

.stat-icon svg {
    width: 22px;
    height: 22px;
}

/* =============================================
   CONTENT GRID
============================================= */

.content-grid {
    display: grid;
    grid-template-columns: minmax(260px,.85fr) minmax(0,1.65fr);
    gap: 20px;

    align-items: start;
}

.content-card {
    min-width: 0;
    padding: 24px;

    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;

    box-shadow: var(--shadow);
}

.card-header {
    margin-bottom: 19px;
}

.card-header h2 {
    color: var(--navy);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 16px;
    font-weight: 800;
    margin-bottom: 7px;
}

.card-header p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

/* =============================================
   FORM
============================================= */

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    color: #31566B;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    padding: 12px 13px;

    background: #FAFCFD;

    border: 1px solid #DCE6EB;
    border-radius: 8px;

    color: var(--text);
    font-size: 12px;

    outline: none;
    transition: .2s;
}

.form-group input:focus {
    background: white;
    border-color: var(--teal);

    box-shadow: 0 0 0 3px rgba(13,148,136,.10);
}

.form-group input::placeholder {
    color: #A2B2BB;
}

.form-help {
    display: block;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.6;
    margin-top: 7px;
}

.form-buttons {
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;

    padding: 12px 16px;

    border: none;
    border-radius: 8px;

    font-size: 11px;
    font-weight: 700;

    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.button svg {
    width: 16px;
    height: 16px;
}

.primary-button {
    background: linear-gradient(
        110deg,
        #087E9B,
        #0D9488
    );

    color: white;
}

.primary-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(13,148,136,.2);
}

.cancel-button {
    background: #EDF2F5;
    color: #526B7A;
}

.cancel-button:hover {
    background: #DCE6EB;
}

/* =============================================
   TABLE
============================================= */

.table-card {
    min-width: 0;
}

.table-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;

    margin-bottom: 8px;
}

.table-top .card-header {
    margin-bottom: 0;
}

.record-count {
    padding: 7px 11px;

    background: #DFF7F2;
    color: #087E75;

    border-radius: 20px;

    font-size: 9px;
    font-weight: 800;
    white-space: nowrap;
}

.table-description {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
    margin-bottom: 18px;
}

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th {
    padding: 13px 12px;

    background: #EDF7F8;
    color: #345B6E;

    text-align: left;

    font-size: 9px;
    font-weight: 800;

    text-transform: uppercase;
    letter-spacing: .6px;
    white-space: nowrap;
}

td {
    padding: 14px 12px;

    border-bottom: 1px solid #EDF1F4;

    color: #496272;
    font-size: 11px;
}

tbody tr {
    transition: .15s;
}

tbody tr:nth-child(even) {
    background: #FAFCFD;
}

tbody tr:hover {
    background: #F0F9F8;
}

tbody tr:last-child td {
    border-bottom: none;
}

.family-id {
    color: #91A3AD;
    font-weight: 700;
}

.family-name {
    color: var(--navy);
    font-weight: 700;
}

.species-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-width: 30px;
    padding: 6px 10px;

    background: #E5F1FA;
    color: #1876A4;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 800;
}

/* =============================================
   TABLE ACTIONS
============================================= */

.action-buttons {
    display: flex;
    align-items: center;
    gap: 7px;
}

.action-buttons form {
    margin: 0;
}

.action-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;

    padding: 7px 10px;

    border: none;
    border-radius: 6px;

    font-size: 10px;
    font-weight: 700;

    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.action-button svg {
    width: 13px;
    height: 13px;
}

.edit-button {
    background: #FFF4D9;
    color: #946200;
}

.edit-button:hover {
    background: #FFE6A9;
}

.delete-button {
    background: #FEE7E7;
    color: #B42318;
}

.delete-button:hover {
    background: #FECACA;
}

/* =============================================
   EMPTY STATE
============================================= */

.empty-state {
    padding: 45px 15px;
    text-align: center;
}

.empty-state svg {
    width: 36px;
    height: 36px;
    color: #A8BAC3;
    margin-bottom: 12px;
}

.empty-state h3 {
    color: var(--navy);
    font-size: 13px;
    margin-bottom: 7px;
}

.empty-state p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

/* =============================================
   FOOTER
============================================= */

.dashboard-footer {
    margin-top: 30px;
    padding: 20px 0;

    border-top: 1px solid var(--border);

    color: #91A3AD;
    font-size: 10px;
    text-align: center;
}

/* =============================================
   RESPONSIVE
============================================= */

@media(max-width:1150px) {

    .content-grid {
        grid-template-columns: 1fr;
    }

}

@media(max-width:900px) {

    :root {
        --sidebar-width: 220px;
    }

    .main {
        padding: 27px 22px;
    }

    .stats-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

}

@media(max-width:650px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 18px;
    }

    .sidebar nav {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

    .sidebar nav a,
    .sidebar-bottom a {
        padding: 11px;
    }

    .sidebar-bottom {
        margin-top: 18px;
    }

    .main {
        margin-left: 0;
        padding: 22px 14px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .admin-profile {
        width: 100%;
    }

    .page-heading h1 {
        font-size: 23px;
    }

    .content-card {
        padding: 19px;
    }

}

@media(max-width:420px) {

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .stat-card {
        padding: 17px;
    }

    .page-intro {
        padding: 16px;
    }

}

@media(prefers-reduced-motion:reduce) {

    *,
    *::before,
    *::after {
        transition: none !important;
    }

}

</style>

</head>

<body>

<!-- =============================================
     SIDEBAR
============================================= -->

<aside class="sidebar">

    <!-- PINOYDEX BRAND LOGO -->

    <a href="dashboard.php" class="brand-logo">

        <div class="brand-icon">
            <i data-lucide="fish"></i>
        </div>

        <div class="brand-content">

            <h2>Pinoy<span>Dex</span></h2>

            <p>
                REEF FISH DATABASE<br>
                ADMINISTRATION
            </p>

        </div>

    </a>

    <p class="menu-label">MAIN MENU</p>

    <nav>

        <a href="dashboard.php">
            <i data-lucide="layout-dashboard"></i>
            Dashboard
        </a>

        <a href="species.php">
            <i data-lucide="fish"></i>
            Manage Species
        </a>

        <a href="families.php" class="active">
            <i data-lucide="dna"></i>
            Manage Families
        </a>

        <a href="regions.php">
            <i data-lucide="map-pin"></i>
            Manage Regions
        </a>

    </nav>

    <div class="sidebar-bottom">

        <p class="menu-label">WEBSITE</p>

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

<!-- =============================================
     MAIN CONTENT
============================================= -->

<main class="main">

<div class="main-container">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="page-heading">

            <h1>Manage Families</h1>

            <p>
                Organize and maintain Philippine reef fish family classifications.
            </p>

        </div>

        <div class="admin-profile">

            <div class="admin-avatar">A</div>

            <div class="admin-info">

                <strong>Administrator</strong>

                <span>System Administrator</span>

            </div>

        </div>

    </header>

    <!-- PAGE INTRODUCTION -->

    <section class="page-intro">

        <div class="intro-content">

            <h2>Fish Family Classification</h2>

            <p>
                Register, update, and organize scientific fish families
                used to classify Philippine reef fish species.
            </p>

        </div>

        <div class="intro-icon">
            <i data-lucide="dna"></i>
        </div>

    </section>

    <!-- NOTIFICATIONS -->

    <?php if (isset($_GET['added'])): ?>

        <div class="notice">
            <i data-lucide="check-circle"></i>
            Family successfully added.
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>

        <div class="notice">
            <i data-lucide="check-circle"></i>
            Family successfully updated.
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>

        <div class="notice">
            <i data-lucide="check-circle"></i>
            Family successfully deleted.
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="notice error-notice">
            <i data-lucide="alert-circle"></i>
            <?= escape($error) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS CARDS -->

    <section class="stats-grid">

        <div class="stat-card">

            <div>

                <p class="stat-label">
                    Total Registered Families
                </p>

                <div class="stat-number">
                    <?= number_format($totalFamilies) ?>
                </div>

            </div>

            <div class="stat-icon">
                <i data-lucide="dna"></i>
            </div>

        </div>

        <div class="stat-card">

            <div>

                <p class="stat-label">
                    Species Assigned
                </p>

                <div class="stat-number">
                    <?= number_format($totalFamilySpecies) ?>
                </div>

            </div>

            <div class="stat-icon blue">
                <i data-lucide="fish"></i>
            </div>

        </div>

        <div class="stat-card">

            <div>

                <p class="stat-label">
                    Families With Species
                </p>

                <div class="stat-number">
                    <?= number_format($familiesWithSpecies) ?>
                </div>

            </div>

            <div class="stat-icon purple">
                <i data-lucide="layers"></i>
            </div>

        </div>

    </section>

    <!-- FORM AND TABLE -->

    <section class="content-grid">

        <!-- ADD / EDIT FAMILY FORM -->

        <div class="content-card">

            <div class="card-header">

                <h2>
                    <?= $editFamily ? 'Edit Family' : 'Add New Family' ?>
                </h2>

                <p>
                    <?= $editFamily
                        ? 'Update the selected scientific family classification.'
                        : 'Enter a scientific family name to register a new classification.'
                    ?>
                </p>

            </div>

            <form
                method="POST"
                action="families.php<?= $editFamily ? '?edit=' . (int)$editFamily['id'] : '' ?>"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escape($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="<?= $editFamily ? 'update' : 'add' ?>"
                >

                <?php if ($editFamily): ?>

                    <input
                        type="hidden"
                        name="family_id"
                        value="<?= (int)$editFamily['id'] ?>"
                    >

                <?php endif; ?>

                <div class="form-group">

                    <label for="family_name">
                        Scientific Family Name
                    </label>

                    <input
                        type="text"
                        id="family_name"
                        name="family_name"
                        placeholder="Example: Acanthuridae"
                        maxlength="150"
                        value="<?= escape($formName) ?>"
                        required
                    >

                    <span class="form-help">
                        Enter the accepted scientific family name.
                        Maximum 150 characters.
                    </span>

                </div>

                <div class="form-buttons">

                    <button type="submit" class="button primary-button">

                        <i data-lucide="<?= $editFamily ? 'save' : 'plus-circle' ?>"></i>

                        <?= $editFamily ? 'Save Changes' : 'Add Family' ?>

                    </button>

                    <?php if ($editFamily): ?>

                        <a href="families.php" class="button cancel-button">

                            <i data-lucide="x"></i>

                            Cancel Editing

                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

        <!-- FAMILY RECORDS TABLE -->

        <div class="content-card table-card">

            <div class="table-top">

                <div class="card-header">

                    <h2>Family Records</h2>

                </div>

                <span class="record-count">
                    <?= number_format($totalFamilies) ?> RECORDS
                </span>

            </div>

            <p class="table-description">
                View, edit, and manage registered fish families
                and their corresponding species counts.
            </p>

            <div class="table-container">

                <?php if (!empty($families)): ?>

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Family Name</th>
                                <th>Species</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($families as $family): ?>

                                <tr>

                                    <td class="family-id">
                                        #<?= (int)$family['id'] ?>
                                    </td>

                                    <td class="family-name">
                                        <?= escape($family['family_name']) ?>
                                    </td>

                                    <td>

                                        <span class="species-count">
                                            <?= number_format((int)$family['species_count']) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <div class="action-buttons">

                                            <a
                                                href="families.php?edit=<?= (int)$family['id'] ?>"
                                                class="action-button edit-button"
                                            >

                                                <i data-lucide="pencil"></i>
                                                Edit

                                            </a>

                                            <form
                                                method="POST"
                                                action="families.php"
                                                onsubmit="return confirm('Are you sure you want to delete this family? Families with assigned species cannot be deleted.');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= escape($csrfToken) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="family_id"
                                                    value="<?= (int)$family['id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="action-button delete-button"
                                                >

                                                    <i data-lucide="trash-2"></i>
                                                    Delete

                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                <?php else: ?>

                    <div class="empty-state">

                        <i data-lucide="database"></i>

                        <h3>No Family Records Found</h3>

                        <p>
                            Start by adding your first fish family
                            using the form.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </section>

    <!-- FOOTER -->

    <footer class="dashboard-footer">

        &copy; <?= date('Y') ?> PinoyDex.
        Philippine Reef Fish Biodiversity Database.

    </footer>

</div>

</main>

<!-- INITIALIZE ICONS -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    if (window.lucide) {
        window.lucide.createIcons();
    }

});

</script>

</body>
</html>
