<?php require_once __DIR__ . '/functions.php'; ?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= APP_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top shadow-sm pet-navbar">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.php"><span class="brand-icon">🐾</span> <?= APP_NAME ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php"><i class="bi bi-house"></i> Trang chủ</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/services.php"><i class="bi bi-stars"></i> Dịch vụ</a></li>
        <?php if(current_user()): ?>
          <?php if(is_admin()): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Admin</a></li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/dashboard.php"><i class="bi bi-person-circle"></i> Tài khoản</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="btn btn-light btn-sm rounded-pill px-3 ms-lg-2" href="<?= BASE_URL ?>/auth/logout.php">Đăng xuất</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/auth/login.php">Đăng nhập</a></li>
          <li class="nav-item"><a class="btn btn-light btn-sm rounded-pill px-3 ms-lg-2" href="<?= BASE_URL ?>/auth/register.php">Đăng ký</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php if($f=flash()): ?>
  <div class="alert alert-<?= $f['type']==='error'?'danger':e($f['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
    <?= e($f['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
