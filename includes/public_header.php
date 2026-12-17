<?php
/**
 * includes/public_header.php
 *
 * Shared HTML <head> + public navbar for the public memorial site.
 * Pages set $pageTitle (and optionally $publicActive) before requiring this file.
 */
$pageTitle    = $pageTitle ?? 'In Loving Memory';
$publicActive = $publicActive ?? '';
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
     PUBLIC NAVBAR
========================================================== -->
<nav class="navbar navbar-expand-lg mg-navbar mg-public-navbar">
  <div class="container">

    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= mg_base_url('public/index.php') ?>">
      <i class="fa-solid fa-dove"></i>
      <span class="fw-semibold">MG Memorial</span>
    </a>

    <button class="navbar-toggler border-0" type="button"
            data-bs-toggle="collapse" data-bs-target="#mgPublicNav"
            aria-controls="mgPublicNav" aria-expanded="false" aria-label="Toggle navigation">
      <i class="fa-solid fa-bars text-white"></i>
    </button>

    <div class="collapse navbar-collapse" id="mgPublicNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link <?= $publicActive === 'home' ? 'active' : '' ?>"
             href="<?= mg_base_url('public/index.php') ?>">
            <i class="fa-solid fa-house fa-sm me-1"></i>Home
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $publicActive === 'deceased' ? 'active' : '' ?>"
             href="<?= mg_base_url('public/deceased.php') ?>">
            <i class="fa-solid fa-cross fa-sm me-1"></i>Remembered
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $publicActive === 'about' ? 'active' : '' ?>"
             href="<?= mg_base_url('public/about.php') ?>">
            <i class="fa-solid fa-circle-info fa-sm me-1"></i>About
          </a>
        </li>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if (mg_is_logged_in()): ?>
        <a class="btn btn-sm btn-outline-light" href="<?= mg_base_url('index.php') ?>">
          <i class="fa-solid fa-gauge-high me-1"></i>Dashboard
        </a>
        <?php else: ?>
        <a class="btn btn-sm btn-outline-light" href="<?= mg_base_url('login.php') ?>">
          <i class="fa-solid fa-lock me-1"></i>Admin Login
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- =========================================================
     FLASH MESSAGES
========================================================== -->
<?php if ($flashMessages): ?>
<div class="container mt-3">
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
<main class="container py-4 flex-grow-1">
