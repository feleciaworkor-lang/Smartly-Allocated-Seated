<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $GLOBALS['config']['asset_url'] ?>/assets/css/app.css" rel="stylesheet">
</head>
<body><div class="dashboard-shell"><?php require dirname(__DIR__) . '/layouts/sidebar.php'; ?><main class="main-area"><header class="topbar"><button class="menu-button" type="button" aria-label="Toggle navigation">Menu</button><strong>Smartly Allocated Seat</strong></header>
<main class="container py-4">
  <div class="d-flex justify-content-between align-items-start mb-3">
    <div><p class="eyebrow navy">CONFIGURATION</p><h1><?= htmlspecialchars($title) ?></h1></div>
    <a class="btn btn-outline-secondary" href="<?= $GLOBALS['config']['base_url'] ?>/dashboard">Dashboard</a>
  </div>
  <?php if (!empty($_SESSION['flash'])): ?><div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
<div class="panel mb-3"><form method="post" action="<?= $GLOBALS['config']['base_url'] ?>/settings/save" class="row g-3"><input type="hidden" name="csrf_token" value="<?= \App\Core\Session::csrfToken() ?>"><div class="col-md-3"><label class="form-label">Invigilator ratio</label><input class="form-control" name="invigilator_ratio" type="number" min="1" value="<?= htmlspecialchars((string)array_reduce($settings, static fn($carry,$setting) => $setting['setting_key']==='invigilator_ratio' ? $setting['setting_value'] : $carry, '40')) ?>"></div><div class="col-md-3"><label class="form-label">Minimum invigilators</label><input class="form-control" name="minimum_invigilators" type="number" min="1" value="1"></div><div class="col-md-3"><label class="form-label">Seat spacing</label><select class="form-select" name="seat_spacing"><option value="checkerboard">Checkerboard</option><option value="interleaved">Interleaved</option></select></div><div class="col-md-3"><label class="form-label">Approval required</label><select class="form-select" name="approval_required"><option value="1">Yes</option><option value="0">No</option></select></div><div class="col-12"><button class="btn btn-primary" type="submit">Save settings</button></div></form></div>
<div class="panel">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Setting</th><th>Value</th><th>Last updated</th></tr></thead>
        <tbody>
        <?php foreach ($settings as $setting): ?>
          <tr><td><?= htmlspecialchars($setting['setting_key']) ?></td><td><strong><?= htmlspecialchars($setting['setting_value']) ?></strong></td><td><?= htmlspecialchars($setting['updated_at']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$settings): ?><tr><td colspan="3" class="text-muted">No system settings configured.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main></main></div>
<script src="<?= $GLOBALS['config']['asset_url'] ?>/assets/js/app.js"></script>
</body>
</html>
