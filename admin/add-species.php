
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// ==================================================
// AUTHENTICATION
// ==================================================

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ==================================================
// HELPER FUNCTIONS
// ==================================================

function escape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function getPostValue(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

// ==================================================
// CSRF TOKEN
// ==================================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==================================================
// LOAD REFERENCE DATA
// ==================================================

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

$regions = $pdo->query("
    SELECT id, region_name
    FROM region
    ORDER BY region_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// ==================================================
// FORM DEFAULT VALUES
// ==================================================

$errors = [];

$common_name = '';
$scientific_name = '';
$description = '';

$fish_size = '';
$fish_color = '';
$habitat = '';

$family_id = '';
$status_id = '';

$venomous = 'No';
$endemic = 'No';

$image_url = '';
$image_credit = '';
$source = '';

$local_names_text = '';
$selected_regions = [];

// ==================================================
// HANDLE FORM SUBMISSION
// ==================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ----------------------------------------------
    // CSRF VALIDATION
    // ----------------------------------------------

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $errors[] = 'Invalid request. Please refresh the page.';
    }

    // ----------------------------------------------
    // GET FORM DATA
    // ----------------------------------------------

    $common_name = getPostValue('common_name');
    $scientific_name = getPostValue('scientific_name');
    $description = getPostValue('description');

    // IMPORTANT: MATCH DATABASE COLUMN NAMES

    $fish_size = getPostValue('fish_size');
    $fish_color = getPostValue('fish_color');
    $habitat = getPostValue('habitat');

    $family_id = filter_var(
        $_POST['family_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $status_id = filter_var(
        $_POST['status_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $venomous = getPostValue('venomous_or_toxic') ?: 'No';
    $endemic = getPostValue('is_endemic') ?: 'No';

    $image_url = getPostValue('image_url');
    $image_credit = getPostValue('image_credit');
    $source = getPostValue('source');

    $local_names_text = getPostValue('local_names');

    $selected_regions = $_POST['regions'] ?? [];

    // ----------------------------------------------
    // REQUIRED FIELD VALIDATION
    // ----------------------------------------------

    if ($common_name === '') {
        $errors[] = 'Common name is required.';
    }

    if ($scientific_name === '') {
        $errors[] = 'Scientific name is required.';
    }

    if ($description === '') {
        $errors[] = 'Species description is required.';
    }

    if ($source === '') {
        $errors[] = 'Research source is required.';
    }

    // ----------------------------------------------
    // FAMILY VALIDATION
    // ----------------------------------------------

    $validFamilyIds = array_map(
        'intval',
        array_column($families, 'id')
    );

    if (
        !$family_id ||
        !in_array($family_id, $validFamilyIds, true)
    ) {
        $errors[] = 'Please select a valid fish family.';
    }

    // ----------------------------------------------
    // CONSERVATION STATUS VALIDATION
    // ----------------------------------------------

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

    // ----------------------------------------------
    // YES / NO VALIDATION
    // ----------------------------------------------

    if (!in_array($venomous, ['Yes', 'No'], true)) {
        $errors[] = 'Invalid venomous or toxic selection.';
    }

    if (!in_array($endemic, ['Yes', 'No'], true)) {
        $errors[] = 'Invalid endemic selection.';
    }

    // ----------------------------------------------
    // IMAGE URL VALIDATION
    // ----------------------------------------------

    if ($image_url !== '') {

        $scheme = strtolower(
            parse_url($image_url, PHP_URL_SCHEME) ?? ''
        );

        if (
            !filter_var($image_url, FILTER_VALIDATE_URL) ||
            !in_array($scheme, ['http', 'https'], true)
        ) {
            $errors[] = 'Please enter a valid HTTP or HTTPS image URL.';
        }
    }

    // ----------------------------------------------
    // REGION VALIDATION
    // ----------------------------------------------

    if (!is_array($selected_regions)) {

        $selected_regions = [];

        $errors[] = 'Invalid region selection.';

    } else {

        $validRegionIds = array_map(
            'intval',
            array_column($regions, 'id')
        );

        foreach ($selected_regions as $regionId) {

            if (
                !filter_var($regionId, FILTER_VALIDATE_INT) ||
                !in_array((int)$regionId, $validRegionIds, true)
            ) {
                $errors[] = 'Invalid geographic region selected.';
                break;
            }
        }
    }

    // ----------------------------------------------
    // PARSE LOCAL NAMES
    // Format: Name | Language
    // ----------------------------------------------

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

            if (count($parts) !== 2) {
                $errors[] = 'Local names must follow Name | Language format.';
                break;
            }

            $name = trim($parts[0]);
            $language = trim($parts[1]);

            if ($name === '' || $language === '') {
                $errors[] = 'Each local name must include a name and language.';
                break;
            }

            $parsedLocalNames[] = [
                'name' => $name,
                'language' => $language
            ];
        }
    }

    // ==================================================
    // SAVE TO DATABASE
    // ==================================================

    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            // ------------------------------------------
            // INSERT SPECIES
            // ------------------------------------------

            $insertSpecies = $pdo->prepare("
                INSERT INTO species (
                    scientific_name,
                    common_name,
                    description,
                    fish_size,
                    fish_color,
                    habitat,
                    venomous_or_toxic,
                    is_endemic,
                    family_id,
                    status_id,
                    image_url,
                    image_credit,
                    source
                ) VALUES (
                    :scientific_name,
                    :common_name,
                    :description,
                    :fish_size,
                    :fish_color,
                    :habitat,
                    :venomous,
                    :endemic,
                    :family_id,
                    :status_id,
                    :image_url,
                    :image_credit,
                    :source
                )
            ");

            $insertSpecies->execute([

                ':scientific_name' => $scientific_name,
                ':common_name' => $common_name,
                ':description' => $description,

                ':fish_size' => $fish_size !== ''
                    ? $fish_size : null,

                ':fish_color' => $fish_color !== ''
                    ? $fish_color : null,

                ':habitat' => $habitat !== ''
                    ? $habitat : null,

                ':venomous' => $venomous,
                ':endemic' => $endemic,

                ':family_id' => $family_id,
                ':status_id' => $status_id,

                ':image_url' => $image_url !== ''
                    ? $image_url : null,

                ':image_credit' => $image_credit !== ''
                    ? $image_credit : null,

                ':source' => $source

            ]);

            $species_id = (int)$pdo->lastInsertId();

            // ------------------------------------------
            // INSERT LOCAL NAMES
            // ------------------------------------------

            if (!empty($parsedLocalNames)) {

                $insertLocalName = $pdo->prepare("
                    INSERT INTO local_name (
                        species_id,
                        name,
                        language
                    ) VALUES (
                        :species_id,
                        :name,
                        :language
                    )
                ");

                foreach ($parsedLocalNames as $local) {

                    $insertLocalName->execute([

                        ':species_id' => $species_id,
                        ':name' => $local['name'],
                        ':language' => $local['language']

                    ]);
                }
            }

            // ------------------------------------------
            // INSERT DISTRIBUTION REGIONS
            // ------------------------------------------

            $uniqueRegions = array_unique(
                array_map('intval', $selected_regions)
            );

            if (!empty($uniqueRegions)) {

                $insertRegion = $pdo->prepare("
                    INSERT INTO species_region (
                        species_id,
                        region_id
                    ) VALUES (
                        :species_id,
                        :region_id
                    )
                ");

                foreach ($uniqueRegions as $regionId) {

                    $insertRegion->execute([

                        ':species_id' => $species_id,
                        ':region_id' => $regionId

                    ]);
                }
            }

            // ------------------------------------------
            // COMMIT TRANSACTION
            // ------------------------------------------

            $pdo->commit();

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: species.php?added=1');
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'PinoyDex add species error: ' . $e->getMessage()
            );

            $errors[] = 'Unable to save the species. Please check the database structure and try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Species | PinoyDex</title>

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
    --navy-light: #104B63;
    --teal: #0D9488;
    --teal-light: #14B8A6;
    --background: #F0F5F7;
    --white: #FFFFFF;
    --text: #183747;
    --muted: #718795;
    --border: #E1EAF0;
    --shadow: 0 8px 28px rgba(9,44,62,.07);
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

.page-container {
    max-width: 1100px;
    width: 100%;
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
    margin-bottom: 27px;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 15px;
}

.back-button {
    width: 44px;
    height: 44px;
    display: grid;
    place-items: center;
    background: white;
    color: var(--navy);
    border: 1px solid var(--border);
    border-radius: 11px;
    text-decoration: none;
}

.back-button:hover {
    background: var(--navy);
    color: white;
}

.page-heading h1 {
    color: var(--navy);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 27px;
    margin-bottom: 5px;
}

.page-heading p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.6;
}

.page-tag {
    padding: 10px 14px;
    color: #087E75;
    background: #CCFBF1;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
}

/* ==========================================
   FORM CARD
========================================== */

.form-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 16px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.form-intro {
    padding: 24px 29px;
    background: linear-gradient(110deg,#E1F5F1,#F4FAFC);
    border-bottom: 1px solid var(--border);
}

.form-intro h2 {
    color: var(--navy);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 18px;
    margin-bottom: 7px;
}

.form-intro p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

.form-body {
    padding: 29px;
}

/* ==========================================
   SECTIONS
========================================== */

.form-section {
    margin-bottom: 34px;
}

.section-title {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 15px;
    margin-bottom: 21px;
    border-bottom: 1px solid var(--border);
}

.section-icon {
    width: 41px;
    height: 41px;
    display: grid;
    place-items: center;
    color: var(--teal);
    background: #E0F5F1;
    border-radius: 11px;
}

.section-icon svg {
    width: 19px;
    height: 19px;
}

.section-title h2 {
    color: var(--navy);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 15px;
}

.section-title p {
    margin-top: 4px;
    color: var(--muted);
    font-size: 11px;
}

/* ==========================================
   FORM GRID AND FIELDS
========================================== */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 19px;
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
    min-height: 110px;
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
    max-width: 320px;
    height: 190px;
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
   REGIONS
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

.region-option:hover,
.region-option:has(input:checked) {
    border-color: var(--teal);
    background: #E5F7F3;
    color: #087E75;
}

.region-option input {
    width: 16px;
    height: 16px;
    accent-color: var(--teal);
}

/* ==========================================
   ERRORS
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
   ACTION BUTTONS
========================================== */

.form-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 23px 29px;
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
    background: linear-gradient(110deg,#087E9B,#0D9488);
    color: white;
}

.save-button:hover {
    transform: translateY(-2px);
}

.cancel-button {
    background: #E8EEF2;
    color: #405C6D;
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
   RESPONSIVE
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

    .page-heading h1 {
        font-size: 21px;
    }

    .page-tag {
        display: none;
    }

    .form-intro,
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

    <!-- HEADER -->

    <header class="page-header">

        <div class="header-left">

            <a href="species.php"
               class="back-button"
               aria-label="Back to species">

                <i data-lucide="arrow-left"></i>

            </a>

            <div class="page-heading">

                <h1>Add New Species</h1>

                <p>
                    Register and document a Philippine reef fish species.
                </p>

            </div>

        </div>

        <span class="page-tag">
            SPECIES MANAGEMENT
        </span>

    </header>

    <div class="form-card">

        <div class="form-intro">

            <h2>Species Information</h2>

            <p>
                Complete the biological, taxonomic, geographic,
                and conservation information of the species.
            </p>

        </div>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>"
            >

            <div class="form-body">

                <!-- ERROR MESSAGES -->

                <?php if (!empty($errors)): ?>

                    <div class="error-box">

                        <strong>
                            Please review the following errors:
                        </strong>

                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= escape($error) ?></li>
                            <?php endforeach; ?>
                        </ul>

                    </div>

                <?php endif; ?>

                <!-- BASIC INFORMATION -->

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

                            <label for="common_name">
                                Common Name <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                id="common_name"
                                name="common_name"
                                value="<?= escape($common_name) ?>"
                                placeholder="Enter common name"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="scientific_name">
                                Scientific Name <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                id="scientific_name"
                                name="scientific_name"
                                value="<?= escape($scientific_name) ?>"
                                placeholder="Enter scientific name"
                                required
                            >

                            <span class="help-text">
                                Use the accepted scientific species name.
                            </span>

                        </div>

                        <div class="form-group full">

                            <label for="description">
                                Species Description <span class="required">*</span>
                            </label>

                            <textarea
                                class="description-input"
                                id="description"
                                name="description"
                                placeholder="Provide a general biological description..."
                                required
                            ><?= escape($description) ?></textarea>

                            <span class="help-text">
                                Describe the species' general characteristics,
                                behavior, and distinguishing features.
                            </span>

                        </div>

                        <div class="form-group">

                            <label for="family_id">
                                Fish Family <span class="required">*</span>
                            </label>

                            <select id="family_id" name="family_id" required>

                                <option value="">Select Family</option>

                                <?php foreach ($families as $family): ?>

                                    <option
                                        value="<?= (int)$family['id'] ?>"
                                        <?= (string)$family_id === (string)$family['id'] ? 'selected' : '' ?>
                                    >
                                        <?= escape($family['family_name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="status_id">
                                Conservation Status <span class="required">*</span>
                            </label>

                            <select id="status_id" name="status_id" required>

                                <option value="">Select Status</option>

                                <?php foreach ($statuses as $status): ?>

                                    <option
                                        value="<?= (int)$status['id'] ?>"
                                        <?= (string)$status_id === (string)$status['id'] ? 'selected' : '' ?>
                                    >
                                        <?= escape($status['status_name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="venomous_or_toxic">
                                Venomous or Toxic?
                            </label>

                            <select id="venomous_or_toxic"
                                    name="venomous_or_toxic">

                                <option value="No" <?= $venomous === 'No' ? 'selected' : '' ?>>
                                    No
                                </option>

                                <option value="Yes" <?= $venomous === 'Yes' ? 'selected' : '' ?>>
                                    Yes
                                </option>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="is_endemic">
                                Philippine Endemic?
                            </label>

                            <select id="is_endemic" name="is_endemic">

                                <option value="No" <?= $endemic === 'No' ? 'selected' : '' ?>>
                                    No
                                </option>

                                <option value="Yes" <?= $endemic === 'Yes' ? 'selected' : '' ?>>
                                    Yes
                                </option>

                            </select>

                        </div>

                    </div>

                </section>

                <!-- PHYSICAL CHARACTERISTICS -->

                <section class="form-section">

                    <div class="section-title">

                        <div class="section-icon">
                            <i data-lucide="ruler"></i>
                        </div>

                        <div>
                            <h2>Physical Characteristics</h2>
                            <p>Size, color, and identifying physical features</p>
                        </div>

                    </div>

                    <div class="form-grid">

                        <div class="form-group full">

                            <label for="fish_size">
                                Size
                            </label>

                            <textarea
                                id="fish_size"
                                name="fish_size"
                                placeholder="Describe typical adult size and maximum documented length..."
                            ><?= escape($fish_size) ?></textarea>

                            <span class="help-text">
                                Include typical adult length and maximum recorded
                                size when available. Specify the measurement unit.
                            </span>

                        </div>

                        <div class="form-group full">

                            <label for="fish_color">
                                Color and Appearance
                            </label>

                            <textarea
                                id="fish_color"
                                name="fish_color"
                                placeholder="Describe body color, markings, spots, stripes, and fin coloration..."
                            ><?= escape($fish_color) ?></textarea>

                            <span class="help-text">
                                Describe the observable coloration and physical
                                markings that help identify the species.
                            </span>

                        </div>

                        <div class="form-group full">

                            <label for="habitat">
                                Habitat
                            </label>

                            <textarea
                                id="habitat"
                                name="habitat"
                                placeholder="Describe coral reef environment, water conditions, and documented depth range..."
                            ><?= escape($habitat) ?></textarea>

                            <span class="help-text">
                                Include documented habitat types and depth
                                ranges in meters, when available.
                            </span>

                        </div>

                    </div>

                </section>

                <!-- IMAGE INFORMATION -->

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

                            <label for="image_url">
                                Image URL
                            </label>

                            <input
                                type="url"
                                id="image_url"
                                name="image_url"
                                value="<?= escape($image_url) ?>"
                                placeholder="https://example.com/fish-image.jpg"
                            >

                            <span class="help-text">
                                Enter a direct HTTP or HTTPS image URL.
                            </span>

                            <div class="image-preview-wrapper">

                                <p class="image-preview-label">
                                    IMAGE PREVIEW
                                </p>

                                <div class="image-preview">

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

                                </div>

                            </div>

                        </div>

                        <div class="form-group full">

                            <label for="image_credit">
                                Image Credit
                            </label>

                            <input
                                type="text"
                                id="image_credit"
                                name="image_credit"
                                value="<?= escape($image_credit) ?>"
                                placeholder="Photographer, organization, or image source"
                            >

                        </div>

                    </div>

                </section>

                <!-- LOCAL NAMES -->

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

                        <label for="local_names">
                            Local Names
                        </label>

                        <textarea
                            id="local_names"
                            name="local_names"
                            placeholder="Verified local name | Language&#10;Example name | Cebuano"
                        ><?= escape($local_names_text) ?></textarea>

                        <span class="help-text">
                            Enter one verified local name per line using:
                            Name | Language.
                        </span>

                    </div>

                </section>

                <!-- DISTRIBUTION REGIONS -->

                <section class="form-section">

                    <div class="section-title">

                        <div class="section-icon">
                            <i data-lucide="map-pin"></i>
                        </div>

                        <div>
                            <h2>Distribution Regions</h2>
                            <p>
                                Select Philippine regions where the species
                                is documented to occur.
                            </p>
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
                                            array_map('intval', $selected_regions),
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
                            No geographic regions have been registered.
                        </p>

                    <?php endif; ?>

                    <span class="help-text">
                        Select only regions supported by documented
                        occurrence records or credible research.
                    </span>

                </section>

                <!-- RESEARCH REFERENCE -->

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

                        <label for="source">
                            Research Source <span class="required">*</span>
                        </label>

                        <textarea
                            id="source"
                            name="source"
                            placeholder="Author, year, research title, journal, DOI, or source URL..."
                            required
                        ><?= escape($source) ?></textarea>

                        <span class="help-text">
                            Provide a credible reference supporting
                            the species information.
                        </span>

                    </div>

                </section>

            </div>

            <!-- FORM ACTIONS -->

            <div class="form-actions">

                <p>
                    Fields marked with <span class="required">*</span>
                    are required. Provide additional biological details
                    whenever reliable information is available.
                </p>

                <div class="action-buttons">

                    <a href="species.php" class="button cancel-button">

                        <i data-lucide="x"></i>
                        Cancel

                    </a>

                    <button type="submit" class="button save-button">

                        <i data-lucide="save"></i>
                        Save Species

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

<!-- JAVASCRIPT -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    // Initialize icons

    if (window.lucide) {
        window.lucide.createIcons();
    }

    // Image preview

    const imageInput = document.getElementById('image_url');
    const previewImage = document.getElementById('previewImage');
    const placeholder = document.getElementById('previewPlaceholder');

    function updateImagePreview() {

        const url = imageInput.value.trim();

        previewImage.style.display = 'none';
        placeholder.style.display = 'block';

        previewImage.removeAttribute('src');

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
    }

    imageInput.addEventListener('input', updateImagePreview);

    updateImagePreview();

});

</script>

</body>
</html>
