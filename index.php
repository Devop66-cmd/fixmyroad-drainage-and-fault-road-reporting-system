<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'FixMyRoad - Kansanga Road & Drainage Fault Reporting System';
$activePage = 'home';

$pdo = db();
$totalReports = (int)$pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn();
$resolvedReports = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Resolved'")->fetchColumn();
$inProgressReports = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'In Progress'")->fetchColumn();
$resolutionRate = $totalReports > 0 ? (int)round(($resolvedReports / $totalReports) * 100) : 0;

$recentReports = $pdo->query('SELECT id, title, category, location, status, priority, upvotes, report_date FROM reports ORDER BY created_at DESC LIMIT 4')->fetchAll();
$liveFeedNotices = get_live_official_notices();

require_once __DIR__ . '/includes/header.php';
$viewer = current_user();
?>

<section class="home-hero">
  <div class="home-hero-inner">
    <div>
      <div class="home-kicker">Kansanga · Makindye · Kampala</div>
      <h1 class="home-title">Report a broken road or a blocked drain.</h1>
      <p class="home-lead">
        Pin the fault on the Kansanga map, send a photo, and follow the crew until you confirm the repair.
      </p>
      <div class="flex-wrap-gap" style="margin-top:22px;">
        <?php if (!$viewer || user_can($viewer, 'report_fault')): ?>
          <a href="report_fault.php" class="btn btn-primary">Report a fault</a>
        <?php endif; ?>
        <?php if (!$viewer): ?>
          <a href="login.php" class="btn btn-outline">Sign in</a>
        <?php else: ?>
          <a href="<?= e(role_home($viewer['role'])) ?>" class="btn btn-outline">Open my desk</a>
        <?php endif; ?>
        <a href="public_data.php" class="btn btn-dark">Public ledger</a>
      </div>
    </div>
    <div class="home-logo-wrap">
      <img src="assets/logo.jpg" alt="FixMyRoad logo: a road and a drain inside a ring" class="home-logo" width="280" height="280">
    </div>
  </div>
</section>

<div class="home-stats">
  <div class="home-stat"><strong class="tabular-nums"><?= $totalReports ?></strong><span>Logged faults</span></div>
  <div class="home-stat"><strong class="tabular-nums"><?= $resolvedReports ?></strong><span>Resolved</span></div>
  <div class="home-stat"><strong class="tabular-nums"><?= $inProgressReports ?></strong><span>Active repairs</span></div>
  <div class="home-stat"><strong class="tabular-nums"><?= $resolutionRate ?>%</strong><span>Resolution rate</span></div>
</div>

<section class="home-section">
  <h2 class="section-title" style="margin-bottom:14px;">How a report moves</h2>
  <div class="home-steps">
    <article class="home-step">
      <div class="home-step-num">1</div>
      <h3>Pin it in Kansanga</h3>
      <p>Drop a GPS pin inside the pilot area and add a photo. Places outside Kansanga are turned away.</p>
    </article>
    <article class="home-step">
      <div class="home-step-num">2</div>
      <h3>A crew is assigned</h3>
      <p>A supervisor sends the ticket to a field officer. You can watch the status on the live map.</p>
    </article>
    <article class="home-step">
      <div class="home-step-num">3</div>
      <h3>You confirm the fix</h3>
      <p>After the repair, you have 48 hours to close the ticket or send it back.</p>
    </article>
  </div>
</section>

<div class="home-section stack-lg">
  <?php if (!empty($liveFeedNotices)): ?>
    <section class="card stack-md">
      <div class="row-between">
        <div>
          <h2 class="section-title">Active official notices</h2>
          <p class="text-xs text-muted">Advisories currently in effect for Kansanga.</p>
        </div>
      </div>
      <div class="grid-3">
        <?php foreach (array_slice($liveFeedNotices, 0, 3) as $n):
          $cardCls = $n['category'] === 'Emergency' ? 'notice-card--emergency' : ($n['category'] === 'Maintenance' ? 'notice-card--maintenance' : '');
        ?>
          <article class="notice-card <?= $cardCls ?> stack-sm">
            <div class="text-xs font-bold">
              <?= e($n['category']) ?><?= !empty($n['expires_at']) ? ' · Valid until ' . e($n['expires_at']) : '' ?>
            </div>
            <h3 style="font-size:14px; font-weight:800; color:var(--text-main);"><?= e($n['title']) ?></h3>
            <p class="text-xs text-muted"><?= e($n['message']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="card stack-md">
    <div class="row-between">
      <h2 class="section-title">Recent Kansanga reports</h2>
      <a href="public_data.php" class="text-xs font-bold text-primary">View all records</a>
    </div>
    <div class="list-divider">
      <?php foreach ($recentReports as $r):
        $badgeCls = $r['status'] === 'Resolved' ? 'badge-resolved' : ($r['status'] === 'In Progress' ? 'badge-progress' : 'badge-pending');
      ?>
        <a href="track_report.php?id=<?= urlencode($r['id']) ?>" class="report-row">
          <div class="stack-sm" style="gap:3px;">
            <div class="text-xs text-muted tabular-nums">
              <span class="text-mono font-bold text-primary"><?= e($r['id']) ?></span> ·
              <span><?= e($r['category']) ?></span> ·
              <span><?= e($r['priority']) ?> Priority</span>
            </div>
            <div class="font-bold" style="font-size:15px; color:var(--text-main);"><?= e($r['title']) ?></div>
            <div class="text-xs text-muted"><?= e($r['location']) ?> · <?= e($r['report_date']) ?></div>
          </div>
          <div class="flex-wrap-gap tabular-nums">
            <span class="text-xs font-bold text-muted"><?= (int)$r['upvotes'] ?> Me Too</span>
            <span class="badge <?= $badgeCls ?>"><?= e($r['status']) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
