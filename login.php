<?php
/**
 * login.php — Login page
 */
require_once __DIR__ . '/includes/bootstrap.php';

// Already logged in? Go to dashboard
if (mg_is_logged_in()) {
    mg_redirect('index.php');
}

$error = '';
if (isset($_SESSION['mg_login_error'])) {
    $error = $_SESSION['mg_login_error'];
    unset($_SESSION['mg_login_error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — MG Memorial</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A=="
        crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="<?= mg_base_url('assets/css/styles.css') ?>">
</head>
<body class="mg-login-body d-flex align-items-center justify-content-center min-vh-100">

<div class="mg-login-card card shadow-lg" style="width:100%;max-width:420px;">
  <div class="card-body p-5">

    <!-- Logo / branding -->
    <div class="text-center mb-4">
      <div class="mg-login-icon mb-3">
        <i class="fa-solid fa-dove fa-3x"></i>
      </div>
      <h1 class="h4 fw-bold">MG Memorial System</h1>
      <p class="text-muted small">19th Episcopal District &mdash; YPD</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span><?= e($error) ?></span>
    </div>
    <?php endif; ?>

    <form action="<?= mg_base_url('actions/process_login.php') ?>" method="post" novalidate>

      <div class="mb-3">
        <label for="username" class="form-label fw-semibold">Username</label>
        <div class="input-group">
          <span class="input-group-text"><i class="fa-solid fa-user fa-sm"></i></span>
          <input type="text" id="username" name="username" class="form-control"
                 autocomplete="username" required autofocus
                 value="<?= e($_SESSION['mg_last_username'] ?? '') ?>">
        </div>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label fw-semibold">Password</label>
        <div class="input-group">
          <span class="input-group-text"><i class="fa-solid fa-lock fa-sm"></i></span>
          <input type="password" id="password" name="password" class="form-control"
                 autocomplete="current-password" required>
          <button class="btn btn-outline-secondary" type="button" id="togglePassword"
                  aria-label="Show/hide password">
            <i class="fa-solid fa-eye fa-sm" id="toggleIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-mg-primary w-100">
        <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In
      </button>

    </form>

    <div class="text-center mt-4">
      <a href="<?= mg_base_url('public/index.php') ?>" class="small text-decoration-none">
        <i class="fa-solid fa-dove me-1"></i>Visit the public memorial site
      </a>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
<script>
  // Toggle password visibility
  document.getElementById('togglePassword').addEventListener('click', function () {
    const pwd  = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    if (pwd.type === 'password') {
      pwd.type = 'text';
      icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
      pwd.type = 'password';
      icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
  });
</script>
</body>
</html>
