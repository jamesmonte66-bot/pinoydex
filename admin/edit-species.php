
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// ==========================================
// AUTHENTICATION
// ==========================================

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ==========================================
// HELPER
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
// CSRF TOKEN
// ==========================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==========================================
// VALIDATE SPECIES ID
// ==========================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: species.php?error=invalid_id');
    exit;
}

// ==========================================
// GET EXISTING SPECIES
// ==========================================

$stmt = $pdo->prepare("
    SELECT *
    FROM species
    WHERE id = ?
");

$stmt->execute([$id]);

$species = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$species) {
    header('Location: species.php?error=not_found');
    exit;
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
// GET REGIONS
// ==========================================

$regions = $pdo->query("
    SELECT id, region_name
    FROM region
    ORDER BY region_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET EXISTING LOCAL NAMES
// ==========================================

$localStmt = $pdo->prepare("
    SELECT name, language
    FROM local_name
    WHERE species_id = ?
");

$localStmt->execute([$id]);

$localNames = $localStmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET SELECTED REGIONS
// ==========================================

$regionStmt = $pdo->prepare("
    SELECT region_id
    FROM species_region
    WHERE species_id = ?
");

$regionStmt->execute([$id]);

$selectedRegions = array_map(
    'intval',
    array_column(
        $regionStmt->fetchAll(PDO::FETCH_ASSOC),
        'region_id'
    )
);

// ==========================================
// INITIAL FORM VALUES
// ==========================================

$errors = [];

$local_names_text = '';

foreach ($localNames as $local) {
    $local_names_text .=
        $local['name'] . ' | ' .
        $local['language'] . "\n";
}

// ==========================================
// PROCESS FORM SUBMISSION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }

    // Basic information
    $common_name = trim($_POST['common_name'] ?? '');
    $scientific_name = trim($_POST['scientific_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Physical characteristics (database columns)
    $fish_size = trim($_POST['fish_size'] ?? '');
    $fish_color = trim($_POST['fish_color'] ?? '');
    $habitat = trim($_POST['habitat'] ?? '');

    $family_id = filter_var(
        $_POST['family_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $status_id = filter_var(
        $_POST['status_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $venomous = $_POST['venomous_or_toxic'] ?? 'No';
    $endemic = $_POST['is_endemic'] ?? 'No';

    // Image information
    $image_url = trim($_POST['image_url'] ?? '');
    $image_credit = trim($_POST['image_credit'] ?? '');

    // Research source
    $source = trim($_POST['source'] ?? '');

    // Local names
    $local_names_text = trim($_POST['local_names'] ?? '');

    // Distribution regions
    $postedRegions = $_POST['regions'] ?? [];

    // ======================================
    // VALIDATION
    // ======================================

    if ($common_name === '') {
        $errors[] = 'Common name is required.';
    }

    if ($scientific_name === '') {
        $errors[] = 'Scientific name is required.';
    }

    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    $validFamilyIds = array_map(
        'intval',
        array_column($families, 'id')
    );

    if (
        !$family_id ||
        !in_array($family_id, $validFamilyIds, true)
    ) {
        $errors[] = 'Please select a valid family.';
    }

    $validStatusIds = array_map(
        'intval',
        array_column($statuses, 'id')
    );

    if (
        !$status_id ||
        !in_array($status_id, $validStatusIds, true)
    ) {
        $errors[] = 'Please select a valid conservation status.';
    }

    if (!in_array($venomous, ['Yes', 'No'], true)) {
        $errors[] = 'Invalid venomous or toxic selection.';
    }

    if (!in_array($endemic, ['Yes', 'No'], true)) {
        $errors[] = 'Invalid endemic selection.';
    }

    if ($source === '') {
        $errors[] = 'Research source is required.';
    }

    if (
        $image_url !== '' &&
        (
            !filter_var($image_url, FILTER_VALIDATE_URL) ||
            !in_array(
                strtolower(parse_url($image_url, PHP_URL_SCHEME) ?? ''),
                ['http', 'https'],
                true
            )
        )
    ) {
        $errors[] = 'Please enter a valid HTTP or HTTPS image URL.';
    }

    // ======================================
    // VALIDATE REGIONS
    // ======================================

    if (!is_array($postedRegions)) {

        $postedRegions = [];

        $errors[] = 'Invalid region selection.';

    }

    $validRegionIds = array_map(
        'intval',
        array_column($regions, 'id')
    );

    foreach ($postedRegions as $regionId) {

        if (
            !filter_var($regionId, FILTER_VALIDATE_INT) ||
            !in_array((int)$regionId, $validRegionIds, true)
        ) {
            $errors[] = 'One or more selected regions are invalid.';
            break;
        }

    }

    // ======================================
    // PARSE LOCAL NAMES
    // Format: Name | Language
    // ======================================

    $parsedLocalNames = [];

    if ($local_names_text !== '') {

        $lines = preg_split(
            "/\r\n|\n|\r/",
            $local_names_text
        );

        foreach ($lines as $line) {

            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $parts = explode('|', $line, 2);

            if (
                count($parts) !== 2 ||
                trim($parts[0]) === '' ||
                trim($parts[1]) === ''
            ) {
                $errors[] = 'Use this format for local names: Name | Language.';
                break;
            }

            $parsedLocalNames[] = [
                'name' => trim($parts[0]),
                'language' => trim($parts[1])
            ];

        }

    }

    // ======================================
    // UPDATE DATABASE
    // ======================================

    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            // Update species information
            $update = $pdo->prepare("
                UPDATE species SET

                    common_name = ?,
                    scientific_name = ?,
                    description = ?,
                    fish_size = ?,
                    fish_color = ?,
                    habitat = ?,
                    venomous_or_toxic = ?,
                    is_endemic = ?,
                    family_id = ?,
                    status_id = ?,
                    image_url = ?,
                    image_credit = ?,
                    source = ?

                WHERE id = ?
            ");

            $update->execute([
                $common_name,
                $scientific_name,
                $description,
                $fish_size !== '' ? $fish_size : null,
                $fish_color !== '' ? $fish_color : null,
                $habitat !== '' ? $habitat : null,
                $venomous,
                $endemic,
                $family_id,
                $status_id,
                $image_url !== '' ? $image_url : null,
                $image_credit !== '' ? $image_credit : null,
                $source,
                $id
            ]);

            // Replace local names
            $deleteLocal = $pdo->prepare("
                DELETE FROM local_name
                WHERE species_id = ?
            ");

            $deleteLocal->execute([$id]);

            if (!empty($parsedLocalNames)) {

                $insertLocal = $pdo->prepare("
                    INSERT INTO local_name
                        (species_id, name, language)
                    VALUES (?, ?, ?)
                ");

                foreach ($parsedLocalNames as $local) {

                    $insertLocal->execute([
                        $id,
                        $local['name'],
                        $local['language']
                    ]);

                }

            }

            // Replace distribution regions
            $deleteRegions = $pdo->prepare("
                DELETE FROM species_region
                WHERE species_id = ?
            ");

            $deleteRegions->execute([$id]);

            if (!empty($postedRegions)) {

                $insertRegion = $pdo->prepare("
                    INSERT INTO species_region
                        (species_id, region_id)
                    VALUES (?, ?)
                ");

                $uniqueRegions = array_unique(
                    array_map('intval', $postedRegions)
                );

                foreach ($uniqueRegions as $regionId) {

                    $insertRegion->execute([
                        $id,
                        $regionId
                    ]);

                }

            }

            // Commit transaction
            $pdo->commit();

            header('Location: species.php?updated=1');
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'PinoyDex edit species error: ' . $e->getMessage()
            );

            $errors[] = 'Unable to update species. Please try again.';

        }

    }

    // ======================================
    // PRESERVE FORM VALUES
    // ======================================

    $species = array_merge($species, [
        'common_name' => $common_name,
        'scientific_name' => $scientific_name,
        'description' => $description,
        'fish_size' => $fish_size,
        'fish_color' => $fish_color,
        'habitat' => $habitat,
        'family_id' => $family_id,
        'status_id' => $status_id,
        'venomous_or_toxic' => $venomous,
        'is_endemic' => $endemic,
        'image_url' => $image_url,
        'image_credit' => $image_credit,
        'source' => $source
    ]);

    $selectedRegions = array_map(
        'intval',
        $postedRegions
    );

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<meta name="theme-color" content="#092C3E">

<title>Edit Species | PinoyDex</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<script src="https://unpkg.com/lucide@latest" defer></script>

<style>

/* ==========================================
   GLOBAL
========================================== */

:root {
    --navy: #092C3E;
    --navy-light: #0D4055;

    --teal: #0D9488;
    --teal-light: #14B8A6;
    --aqua: #5EEAD4;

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

button,
input,
select,
textarea {
    font-family: inherit;
}

/* ==========================================
   PAGE CONTAINER
========================================== */

.page-container {
    width: 100%;
    max-width: 1100px;
    margin: auto;
    padding: 35px 25px 55px;
}

/* ==========================================
   HEADER
========================================== */

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;

    margin-bottom: 28px;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 15px;
}

.back-button {
    width: 43px;
    height: 43px;

    display: grid;
    place-items: center;

    background: white;
    color: var(--navy);

    border: 1px solid var(--border);
    border-radius: 10px;

    text-decoration: none;

    transition: .2s;
}

.back-button:hover {
    background: var(--navy);
    color: white;
}

.back-button svg {
    width: 19px;
    height: 19px;
}

.page-heading h1 {
    color: var(--navy);

    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 26px;
    font-weight: 800;

    margin-bottom: 6px;
}

.page-heading p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.6;
}

.page-tag {
    padding: 9px 13px;

    color: #087E75;
    background: #CCFBF1;

    border-radius: 20px;

    font-size: 10px;
    font-weight: 800;
    letter-spacing: .6px;
}

/* ==========================================
   FORM CARD
========================================== */

.form-card {
    background: white;

    border: 1px solid var(--border);
    border-radius: 15px;

    box-shadow: var(--shadow);

    overflow: hidden;
}

.form-intro {
    padding: 22px 28px;

    background: linear-gradient(
        110deg,
        #E7F6F4,
        #F4FAFC
    );

    border-bottom: 1px solid var(--border);
}

.form-intro h2 {
    color: var(--navy);

    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 16px;
    font-weight: 800;

    margin-bottom: 6px;
}

.form-intro p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

.form-body {
    padding: 28px;
}

/* ==========================================
   FORM SECTIONS
========================================== */

.form-section {
    margin-bottom: 32px;
}

.form-section:last-of-type {
    margin-bottom: 10px;
}

.section-title {
    display: flex;
    align-items: center;
    gap: 12px;

    padding-bottom: 15px;
    margin-bottom: 20px;

    border-bottom: 1px solid var(--border);
}

.section-icon {
    width: 39px;
    height: 39px;

    display: grid;
    place-items: center;

    color: var(--teal);
    background: #E0F5F1;

    border-radius: 10px;
}

.section-icon svg {
    width: 19px;
    height: 19px;
}

.section-title h2 {
    color: var(--navy);

    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 15px;
    font-weight: 800;
}

.section-title p {
    margin-top: 4px;
    color: var(--muted);
    font-size: 10px;
}

/* ==========================================
   FORM GRID
========================================== */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0,1fr));
    gap: 20px;
}

.form-group {
    min-width: 0;
    margin-bottom: 18px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;

    margin-bottom: 8px;

    color: #28495A;

    font-size: 12px;
    font-weight: 700;
}

.required {
    color: #DC2626;
}

input[type="text"],
input[type="url"],
select,
textarea {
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

input:focus,
select:focus,
textarea:focus {
    border-color: var(--teal);

    background: white;

    box-shadow: 0 0 0 3px rgba(13,148,136,.10);
}

textarea {
    min-height: 115px;
    resize: vertical;
    line-height: 1.7;
}

.description-input {
    min-height: 145px;
}

.help-text {
    display: block;

    margin-top: 7px;

    color: #8296A2;
    font-size: 10px;
    line-height: 1.6;
}

/* ==========================================
   IMAGE PREVIEW
========================================== */

.image-preview-wrapper {
    margin-top: 14px;
}

.image-preview-label {
    color: var(--muted);
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 8px;
}

.image-preview {
    width: 100%;
    max-width: 300px;
    height: 180px;

    display: flex;
    align-items: center;
    justify-content: center;

    overflow: hidden;

    background: #F0F5F7;

    border: 1px dashed #C6D7DE;
    border-radius: 10px;
}

.image-preview img {
    width: 100%;
    height: 100%;

    object-fit: cover;
}

.preview-placeholder {
    color: #91A3AD;
    text-align: center;
    font-size: 11px;
}

.preview-placeholder svg {
    display: block;
    margin: 0 auto 9px;
    width: 28px;
    height: 28px;
}

/* ==========================================
   REGION CHECKBOXES
========================================== */

.region-grid {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 10px;
}

.region-option {
    display: flex;
    align-items: center;
    gap: 10px;

    min-width: 0;

    padding: 13px;

    background: #F8FBFC;

    border: 1px solid #DCE6EB;
    border-radius: 8px;

    color: #345466;

    font-size: 11px;
    font-weight: 600;

    cursor: pointer;

    transition: .2s;
}

.region-option:hover {
    border-color: var(--teal);
    background: #EFFAF8;
}

.region-option:has(input:checked) {
    border-color: var(--teal);
    background: #E5F7F3;
    color: #087E75;
}

.region-option input {
    width: 16px;
    height: 16px;

    accent-color: var(--teal);

    cursor: pointer;
}

/* ==========================================
   ERROR MESSAGES
========================================== */

.error-box {
    margin-bottom: 25px;
    padding: 16px 18px;

    background: #FEF2F2;

    border: 1px solid #FECACA;
    border-left: 4px solid #DC2626;

    border-radius: 9px;

    color: #991B1B;

    font-size: 12px;
    line-height: 1.8;
}

.error-box strong {
    display: block;
    margin-bottom: 7px;
}

.error-box ul {
    padding-left: 20px;
}

/* ==========================================
   FORM ACTIONS
========================================== */

.form-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    padding: 22px 28px;

    background: #F8FBFC;

    border-top: 1px solid var(--border);
}

.form-actions p {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.6;
}

.action-buttons {
    display: flex;
    gap: 10px;
}

.button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;

    padding: 12px 19px;

    border: none;
    border-radius: 8px;

    font-size: 12px;
    font-weight: 700;

    text-decoration: none;

    cursor: pointer;
    transition: .2s;
}

.button svg {
    width: 16px;
    height: 16px;
}

.save-button {
    background: linear-gradient(
        110deg,
        #087E9B,
        #0D9488
    );

    color: white;

    box-shadow: 0 4px 12px rgba(13,148,136,.15);
}

.save-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 16px rgba(13,148,136,.2);
}

.cancel-button {
    background: #E8EEF2;
    color: #405C6D;
}

.cancel-button:hover {
    background: #DCE6EB;
}

/* ==========================================
   FOOTER
========================================== */

.page-footer {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;

    gap: 10px;

    margin-top: 25px;
    padding: 18px 0;

    border-top: 1px solid #DCE7EC;

    color: #91A3AD;
    font-size: 10px;
}

/* ==========================================
   RESPONSIVE DESIGN
========================================== */

@media(max-width:800px) {

    .region-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

}

@media(max-width:600px) {

    .page-container {
        padding: 22px 13px 35px;
    }

    .page-header {
        align-items: flex-start;
    }

    .page-heading h1 {
        font-size: 21px;
    }

    .page-tag {
        display: none;
    }

    .form-intro {
        padding: 19px;
    }

    .form-body {
        padding: 20px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .form-group.full {
        grid-column: auto;
    }

    .region-grid {
        grid-template-columns: 1fr 1fr;
    }

    .form-actions {
        padding: 18px;
        align-items: stretch;
        flex-direction: column;
    }

    .action-buttons {
        width: 100%;
        flex-direction: column-reverse;
    }

    .button {
        width: 100%;
    }

}

@media(max-width:380px) {

    .region-grid {
        grid-template-columns: 1fr;
    }

}

</style>

</head>

<body>

<main class="page-container">

    <!-- ======================================
         PAGE HEADER
    ======================================= -->

    <header class="page-header">

        <div class="header-left">

            <a href="species.php" class="back-button" aria-label="Back to species">

                <i data-lucide="arrow-left"></i>

            </a>

            <div class="page-heading">

                <h1>Edit Species</h1>

                <p>
                    Update and maintain Philippine reef fish information.
                </p>

            </div>

        </div>

        <span class="page-tag">
            SPECIES MANAGEMENT
        </span>

    </header>

    <!-- ======================================
         FORM CARD
    ======================================= -->

    <div class="form-card">

        <div class="form-intro">

            <h2>Species Information</h2>

            <p>
                Modify the existing species record. Make sure all required
                information is accurate before saving your changes.
            </p>

        </div>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>"
            >

            <div class="form-body">

                <!-- VALIDATION ERRORS -->

                <?php if (!empty($errors)): ?>

                    <div class="error-box">

                        <strong>
                            <i data-lucide="alert-circle" style="width:15px;height:15px;vertical-align:middle;"></i>
                            Please review the following errors:
                        </strong>

                        <ul>

                            <?php foreach ($errors as $error): ?>

                                <li><?= escape($error) ?></li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                <?php endif; ?>

                <!-- ======================================
                     BASIC INFORMATION
                ======================================= -->

                <section class="form-section">

                    <div class="section-title">

                        <div class="section-icon">
                            <i data-lucide="fish"></i>
                        </div>

                        <div>
                            <h2>Basic Information</h2>
                            <p>Species identification and classification</p>
                        </div>

                    </div>

                    <div class="form-grid">

                        <div class="form-group">

                            <label>
                                Common Name <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                name="common_name"
                                value="<?= escape($species['common_name']) ?>"
                                placeholder="Enter common name"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label>
                                Scientific Name <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                name="scientific_name"
                                value="<?= escape($species['scientific_name']) ?>"
                                placeholder="Enter scientific name"
                                required
                            >

                            <span class="help-text">
                                Use the accepted scientific species name.
                            </span>

                        </div>

                        <div class="form-group full">

                            <label>
                                Species Description <span class="required">*</span>
                            </label>

                            <textarea
                                class="description-input"
                                name="description"
                                placeholder="Enter species description..."
                                required
                            ><?= escape($species['description']) ?></textarea>

                        </div>

                        <div class="form-group">

                            <label>
                                Fish Family <span class="required">*</span>
                            </label>

                            <select name="family_id" required>

                                <option value="">Select Family</option>

                                <?php foreach ($families as $family): ?>

                                    <option
                                        value="<?= (int)$family['id'] ?>"
                                        <?= (int)$species['family_id'] === (int)$family['id'] ? 'selected' : '' ?>
                                    >

                                        <?= escape($family['family_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label>
                                Conservation Status <span class="required">*</span>
                            </label>

                            <select name="status_id" required>

                                <option value="">Select Status</option>

                                <?php foreach ($statuses as $status): ?>

                                    <option
                                        value="<?= (int)$status['id'] ?>"
                                        <?= (int)$species['status_id'] === (int)$status['id'] ? 'selected' : '' ?>
                                    >

                                        <?= escape($status['status_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label>Venomous or Toxic?</label>

                            <select name="venomous_or_toxic">

                                <option
                                    value="No"
                                    <?= $species['venomous_or_toxic'] === 'No' ? 'selected' : '' ?>
                                >
                                    No
                                </option>

                                <option
                                    value="Yes"
                                    <?= $species['venomous_or_toxic'] === 'Yes' ? 'selected' : '' ?>
                                >
                                    Yes
                                </option>

                            </select>

                        </div>

                        <div class="form-group">

                            <label>Philippine Endemic?</label>

                            <select name="is_endemic">

                                <option
                                    value="No"
                                    <?= $species['is_endemic'] === 'No' ? 'selected' : '' ?>
                                >
                                    No
                                </option>

                                <option
                                    value="Yes"
                                    <?= $species['is_endemic'] === 'Yes' ? 'selected' : '' ?>
                                >
                                    Yes
                                </option>

                            </select>

                        </div>

                    </div>

                </section>

                <!-- ======================================
                     PHYSICAL CHARACTERISTICS
                ======================================= -->

                <section class="form-section">

                    <div class="section-title">

                        <div class="section-icon">
                            <i data-lucide="ruler"></i>
                        </div>

                        <div>
                            <h2>Physical Characteristics</h2>
                            <p>Document the species' size, coloration, and habitat</p>
                        </div>

                    </div>

                    <div class="form-grid">

                        <div class="form-group full">

                            <label for="fish_size">Size</label>

                            <textarea
                                id="fish_size"
                                name="fish_size"
                                placeholder="Describe typical adult size and maximum documented length..."
                            ><?= escape($species['fish_size'] ?? '') ?></textarea>

                            <span class="help-text">
                                Include typical adult length and maximum recorded
                                size when available. Specify the measurement unit.
                            </span>

                        </div>

                        <div class="form-group full">

                            <label for="fish_color">Color and Appearance</label>

                            <textarea
                                id="fish_color"
                                name="fish_color"
                                placeholder="Describe body color, markings, spots, stripes, and fin coloration..."
                            ><?= escape($species['fish_color'] ?? '') ?></textarea>

                            <span class="help-text">
                                Describe observable coloration and physical
                                markings that help identify the species.
                            </span>

                        </div>

                        <div class="form-group full">

                            <label for="habitat">Habitat</label>

                            <textarea
                                id="habitat"
                                name="habitat"
                                placeholder="Describe the documented reef environment and depth range..."
                            ><?= escape($species['habitat'] ?? '') ?></textarea>

                            <span class="help-text">
                                Include documented habitat types and depth
                                ranges in meters, when available.
                            </span>

                        </div>

                    </div>

                </section>

                <!-- ======================================
                     IMAGE INFORMATION
                ======================================= -->

                <section class="form-section">

                    <div class="section-title">

                        <div class="section-icon">
                            <i data-lucide="image"></i>
                        </div>

                        <div>
                            <h2>Image Information</h2>
                            <p>Species image and image attribution</p>
                        </div>

                    </div>

                    <div class="form-grid">

                        <div class="form-group full">

                            <label>Image URL</label>

                            <input
                                type="url"
                                name="image_url"
                                id="imageUrl"
                                value="<?= escape($species['image_url']) ?>"
                                placeholder="https://example.com/fish-image.jpg"
                            >

                            <span class="help-text">
                                Enter a valid HTTP or HTTPS image URL.
                            </span>

                            <div class="image-preview-wrapper">

                                <p class="image-preview-label">
                                    IMAGE PREVIEW
                                </p>

                                <div class="image-preview">

                                    <?php if (!empty($species['image_url'])): ?>

                                        <img
                                            id="previewImage"
                                            src="<?= escape($species['image_url']) ?>"
                                            alt="Species image preview"
                                            onerror="this.style.display='none'; document.getElementById('previewPlaceholder').style.display='block';"
                                        >

                                        <div
                                            class="preview-placeholder"
                                            id="previewPlaceholder"
                                            style="display:none;"
                                        >
                                            <i data-lucide="image-off"></i>
                                            Image unavailable
                                        </div>

                                    <?php else: ?>

                                        <img
                                            id="previewImage"
                                            src=""
                                            alt="Species image preview"
                                            style="display:none;"
                                        >

                                        <div
                                            class="preview-placeholder"
                                            id="previewPlaceholder"
                                        >
                                            <i data-lucide="image"></i>
                                            No image selected
                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                        <div class="form-group full">

                            <label>Image Credit</label>

                            <input
                                type="text"
                                name="image_credit"
                                value="<?= escape($species['image_credit']) ?>"
                                placeholder="Enter image photographer or source"
                            >

                        </div>

                    </div>

                </section>

                <!-- ======================================
                     LOCAL NAMES
                ======================================= -->

                <section class="form-section">

                    <div class="section-title">

                        <div class="section-icon">
                            <i data-lucide="languages"></i>
                        </div>

                        <div>
                            <h2>Local Names</h2>
                            <p>Regional and language-specific species names</p>
                        </div>

                    </div>

                    <div class="form-group">

                        <label>Local Names</label>

                        <textarea
                            name="local_names"
                            placeholder="Bangus | Filipino&#10;Other name | Cebuano"
                        ><?= escape($local_names_text) ?></textarea>

                        <span class="help-text">
                            Enter one local name per line using this format:
                            Name | Language
                        </span>

                    </div>

                </section>

                <!-- ======================================
                     DISTRIBUTION REGIONS
                ======================================= -->

                <section class="form-section">

                    <div class="section-title">

                        <div class="section-icon">
                            <i data-lucide="map-pin"></i>
                        </div>

                        <div>
                            <h2>Distribution Regions</h2>
                            <p>Select the Philippine regions where the species is recorded.</p>
                        </div>

                    </div>

                    <?php if (!empty($regions)): ?>

                        <div class="region-grid">

                            <?php foreach ($regions as $region): ?>

                                <label class="region-option">

                                    <input
                                        type="checkbox"
                                        name="regions[]"
                                        value="<?= (int)$region['id'] ?>"
                                        <?= in_array(
                                            (int)$region['id'],
                                            $selectedRegions,
                                            true
                                        ) ? 'checked' : '' ?>
                                    >

                                    <span>
                                        <?= escape($region['region_name']) ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="help-text">
                            No geographic regions have been registered yet.
                        </p>

                    <?php endif; ?>

                </section>

                <!-- ======================================
                     RESEARCH SOURCE
                ======================================= -->

                <section class="form-section">

                    <div class="section-title">

                        <div class="section-icon">
                            <i data-lucide="book-open"></i>
                        </div>

                        <div>
                            <h2>Research Reference</h2>
                            <p>Scientific reference and supporting source</p>
                        </div>

                    </div>

                    <div class="form-group">

                        <label>
                            Research Source <span class="required">*</span>
                        </label>

                        <textarea
                            name="source"
                            placeholder="Enter research source or reference..."
                            required
                        ><?= escape($species['source']) ?></textarea>

                        <span class="help-text">
                            Provide the source used to support the species information.
                        </span>

                    </div>

                </section>

            </div>

            <!-- ======================================
                 FORM ACTIONS
            ======================================= -->

            <div class="form-actions">

                <p>
                    Fields marked with <span class="required">*</span>
                    are required.
                    Review your changes before saving.
                </p>

                <div class="action-buttons">

                    <a href="species.php" class="button cancel-button">

                        <i data-lucide="x"></i>

                        Cancel

                    </a>

                    <button type="submit" class="button save-button">

                        <i data-lucide="save"></i>

                        Update Species

                    </button>

                </div>

            </div>

        </form>

    </div>

    <!-- FOOTER -->

    <footer class="page-footer">

        <span>
            &copy; <?= date('Y') ?> PinoyDex.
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

    // Initialize icons
    if (window.lucide) {
        window.lucide.createIcons();
    }

    // Image preview
    const imageInput = document.getElementById('imageUrl');
    const previewImage = document.getElementById('previewImage');
    const placeholder = document.getElementById('previewPlaceholder');

    imageInput.addEventListener('input', function () {

        const url = imageInput.value.trim();

        previewImage.style.display = 'none';
        placeholder.style.display = 'block';

        if (!url) {
            return;
        }

        try {

            const parsedUrl = new URL(url);

            if (!['http:', 'https:'].includes(parsedUrl.protocol)) {
                return;
            }

            previewImage.onload = function () {
                previewImage.style.display = 'block';
                placeholder.style.display = 'none';
            };

            previewImage.onerror = function () {
                previewImage.style.display = 'none';
                placeholder.style.display = 'block';
            };

            previewImage.src = url;

        } catch (error) {

            previewImage.style.display = 'none';
            placeholder.style.display = 'block';

        }

    });

});

</script>

</body>
</html>
