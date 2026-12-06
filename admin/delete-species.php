
<?php

// ==========================================
// 1. SESSION AND DATABASE
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// ==========================================
// 2. ADMIN AUTHENTICATION
// ==========================================

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// ==========================================
// 3. ALLOW POST REQUESTS ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: species.php");
    exit;
}

// ==========================================
// 4. VERIFY CSRF TOKEN
// ==========================================

$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    header("Location: species.php?error=invalid_request");
    exit;
}

// ==========================================
// 5. VALIDATE SPECIES ID
// ==========================================

$id = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if ($id === false || $id === null || $id < 1) {
    header("Location: species.php?error=invalid_id");
    exit;
}

// ==========================================
// 6. DELETE SPECIES AND RELATED RECORDS
// ==========================================

try {

    $pdo->beginTransaction();

    // Check whether species exists
    $check = $pdo->prepare("
        SELECT id
        FROM species
        WHERE id = ?
        FOR UPDATE
    ");

    $check->execute([$id]);

    $species = $check->fetch(PDO::FETCH_ASSOC);

    if (!$species) {

        $pdo->rollBack();

        header("Location: species.php?error=not_found");
        exit;
    }

    // Delete associated local names
    $deleteLocalNames = $pdo->prepare("
        DELETE FROM local_name
        WHERE species_id = ?
    ");

    $deleteLocalNames->execute([$id]);

    // Delete associated geographic distribution
    $deleteRegions = $pdo->prepare("
        DELETE FROM species_region
        WHERE species_id = ?
    ");

    $deleteRegions->execute([$id]);

    // Delete main species record
    $deleteSpecies = $pdo->prepare("
        DELETE FROM species
        WHERE id = ?
    ");

    $deleteSpecies->execute([$id]);

    // Verify deletion
    if ($deleteSpecies->rowCount() !== 1) {
        throw new RuntimeException(
            "Species deletion could not be completed."
        );
    }

    // Commit all changes
    $pdo->commit();

    header("Location: species.php?deleted=1");
    exit;

} catch (Throwable $e) {

    // Roll back if something goes wrong
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Keep detailed error in server logs
    error_log(
        "PinoyDex species deletion error: " . $e->getMessage()
    );

    // Show generic error to administrator
    header("Location: species.php?error=delete_failed");
    exit;
}
