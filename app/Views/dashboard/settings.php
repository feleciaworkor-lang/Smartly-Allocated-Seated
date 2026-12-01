<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $GLOBALS['config']['asset_url'] ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>
<main class="container py-4">
  <div class="d-flex justify-content-between align-items-start mb-3">
    <div><p class="eyebrow navy">CONFIGURATION</p><h1><?= htmlspecialchars($title) ?></h1></div>
    <a class="btn btn-outline-secondary" href="<?= $GLOBALS['config']['base_url'] ?>/dashboard">Dashboard</a>
  </div>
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
</main>
</body>
</html>
