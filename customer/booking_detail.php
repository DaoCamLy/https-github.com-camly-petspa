<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$uid = current_user()['id'];
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("
    SELECT
        b.*,
        p.name AS pet_name,
        p.weight AS pet_weight,
        s.name AS service_name,
        s.base_price
    FROM bookings b
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    WHERE b.id = ?
    AND b.user_id = ?
    LIMIT 1
");

$st->execute([$id, $uid]);
$r = $st->fetch();

function detail_status_text($status){
    return match($status){
        'pending' => 'Chờ duyệt',
        'confirmed' => 'Đã xác nhận',
        'in_progress' => 'Đang thực hiện',
        'completed' => 'Hoàn thành',
        'rejected' => 'Từ chối',
        'customer_cancelled' => 'Đã hủy bởi khách hàng',
        default => 'Chờ duyệt'
    };
}

function detail_status_class($status){
    return match($status){
        'pending' => 'status-warning',
        'confirmed' => 'status-primary',
        'in_progress' => 'status-info',
        'completed' => 'status-success',
        'rejected' => 'status-danger',
        'customer_cancelled' => 'status-danger',
        default => 'status-warning'
    };
}

$basePrice = 0;
$surcharge = 0;
$totalPrice = 0;

if($r){

    $basePrice = (float)($r['base_price'] ?? 0);
    $surcharge = (float)($r['surcharge'] ?? 0);
    $totalPrice = (float)($r['total_price'] ?? 0);

    if($surcharge <= 0 && (float)$r['pet_weight'] > 10){
        $surcharge = $totalPrice - $basePrice;
    }

    if($surcharge < 0){
        $surcharge = 0;
    }
}

include __DIR__.'/../includes/header.php';

?>

<style>
.detail-page{
    max-width:900px;
    margin:0 auto;
}

.detail-card{
    background:#fff;
    border-radius:24px;
    padding:32px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.detail-head{
    display:flex;
    justify-content:space-between;
    gap:20px;
    align-items:flex-start;
    margin-bottom:24px;
}

.detail-head h1{
    margin:0;
    font-size:34px;
    font-weight:800;
}

.detail-head p{
    margin:8px 0 0;
    color:#666;
}

.status-pill{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    height:38px;
    padding:0 16px;
    border-radius:999px;
    font-size:14px;
    font-weight:800;
    white-space:nowrap;
}

.status-warning{
    background:#fef3c7;
    color:#92400e;
}

.status-primary{
    background:#dbeafe;
    color:#1d4ed8;
}

.status-info{
    background:#e0f2fe;
    color:#0369a1;
}

.status-success{
    background:#dcfce7;
    color:#166534;
}

.status-danger{
    background:#fee2e2;
    color:#991b1b;
}

.detail-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
}

.detail-item{
    background:#f8f7ff;
    border-radius:16px;
    padding:15px 16px;
}

.detail-item.full{
    grid-column:1 / -1;
}

.detail-label{
    display:block;
    color:#666;
    font-size:13px;
    margin-bottom:5px;
}

.detail-value{
    color:#222;
    font-weight:800;
    line-height:1.5;
}

.price-box{
    margin-top:22px;
    background:#f8f7ff;
    border-radius:20px;
    padding:20px;
}

.price-row{
    display:flex;
    justify-content:space-between;
    gap:16px;
    padding:10px 0;
    border-bottom:1px solid #e8e2f5;
}

.price-row:last-child{
    border-bottom:0;
}

.price-row span{
    color:#555;
}

.price-row strong{
    white-space:nowrap;
}

.price-row.surcharge strong{
    color:#e67e22;
}

.price-total{
    margin-top:16px;
    background:#6f42c1;
    color:white;
    border-radius:18px;
    padding:18px 20px;
    display:flex;
    justify-content:space-between;
    gap:16px;
    align-items:center;
}

.price-total span{
    opacity:.9;
}

.price-total strong{
    font-size:24px;
}

.reason-box{
    margin-top:22px;
    padding:16px;
    border-radius:18px;
    background:#fff1f2;
    color:#9f1239;
    line-height:1.6;
}

.reason-box strong{
    display:block;
    margin-bottom:6px;
}

.detail-actions{
    margin-top:24px;
    display:flex;
    gap:12px;
    flex-wrap:wrap;
}

.detail-actions a{
    height:44px;
    padding:0 22px;
    border-radius:999px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    text-decoration:none;
    font-weight:800;
}

.not-found{
    background:#fff;
    border-radius:24px;
    padding:36px;
    text-align:center;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

@media(max-width:800px){
    .detail-head{
        flex-direction:column;
    }

    .detail-grid{
        grid-template-columns:1fr;
    }

    .detail-item.full{
        grid-column:auto;
    }

    .price-row,
    .price-total{
        flex-direction:column;
        align-items:flex-start;
        gap:6px;
    }

    .detail-card{
        padding:24px;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="detail-page">

    <?php if(!$r): ?>

        <div class="not-found">

            <h1>Không tìm thấy lịch hẹn</h1>

            <br>

            <a
                href="<?= BASE_URL ?>/customer/my_bookings.php"
                class="btn secondary"
            >
                ← Quay lại lịch đã đặt
            </a>

        </div>

    <?php else: ?>

        <div class="detail-card">

            <div class="detail-head">

                <div>
                    <h1>Chi tiết lịch hẹn</h1>
                   
                </div>

                <span class="status-pill <?= detail_status_class($r['status'] ?: 'pending') ?>">
                    <?= detail_status_text($r['status'] ?: 'pending') ?>
                </span>

            </div>

            <div class="detail-grid">

                <div class="detail-item">
                    <span class="detail-label">Mã lịch</span>
                    <span class="detail-value"><?= e($r['code']) ?></span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Thú cưng</span>
                    <span class="detail-value">
                        <?= e($r['pet_name']) ?>
                        -
                        <?= e($r['pet_weight']) ?> kg
                    </span>
                </div>

                <div class="detail-item full">
                    <span class="detail-label">Dịch vụ</span>
                    <span class="detail-value"><?= e($r['service_name']) ?></span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Ngày hẹn</span>
                    <span class="detail-value">
                        <?= date('d/m/Y', strtotime($r['appointment_date'])) ?>
                    </span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Giờ hẹn</span>
                    <span class="detail-value">
                        <?= e(substr($r['appointment_time'],0,5)) ?>
                    </span>
                </div>

            </div>

            <div class="price-box">

                <div class="price-row">
                    <span>Giá dịch vụ</span>
                    <strong><?= money($basePrice) ?></strong>
                </div>

                <?php if($surcharge > 0): ?>

                    <div class="price-row surcharge">
                        <span>Phụ thu thú cưng trên 10kg (20%)</span>
                        <strong>+ <?= money($surcharge) ?></strong>
                    </div>

                <?php else: ?>

                    <div class="price-row">
                        <span>Phụ thu</span>
                        <strong><?= money(0) ?></strong>
                    </div>

                <?php endif; ?>

                <div class="price-total">
                    <span>Tổng tiền</span>
                    <strong><?= money($totalPrice) ?></strong>
                </div>

            </div>

            <?php if($r['status'] === 'rejected' && !empty($r['reject_reason'])): ?>

                <div class="reason-box">
                    <strong>Lý do từ chối</strong>
                    <?= e($r['reject_reason']) ?>
                </div>

            <?php endif; ?>

            <div class="detail-actions">

                <a
                    href="<?= BASE_URL ?>/customer/my_bookings.php"
                    class="btn secondary"
                >
                    ← Quay lại lịch đã đặt
                </a>

            </div>

        </div>

    <?php endif; ?>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>