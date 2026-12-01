<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title) ?> | Smartly Allocated Seat</title>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=Source+Serif+4:wght@700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $GLOBALS['config']['asset_url'] ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>
  <div class="dashboard-shell">
    <aside class="sidebar">
      <div class="sidebar-brand"><span>UN</span><div><strong>UNILAK</strong><small>Examination Office</small></div></div>
      <nav aria-label="Primary navigation">
        <a class="active" href="<?= $GLOBALS['config']['base_url'] ?>/dashboard">Dashboard</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/examinations">Examination periods</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/examinations/import">Import schedules</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/examinations">Examination schedules</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/management/students">Student registrations</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/management/staff">Staff management</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/management/halls">Hall allocation</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/examinations">Seat allocation</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/examinations">Invigilator allocation</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/attendance">Attendance and incidents</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/reports">Reports</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/management/users">User management</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/inbox">Inbox</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/settings">System settings</a>
        <a href="<?= $GLOBALS['config']['base_url'] ?>/backups">Backup and recovery</a>
      </nav>
      <a class="logout-link" href="<?= $GLOBALS['config']['base_url'] ?>/logout">Sign out</a>
    </aside>
    <main class="main-area">
      <header class="topbar">
        <button class="menu-button" type="button" aria-label="Toggle navigation">Menu</button>
        <div class="search-box"><span>Search</span><input type="search" aria-label="Search" placeholder="Search examinations, students or halls"></div>
        <div class="profile-chip"><span><?= htmlspecialchars(substr((string) \App\Core\Session::get('user_name'), 0, 1)) ?></span><div><strong><?= htmlspecialchars((string) \App\Core\Session::get('user_name')) ?></strong><small><?= htmlspecialchars((string) \App\Core\Session::get('role')) ?></small></div></div>
      </header>
      <section class="content">
        <div class="page-heading"><div><p class="eyebrow navy">EXAMINATION CONTROL</p><h1>Good morning</h1></div><a class="btn btn-primary" href="<?= $GLOBALS['config']['base_url'] ?>/examinations">Create examination</a></div>
        <div class="stat-grid">
          <article><span class="stat-label">Registered students</span><strong><?= number_format($stats['students']) ?></strong><small>Active records</small></article>
          <article><span class="stat-label">Staff members</span><strong><?= number_format($stats['staff']) ?></strong><small>Invigilators and lecturers</small></article>
          <article><span class="stat-label">Examination halls</span><strong><?= number_format($stats['halls']) ?></strong><small>Configured locations</small></article>
          <article><span class="stat-label">Upcoming sessions</span><strong><?= number_format($stats['upcoming']) ?></strong><small>Awaiting or published</small></article>
        </div>
        <div class="dashboard-grid">
          <section class="panel"><div class="panel-heading"><div><p class="eyebrow navy">ALLOCATIONS</p><h2>Recent activity</h2></div><button class="text-button" type="button">View all</button></div>
            <div class="activity-list">
              <?php if (!$recent): ?><p class="empty-state">No recent system activity.</p><?php endif; ?>
              <?php foreach ($recent as $item): ?><article><span class="activity-dot"></span><div><strong><?= htmlspecialchars($item['title']) ?></strong><small><?= htmlspecialchars($item['action']) ?> · <?= htmlspecialchars($item['created_at']) ?></small></div></article><?php endforeach; ?>
            </div>
          </section>
          <section class="panel"><div class="panel-heading"><div><p class="eyebrow navy">STATUS</p><h2>System readiness</h2></div></div>
            <div class="readiness"><div><span>Database</span><strong class="status good">Operational</strong></div><div><span>Allocation engine</span><strong class="status good">Available</strong></div><div><span>Notifications</span><strong class="status warning">Email pending</strong></div></div>
          </section>
        </div>
      </section>
    </main>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= $GLOBALS['config']['asset_url'] ?>/assets/js/app.js"></script>
</body>
</html>
