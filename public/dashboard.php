<?php
require_once __DIR__ . '/../config.php';

session_name(SESSION_NAME);
session_start();

require_login();

$userName    = user_name();
$userInitial = strtoupper(substr($userName, 0, 1));
$uid         = user_id();


// Initial load show all leads
$stmt = db()->prepare(
    "SELECT id, name, email, phone, source, status, created_at
     FROM leads WHERE user_id = :uid
     ORDER BY created_at DESC
     LIMIT :limit"
);
$stmt->bindValue(':uid',   $uid, PDO::PARAM_INT);
$stmt->bindValue(':limit', DEFAULT_PAGE_SIZE, PDO::PARAM_INT);
$stmt->execute();
$leads = $stmt->fetchAll();


?>
<!DOCTYPE html>
<html lang="en" data-base="<?= h(rtrim(APP_BASE_URL, '/')) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Lead Management</title>
    <link rel="stylesheet" href="<?= h(APP_BASE_URL) ?>/public/css/style.css">
</head>

<body>

    <div id="toast" role="status" aria-live="polite"></div>

    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar__inner">
            <span class="topbar__brand">LeadCapture</span>
            <nav class="topbar__nav">
                <a href="<?= h(APP_BASE_URL) ?>/public/index.php" class="btn btn--ghost btn--sm">+ New Lead</a>
                <div class="avatar" title="<?= h($userName) ?>"><?= h($userInitial) ?></div>
                <span class="text-muted text-sm"><?= h($userName) ?></span>
                <a href="<?= h(APP_BASE_URL) ?>/public/logout.php" class="btn btn--ghost btn--sm">Logout</a>
            </nav>
        </div>
    </header>

    <main style="max-width:1200px;margin:0 auto;padding:1.5rem 1.5rem 3rem;">

        <div class="page-header" style="padding-top:1rem">
            <h1>Lead Dashboard</h1>
            <p>View, filter and manage all your captured leads.</p>
        </div>

        <!-- Leads card -->
        <div class="card" id="leads-card">

            <div class="card-toolbar">
                <div class="card__title" style="margin-bottom:0;padding-bottom:0;border-bottom:none">
                    Leads <span class="text-muted text-sm" id="lead-count"></span>
                </div>
            </div>

            <hr class="divider" style="margin-top:.75rem">

            <!-- Filters — JS reads these, no form submit -->
            <div class="filters">
                <div class="search-input-wrap">
                    <input type="text" id="filter-search" placeholder="Search name or email…" autocomplete="off">
                </div>

                <div>
                    <select id="filter-status" title="Filter by status">
                        <option value="">All Statuses</option>
                        <?php foreach (LEAD_STATUSES as $s): ?>
                            <option value="<?= h($s) ?>"><?= h(ucfirst($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <select id="filter-source" title="Filter by source">
                        <option value="">All Sources</option>
                        <?php foreach (LEAD_SOURCES as $s): ?>
                            <option value="<?= h($s) ?>"><?= h(ucfirst($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display:flex;gap:.4rem;align-items:center">
                    <button type="button" id="filter-btn" class="btn btn--primary btn--sm">Apply</button>
                </div>
            </div>

            <!-- Table -->
            <div class="table-wrap">
                <table aria-label="Lead list">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Source</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Change Status</th>
                        </tr>
                    </thead>
                    <tbody id="leads-tbody">
                        <?php if ($leads): ?>
                            <?php foreach ($leads as $lead): ?>
                                <tr>
                                    <td><b><?= h($lead['name']) ?></b></td>
                                    <td><a href="mailto:<?= h($lead['email']) ?>" style="color:var(--color-primary-light)"><?= h($lead['email']) ?></a></td>
                                    <td class="text-muted"><?= h($lead['phone']) ?></td>
                                    <td><?= h($lead['source']) ?></td>
                                    <td class="status-cell" data-id="<?= $lead['id'] ?>">
                                        <?= h($lead['status']) ?>
                                    </td>
                                    <td class="text-muted text-sm"><?= h(date('d M Y', strtotime($lead['created_at']))) ?></td>
                                    <td>
                                        <select class="status-select" data-lead-id="<?= $lead['id'] ?>" data-current="<?= h($lead['status']) ?>" aria-label="Change status">
                                            <?php foreach (LEAD_STATUSES as $s): ?>
                                                <option value="<?= h($s) ?>" <?= $s === $lead['status'] ? 'selected' : '' ?>><?= h($s) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--color-text-muted)">No leads found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination — JS fills this -->
            <div id="leads-pagination" class="pagination" style="margin-top:1rem"></div>

        </div>

        <!-- Report -->
        <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1rem;color:var(--color-text);letter-spacing:-.02em">
            Reports
        </h2>

        <div class="dash-grid">
            <div class="card">
                <div class="card__title">Leads by Source (Last 30 Days)</div>
                <div id="report-by-source"><p class="text-muted text-sm">Loading…</p></div>
            </div>
        </div>

    </main>

    <script src="<?= h(APP_BASE_URL) ?>/public/js/dashboard.js"></script>
</body>

</html>