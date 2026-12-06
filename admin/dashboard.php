<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$adminInitial = strtoupper(substr(trim($adminName), 0, 1)) ?: 'A';

/* Dashboard summary */
$totalSpecies = (int) $pdo->query("SELECT COUNT(*) FROM species")->fetchColumn();
$totalFamilies = (int) $pdo->query("SELECT COUNT(*) FROM family")->fetchColumn();
$totalRegions = (int) $pdo->query("SELECT COUNT(*) FROM region")->fetchColumn();
$totalEndemic = (int) $pdo->query("SELECT COUNT(*) FROM species WHERE is_endemic = 'Yes'")->fetchColumn();
$totalNonEndemic = (int) $pdo->query("SELECT COUNT(*) FROM species WHERE is_endemic = 'No'")->fetchColumn();

/* Species grouped by family */
$familyRows = $pdo->query("
    SELECT f.family_name, COUNT(s.id) AS total
    FROM family f
    LEFT JOIN species s ON s.family_id = f.id
    GROUP BY f.id, f.family_name
    HAVING COUNT(s.id) > 0
    ORDER BY total DESC, f.family_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* Species grouped by conservation status */
$statusRows = $pdo->query("
    SELECT COALESCE(cs.status_name, 'Unassigned') AS status_name,
           COUNT(s.id) AS total
    FROM species s
    LEFT JOIN conservation_status cs ON cs.id = s.status_id
    GROUP BY cs.id, cs.status_name
    ORDER BY total DESC, status_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* Endemicity summary */
$endemicRows = $pdo->query("
    SELECT
        CASE
            WHEN is_endemic = 'Yes' THEN 'Philippine Endemic'
            WHEN is_endemic = 'No' THEN 'Non-Endemic'
            ELSE 'Not Specified'
        END AS label,
        COUNT(*) AS total
    FROM species
    GROUP BY label
    ORDER BY total DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* Latest species records */
$latestSpecies = $pdo->query("
    SELECT s.id, s.common_name, s.scientific_name, f.family_name,
           cs.status_name, s.is_endemic
    FROM species s
    LEFT JOIN family f ON f.id = s.family_id
    LEFT JOIN conservation_status cs ON cs.id = s.status_id
    ORDER BY s.id DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE;
$familyLabelsJSON = json_encode(array_column($familyRows, 'family_name'), $jsonFlags) ?: '[]';
$familyDataJSON = json_encode(array_map('intval', array_column($familyRows, 'total')), $jsonFlags) ?: '[]';
$statusLabelsJSON = json_encode(array_column($statusRows, 'status_name'), $jsonFlags) ?: '[]';
$statusDataJSON = json_encode(array_map('intval', array_column($statusRows, 'total')), $jsonFlags) ?: '[]';
$endemicLabelsJSON = json_encode(array_column($endemicRows, 'label'), $jsonFlags) ?: '[]';
$endemicDataJSON = json_encode(array_map('intval', array_column($endemicRows, 'total')), $jsonFlags) ?: '[]';

function h($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#082f49">
    <title>Dashboard | PinoyDex</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --navy: #082f49;
            --navy-2: #104b63;
            --teal: #0d9488;
            --aqua: #5eead4;
            --blue: #2786c7;
            --violet: #8064c9;
            --amber: #e99a3d;
            --red: #d96b72;
            --ink: #17384b;
            --muted: #718795;
            --line: #e3edf1;
            --page: #f2f6f8;
            --white: #fff;
            --shadow: 0 12px 32px rgba(8, 47, 73, .065);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            color: var(--ink);
            background: var(--page);
            font-family: "DM Sans", sans-serif;
        }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; }

        .sidebar {
            position: fixed; inset: 0 auto 0 0; z-index: 1000;
            width: 258px; padding: 27px 18px 20px;
            display: flex; flex-direction: column;
            color: #d9eaf0;
            background:
                radial-gradient(circle at 10% 5%, rgba(94,234,212,.16), transparent 27%),
                linear-gradient(165deg, #06283d 0%, #0a3d53 58%, #07565d 100%);
            transition: transform .28s ease;
        }
        .brand { display: flex; align-items: center; gap: 12px; padding: 0 8px; }
        .brand-mark {
            width: 46px; height: 46px; display: grid; place-items: center;
            color: var(--aqua); border: 1px solid rgba(94,234,212,.32);
            border-radius: 14px; background: rgba(94,234,212,.12);
        }
        .brand-mark i { width: 25px; height: 25px; }
        .brand-name { color: #fff; font: 800 25px "Manrope", sans-serif; letter-spacing: -1.2px; }
        .brand-name span { color: var(--aqua); }
        .brand-caption {
            margin: 9px 0 38px 66px; color: #91b7c4;
            font-size: 9px; font-weight: 700; letter-spacing: 1.25px;
        }
        .nav-label {
            margin: 15px 12px 12px; color: #86aab8;
            font-size: 10px; font-weight: 800; letter-spacing: 1.5px; text-transform: uppercase;
        }
        .nav-menu { display: grid; gap: 7px; }
        .nav-menu a, .sidebar-bottom a {
            display: flex; align-items: center; gap: 13px;
            padding: 13px 14px; border-radius: 11px;
            color: #c4d9e1; font-size: 13px; font-weight: 600;
            transition: .2s ease;
        }
        .nav-menu a i, .sidebar-bottom a i { width: 19px; height: 19px; }
        .nav-menu a:hover, .sidebar-bottom a:hover { color: #fff; background: rgba(255,255,255,.09); }
        .nav-menu a.active {
            color: #fff; background: linear-gradient(110deg, #0d9488, #16b6a5);
            box-shadow: 0 8px 20px rgba(13,148,136,.25);
        }
        .sidebar-bottom { margin-top: auto; padding-top: 17px; border-top: 1px solid rgba(255,255,255,.13); }
        .sidebar-bottom a:last-child { color: #ffc1c1; }

        .main { min-height: 100vh; margin-left: 258px; padding: 28px 36px 24px; }
        .topbar {
            display: flex; align-items: center; justify-content: space-between; gap: 18px;
            margin-bottom: 25px;
        }
        .topbar-left { display: flex; align-items: center; gap: 13px; }
        .page-title { color: var(--navy); font: 800 25px "Manrope", sans-serif; letter-spacing: -.6px; }
        .page-subtitle { margin-top: 5px; color: var(--muted); font-size: 12px; }
        .menu-button {
            display: none; width: 42px; height: 42px; place-items: center;
            color: var(--navy); background: #fff; border: 1px solid var(--line); border-radius: 11px;
        }
        .profile {
            display: flex; align-items: center; gap: 11px; padding: 8px 13px 8px 8px;
            background: #fff; border: 1px solid var(--line); border-radius: 14px; box-shadow: var(--shadow);
        }
        .avatar {
            width: 39px; height: 39px; display: grid; place-items: center;
            color: #fff; background: linear-gradient(135deg, #087e9b, #0d9488);
            border-radius: 12px; font-weight: 800;
        }
        .profile strong { display: block; color: var(--navy); font-size: 12px; }
        .profile span { display: block; margin-top: 3px; color: var(--muted); font-size: 10px; }

        .section-heading { display: flex; justify-content: space-between; align-items: end; gap: 15px; margin-bottom: 16px; }
        .section-heading h2 { color: var(--navy); font: 800 17px "Manrope", sans-serif; }
        .section-heading p { margin-top: 5px; color: var(--muted); font-size: 11px; }

        .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 17px; }
        .stat-card {
            position: relative; overflow: hidden; min-width: 0; padding: 21px;
            background: #fff; border: 1px solid var(--line); border-radius: 16px;
            box-shadow: var(--shadow); transition: transform .22s ease, box-shadow .22s ease;
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 16px 35px rgba(8,47,73,.10); }
        .stat-card::after {
            content: ""; position: absolute; width: 105px; height: 105px; right: -39px; bottom: -52px;
            border-radius: 50%; background: var(--soft);
        }
        .stat-top { display: flex; align-items: center; justify-content: space-between; }
        .stat-icon {
            width: 44px; height: 44px; display: grid; place-items: center;
            color: var(--accent); background: var(--soft); border-radius: 13px;
        }
        .stat-icon i { width: 21px; height: 21px; }
        .stat-tag { color: var(--accent); background: var(--soft); padding: 5px 8px; border-radius: 20px; font-size: 9px; font-weight: 800; }
        .stat-number { margin-top: 19px; color: var(--navy); font: 800 32px "Manrope", sans-serif; letter-spacing: -1px; }
        .stat-label { margin-top: 5px; color: #607987; font-size: 11px; font-weight: 600; }
        .stat-note { margin-top: 13px; color: #91a2ac; font-size: 10px; }
        .blue { --accent: #2786c7; --soft: #e7f3fc; }
        .teal { --accent: #0d9488; --soft: #e2f6f1; }
        .violet { --accent: #8064c9; --soft: #f0ebfc; }
        .amber { --accent: #d88a2f; --soft: #fff2df; }

        .analytics { margin-top: 32px; }
        .chart-grid { display: grid; grid-template-columns: 1.35fr 1fr 1fr; gap: 17px; }
        .chart-card {
            min-width: 0; padding: 21px; background: #fff;
            border: 1px solid var(--line); border-radius: 16px; box-shadow: var(--shadow);
        }
        .chart-card h3 { color: var(--navy); font-size: 13px; font-weight: 800; }
        .chart-card p { margin-top: 5px; color: var(--muted); font-size: 10px; line-height: 1.6; }
        .chart-wrap { position: relative; height: 265px; margin-top: 17px; }
        .chart-wrap.doughnut { height: 265px; }

        .lower-grid { display: grid; grid-template-columns: 1.35fr 1fr; gap: 17px; margin-top: 27px; }
        .panel {
            min-width: 0; padding: 22px; background: #fff;
            border: 1px solid var(--line); border-radius: 16px; box-shadow: var(--shadow);
        }
        .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
        .panel-head h3 { color: var(--navy); font: 800 14px "Manrope", sans-serif; }
        .panel-head a { color: var(--teal); font-size: 10px; font-weight: 800; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; white-space: nowrap; }
        th { padding: 11px 10px; color: #7b909b; background: #f6f9fa; text-align: left; font-size: 9px; letter-spacing: .7px; text-transform: uppercase; }
        td { padding: 12px 10px; color: #456171; border-bottom: 1px solid #edf2f4; font-size: 10px; }
        tbody tr:last-child td { border-bottom: 0; }
        .fish-name { color: var(--navy); font-weight: 700; }
        .scientific { margin-top: 3px; color: #8a9ba4; font-size: 9px; font-style: italic; }
        .status-pill { display: inline-block; padding: 5px 8px; color: #087e75; background: #e2f6f1; border-radius: 20px; font-size: 9px; font-weight: 800; }
        .status-pill.warning { color: #a96b1c; background: #fff2df; }
        .status-pill.danger { color: #b84e58; background: #fdebed; }
        .empty-state { padding: 22px; color: var(--muted); text-align: center; font-size: 11px; }

        .quick-actions { display: grid; gap: 10px; }
        .quick-action {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 13px; color: #355568; background: #f7fafb;
            border: 1px solid #e8eff2; border-radius: 12px; transition: .2s ease;
        }
        .quick-action:hover { color: var(--teal); background: #eaf8f5; border-color: #c7eae2; transform: translateX(3px); }
        .quick-action-label { display: flex; align-items: center; gap: 11px; font-size: 11px; font-weight: 700; }
        .quick-action-label i { width: 18px; height: 18px; color: var(--teal); }
        .quick-action > i { width: 16px; height: 16px; color: #8da2ad; }
        .quick-note { margin-top: 15px; padding: 13px; color: #55717e; background: #eff8fa; border-radius: 11px; font-size: 10px; line-height: 1.7; }

        .footer {
            display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px;
            margin-top: 30px; padding: 17px 0; border-top: 1px solid #dfe9ed;
            color: #8296a0; font-size: 10px;
        }
        .overlay { display: none; position: fixed; inset: 0; z-index: 999; background: rgba(3,24,36,.55); }
        .overlay.show { display: block; }

        @media (max-width: 1250px) {
            .stats-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .chart-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .chart-card:first-child { grid-column: 1 / -1; }
        }
        @media (max-width: 950px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; padding: 24px; }
            .menu-button { display: grid; }
            .lower-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 620px) {
            .main { padding: 18px 14px; }
            .topbar { align-items: flex-start; }
            .page-title { font-size: 20px; }
            .page-subtitle { max-width: 220px; line-height: 1.5; }
            .profile { padding: 6px; }
            .profile > div:last-child { display: none; }
            .welcome { align-items: flex-start; flex-direction: column; padding: 24px 21px; }
            .welcome-date { align-self: flex-start; }
            .stats-grid, .chart-grid { grid-template-columns: 1fr; }
            .chart-card:first-child { grid-column: auto; }
            .stat-card { padding: 18px; }
            .chart-card, .panel { padding: 17px; }
            .chart-wrap, .chart-wrap.doughnut { height: 245px; }
            .footer { flex-direction: column; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }
    </style>
</head>
<body>
<aside class="sidebar" id="sidebar">
    <div class="brand">
        <div class="brand-mark"><i data-lucide="fish"></i></div>
        <div class="brand-name">Pinoy<span>Dex</span></div>
    </div>
    <div class="brand-caption">REEF FISH DATABASE</div>

    <div class="nav-label">Workspace</div>
    <nav class="nav-menu" aria-label="Admin navigation">
        <a class="active" href="dashboard.php"><i data-lucide="layout-dashboard"></i>Dashboard</a>
        <a href="species.php"><i data-lucide="fish"></i>Manage Species</a>
        <a href="families.php"><i data-lucide="dna"></i>Manage Families</a>
        <a href="regions.php"><i data-lucide="map"></i>Manage Regions</a>
    </nav>

    <div class="sidebar-bottom">
        <div class="nav-label">Website</div>
        <a href="../index.php" target="_blank" rel="noopener noreferrer"><i data-lucide="globe"></i>View Public Website</a>
        <a href="logout.php"><i data-lucide="log-out"></i>Logout</a>
    </div>
</aside>

<div class="overlay" id="overlay"></div>

<main class="main">
    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-button" id="menuButton" type="button" aria-label="Open navigation" aria-expanded="false">
                <i data-lucide="menu"></i>
            </button>
            <div>
                <h1 class="page-title">Dashboard Overview</h1>
                <p class="page-subtitle">Monitor your Philippine reef fish biodiversity records.</p>
            </div>
        </div>
        <div class="profile">
            <div class="avatar"><?= h($adminInitial) ?></div>
            <div><strong><?= h($adminName) ?></strong><span>System Administrator</span></div>
        </div>
    </header>

    <section aria-labelledby="summary-title">
        <div class="section-heading">
            <div>
                <h2 id="summary-title">Database at a Glance</h2>
                <p>A live summary of the records currently stored in PinoyDex.</p>
            </div>
        </div>

        <div class="stats-grid">
            <article class="stat-card blue">
                <div class="stat-top"><div class="stat-icon"><i data-lucide="fish"></i></div><span class="stat-tag">DATABASE</span></div>
                <div class="stat-number"><?= number_format($totalSpecies) ?></div>
                <div class="stat-label">Recorded Species</div>
                <div class="stat-note">Total fish species entries</div>
            </article>
            <article class="stat-card teal">
                <div class="stat-top"><div class="stat-icon"><i data-lucide="dna"></i></div><span class="stat-tag">TAXONOMY</span></div>
                <div class="stat-number"><?= number_format($totalFamilies) ?></div>
                <div class="stat-label">Fish Families</div>
                <div class="stat-note">Families represented in the database</div>
            </article>
            <article class="stat-card violet">
                <div class="stat-top"><div class="stat-icon"><i data-lucide="map-pin"></i></div><span class="stat-tag">LOCATION</span></div>
                <div class="stat-number"><?= number_format($totalRegions) ?></div>
                <div class="stat-label">Distribution Regions</div>
                <div class="stat-note">Regions available for species records</div>
            </article>
            <article class="stat-card amber">
                <div class="stat-top"><div class="stat-icon"><i data-lucide="star"></i></div><span class="stat-tag">ENDEMIC</span></div>
                <div class="stat-number"><?= number_format($totalEndemic) ?></div>
                <div class="stat-label">Philippine Endemic Species</div>
                <div class="stat-note"><?= number_format($totalNonEndemic) ?> non-endemic records</div>
            </article>
        </div>
    </section>

    <section class="analytics" aria-labelledby="analytics-title">
        <div class="section-heading">
            <div>
                <h2 id="analytics-title">Biodiversity Analytics</h2>
                <p>Visual summaries of family classification, conservation status, and endemicity.</p>
            </div>
        </div>
        <div class="chart-grid">
            <article class="chart-card">
                <h3>Species by Fish Family</h3>
                <p>Number of recorded species within each family.</p>
                <div class="chart-wrap"><canvas id="familyChart" aria-label="Bar chart showing species by fish family"></canvas></div>
            </article>
            <article class="chart-card">
                <h3>Conservation Status</h3>
                <p>Species distribution by recorded conservation category.</p>
                <div class="chart-wrap doughnut"><canvas id="statusChart" aria-label="Doughnut chart showing conservation status"></canvas></div>
            </article>
            <article class="chart-card">
                <h3>Endemicity Distribution</h3>
                <p>Comparison of endemic and non-endemic species records.</p>
                <div class="chart-wrap doughnut"><canvas id="endemicChart" aria-label="Pie chart showing endemicity distribution"></canvas></div>
            </article>
        </div>
    </section>

    <section class="lower-grid">
        <article class="panel">
            <div class="panel-head">
                <h3>Recently Added Species</h3>
                <a href="species.php">View all species&nbsp; →</a>
            </div>
            <?php if ($latestSpecies): ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Species</th><th>Family</th><th>Conservation</th><th>Endemicity</th></tr></thead>
                        <tbody>
                        <?php foreach ($latestSpecies as $fish): ?>
                            <?php
                            $status = strtolower((string) ($fish['status_name'] ?? ''));
                            $statusClass = in_array($status, ['endangered', 'critically endangered'], true) ? 'danger' :
                                (in_array($status, ['vulnerable', 'near threatened'], true) ? 'warning' : '');
                            ?>
                            <tr>
                                <td>
                                    <div class="fish-name"><?= h($fish['common_name']) ?></div>
                                    <div class="scientific"><?= h($fish['scientific_name']) ?></div>
                                </td>
                                <td><?= h($fish['family_name'] ?? 'Unassigned') ?></td>
                                <td><span class="status-pill <?= h($statusClass) ?>"><?= h($fish['status_name'] ?? 'Unassigned') ?></span></td>
                                <td><?= ($fish['is_endemic'] ?? '') === 'Yes' ? 'Endemic' : 'Non-endemic' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">No species records have been added yet.</div>
            <?php endif; ?>
        </article>

        <article class="panel">
            <div class="panel-head"><h3>Quick Actions</h3></div>
            <div class="quick-actions">
                <a class="quick-action" href="species.php">
                    <span class="quick-action-label"><i data-lucide="fish"></i>Manage Species</span><i data-lucide="arrow-up-right"></i>
                </a>
                <a class="quick-action" href="families.php">
                    <span class="quick-action-label"><i data-lucide="dna"></i>Manage Fish Families</span><i data-lucide="arrow-up-right"></i>
                </a>
                <a class="quick-action" href="regions.php">
                    <span class="quick-action-label"><i data-lucide="map"></i>Manage Regions</span><i data-lucide="arrow-up-right"></i>
                </a>
                <a class="quick-action" href="../index.php" target="_blank" rel="noopener noreferrer">
                    <span class="quick-action-label"><i data-lucide="external-link"></i>Open Public Website</span><i data-lucide="arrow-up-right"></i>
                </a>
            </div>
            <div class="quick-note">Keep species names, classifications, conservation categories, and distribution details accurate and supported by reliable references.</div>
        </article>
    </section>

    <footer class="footer">
        <span>&copy; <?= date('Y') ?> PinoyDex Administration</span>
        <span>Philippine Reef Fish Biodiversity Database</span>
    </footer>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) window.lucide.createIcons();

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const menuButton = document.getElementById('menuButton');

    function setMenu(open) {
        sidebar.classList.toggle('open', open);
        overlay.classList.toggle('show', open);
        menuButton.setAttribute('aria-expanded', String(open));
        document.body.style.overflow = open ? 'hidden' : '';
    }

    menuButton.addEventListener('click', () => setMenu(!sidebar.classList.contains('open')));
    overlay.addEventListener('click', () => setMenu(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') setMenu(false);
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth > 950) setMenu(false);
    });

    if (typeof Chart === 'undefined') return;

    const familyLabels = <?= $familyLabelsJSON ?>;
    const familyData = <?= $familyDataJSON ?>;
    const statusLabels = <?= $statusLabelsJSON ?>;
    const statusData = <?= $statusDataJSON ?>;
    const endemicLabels = <?= $endemicLabelsJSON ?>;
    const endemicData = <?= $endemicDataJSON ?>;

    Chart.defaults.font.family = '"DM Sans", sans-serif';
    Chart.defaults.color = '#718795';
    Chart.defaults.font.size = 10;

    const palette = ['#0d9488', '#2786c7', '#8064c9', '#e99a3d', '#d96b72', '#64a77b', '#78909c', '#d0b35a', '#3d8caa', '#9b78bd'];
    const tooltip = {
        backgroundColor: '#082f49',
        titleColor: '#fff',
        bodyColor: '#e4f0f3',
        padding: 11,
        cornerRadius: 9,
        displayColors: true
    };

    const familyCanvas = document.getElementById('familyChart');
    if (familyCanvas && familyLabels.length) {
        new Chart(familyCanvas, {
            type: 'bar',
            data: {
                labels: familyLabels,
                datasets: [{
                    label: 'Species',
                    data: familyData,
                    backgroundColor: familyLabels.map((_, i) => palette[i % palette.length]),
                    borderRadius: 7,
                    borderSkipped: false,
                    maxBarThickness: 32
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#edf2f5' } },
                    y: { grid: { display: false }, ticks: { autoSkip: false } }
                }
            }
        });
    } else if (familyCanvas) {
        familyCanvas.parentElement.innerHTML = '<div class="empty-state">No family records are available for charting.</div>';
    }

    function makeDoughnut(canvasId, labels, values, type) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        if (!labels.length) {
            canvas.parentElement.innerHTML = '<div class="empty-state">No data available.</div>';
            return;
        }
        new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: labels.map((_, i) => palette[i % palette.length]),
                    borderColor: '#fff',
                    borderWidth: 3,
                    hoverOffset: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { padding: 14, usePointStyle: true, pointStyle: 'circle', boxWidth: 8 }
                    },
                    tooltip
                }
            }
        });
    }

    makeDoughnut('statusChart', statusLabels, statusData, 'doughnut');
    makeDoughnut('endemicChart', endemicLabels, endemicData, 'doughnut');
});
</script>
</body>
</html>
