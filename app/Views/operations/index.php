<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $GLOBALS['config']['asset_url'] ?>/assets/css/app.css" rel="stylesheet">
</head>
<body><div class="dashboard-shell"><?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?><main class="main-area"><header class="topbar"><button class="menu-button" type="button" aria-label="Toggle navigation">Menu</button><strong>Smartly Allocated Seat</strong></header><main class="feature-main container py-4">
  <div class="d-flex justify-content-between align-items-start mb-3">
    <div><p class="eyebrow navy">EXAMINATION DAY</p><h1><?= htmlspecialchars($title) ?></h1></div>
    <a class="btn btn-outline-secondary" href="<?= $GLOBALS['config']['base_url'] ?>/dashboard">Dashboard</a>
  </div>
  <div class="panel">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Course</th><th>Type</th><th>Start</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($examinations as $exam): ?>
          <tr>
            <td><strong><?= htmlspecialchars($exam['code']) ?></strong><br><?= htmlspecialchars($exam['course_name']) ?></td>
            <td><?= htmlspecialchars($exam['exam_type'] . ' / ' . $exam['study_session']) ?></td>
            <td><?= htmlspecialchars($exam['starts_at']) ?></td>
            <td><?= htmlspecialchars($exam['status']) ?></td>
            <td><a class="btn btn-sm btn-primary" href="<?= $GLOBALS['config']['base_url'] ?>/<?= $mode ?>/<?= (int)$exam['id'] ?>"><?= $mode === 'incidents' ? 'Open incidents' : 'Mark attendance' ?></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$examinations): ?><tr><td colspan="5" class="text-muted">No examination schedules available.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main></main></div>
<script src="<?= $GLOBALS['config']['asset_url'] ?>/assets/js/app.js"></script>
</body>
</html>
