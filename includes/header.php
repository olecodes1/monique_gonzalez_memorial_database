<?php
/**
 * includes/header.php
 *
 * Shared HTML <head> + Bootstrap navbar.
 * Pages set $pageTitle before requiring this file.
 */
$pageTitle = $pageTitle ?? 'Memorial System';
$flashMessages = mg_get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — MG Memorial</title>

  <!-- Bootstrap 5.3 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous">

  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A=="
        crossorigin="anonymous" referrerpolicy="no-referrer">

  <!-- Memorial custom styles -->
  <link rel="stylesheet" href="<?= mg_base_url('assets/css/styles.css') ?>?v=2">
</head>
<body>

<!-- =========================================================
     NAVBAR
========================================================== -->
<nav class="navbar navbar-expand-lg mg-navbar">
  <div class="container-fluid px-4">

    <!-- Brand -->
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= mg_base_url('index.php') ?>">
      <i class="fa-solid fa-dove"></i>
      <span class="fw-semibold">MG Memorial</span>
    </a>

    <button class="navbar-toggler border-0" type="button"
            data-bs-toggle="collapse" data-bs-target="#mgNav"
            aria-controls="mgNav" aria-expanded="false" aria-label="Toggle navigation">
      <i class="fa-solid fa-bars text-white"></i>
    </button>

    <div class="collapse navbar-collapse" id="mgNav">
      <?php if (mg_is_logged_in()): ?>
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">

        <li class="nav-item">
          <a class="nav-link" href="<?= mg_base_url('index.php') ?>">
            <i class="fa-solid fa-gauge-high fa-sm me-1"></i>Dashboard
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="<?= mg_base_url('views/deceased.php') ?>">
            <i class="fa-solid fa-cross fa-sm me-1"></i>Deceased
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="<?= mg_base_url('views/media_gallery.php') ?>">
            <i class="fa-solid fa-images fa-sm me-1"></i>Gallery
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="<?= mg_base_url('views/tributes.php') ?>">
            <i class="fa-solid fa-heart fa-sm me-1"></i>Tributes
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="<?= mg_base_url('views/reports.php') ?>">
            <i class="fa-solid fa-file-lines fa-sm me-1"></i>Reports
          </a>
        </li>

      </ul>

      <!-- Right side: search + user -->
      <div class="d-flex align-items-center gap-3">
        <form action="<?= mg_base_url('views/search.php') ?>" method="get" class="d-none d-lg-flex">
          <div class="input-group input-group-sm">
            <input type="text" name="q" class="form-control mg-search-input"
                   placeholder="Search deceased…" value="<?= e($_GET['q'] ?? '') ?>">
            <button class="btn btn-outline-light btn-sm" type="submit">
              <i class="fa-solid fa-magnifying-glass"></i>
            </button>
          </div>
        </form>

        <div class="dropdown">
          <button class="btn btn-sm mg-user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="fa-solid fa-circle-user me-1"></i>
            <?= e(mg_current_full_name()) ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark">
            <li><span class="dropdown-item-text small text-muted">
              Signed in as <strong><?= e(mg_current_role()) ?></strong>
            </span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= mg_base_url('forms/change_password.php') ?>">
              <i class="fa-solid fa-key fa-sm me-1"></i>Change Password
            </a></li>
            <?php if (mg_is_superadmin()): ?>
            <li><a class="dropdown-item" href="<?= mg_base_url('views/users.php') ?>">
              <i class="fa-solid fa-user-shield fa-sm me-1"></i>System Administrators
            </a></li>
            <li><a class="dropdown-item" href="<?= mg_base_url('views/recycle_bin.php') ?>">
              <i class="fa-solid fa-trash-restore fa-sm me-1"></i>Recycle Bin
            </a></li>
            <li><a class="dropdown-item" href="<?= mg_base_url('views/search.php') ?>">
              <i class="fa-solid fa-magnifying-glass fa-sm me-1"></i>Search
            </a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= mg_base_url('public/index.php') ?>" target="_blank" rel="noopener">
              <i class="fa-solid fa-globe fa-sm me-1"></i>View Public Site
            </a></li>
            <li><a class="dropdown-item text-danger" href="<?= mg_base_url('actions/logout.php') ?>">
              <i class="fa-solid fa-right-from-bracket fa-sm me-1"></i>Logout
            </a></li>
          </ul>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- =========================================================
     FLASH MESSAGES
========================================================== -->
<?php if ($flashMessages): ?>
<div class="container-fluid px-4 mt-3">
  <?php foreach ($flashMessages as $flash): ?>
    <?php
    $alertClass = match($flash['type']) {
        'success' => 'alert-success',
        'error', 'danger' => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    ?>
    <div class="alert <?= $alertClass ?> alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($flash['message'], ENT_QUOTES) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- PAGE CONTENT START -->
<main class="container-fluid px-4 py-4">
