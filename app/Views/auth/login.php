<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title) ?> | UNILAK</title>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=Source+Serif+4:wght@700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $GLOBALS['config']['asset_url'] ?>/assets/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
  <main class="login-shell">
    <section class="login-brand" aria-label="UNILAK examination platform">
      <div class="brand-mark">UN</div>
      <p class="eyebrow">UNILAK EXAMINATION PLATFORM</p>
      <h1>Smartly Allocated Seat</h1>
      <p>Centralized examination seating and invigilator management.</p>
    </section>
    <section class="login-panel">
      <div class="login-card">
        <p class="eyebrow navy">SECURE PORTAL</p>
        <h2>Welcome back</h2>
        <p class="muted mb-4">Sign in to continue to your workspace.</p>
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger py-2" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= $GLOBALS['config']['base_url'] ?>/auth/login">
          <input type="hidden" name="csrf_token" value="<?= \App\Core\Session::csrfToken() ?>">
          <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control form-control-lg" id="email" name="email" type="email" autocomplete="email" required>
          </div>
          <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input class="form-control form-control-lg" id="password" name="password" type="password" autocomplete="current-password" required>
          </div>
          <button class="btn btn-primary btn-lg w-100" type="submit">Sign in</button>
        </form>
        <div class="login-help">Authorized UNILAK staff and students only</div>
      </div>
    </section>
  </main>
  <script src="<?= $GLOBALS['config']['asset_url'] ?>/assets/js/app.js"></script>
</body>
</html>
