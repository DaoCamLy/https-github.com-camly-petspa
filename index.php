<?php require_once __DIR__.'/config/db.php'; include __DIR__.'/includes/header.php'; ?>
<section class="hero">
  <span class="badge text-bg-warning rounded-pill mb-3 px-3 py-2">🐾 PetSpa Pro</span>
  <h1>Quản lý dịch vụ chăm sóc thú cưng hiện đại</h1>
  <p>Đặt lịch online, tự động tính phụ thu cân nặng, gửi email xác nhận và quản lý hóa đơn trên một hệ thống PHP/MySQL đơn giản.</p>
  <div class="d-flex flex-wrap gap-2 mt-4">
    <a class="btn" href="<?= BASE_URL ?>/services.php"><i class="bi bi-stars"></i> Xem dịch vụ</a>
    <a class="btn secondary" href="<?= BASE_URL ?>/customer/bookings.php"><i class="bi bi-calendar-plus"></i> Đặt lịch</a>
  </div>
</section>
<div class="grid">
  <div class="card"><h3><i class="bi bi-calendar-heart text-primary"></i> Đặt lịch nhanh</h3><p class="text-muted mb-0">Chọn thú cưng, dịch vụ, ngày giờ còn trống.</p></div>
  <div class="card"><h3><i class="bi bi-calculator text-primary"></i> Tính phí tự động</h3><p class="text-muted mb-0">Pet trên 10kg được cộng phụ thu 20% theo đặc tả.</p></div>
  <div class="card"><h3><i class="bi bi-envelope-check text-primary"></i> Email xác nhận</h3><p class="text-muted mb-0">Gửi thông tin lịch hẹn và tổng tiền tạm tính.</p></div>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
