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
        s.base_price,
        i.invoice_code,
        i.final_amount,
        i.payment_method,
        i.created_at AS invoice_created_at
    FROM bookings b
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    LEFT JOIN invoices i ON i.booking_id = b.id
    WHERE b.id = ?
    AND b.user_id = ?
    LIMIT 1
");

$st->execute([$id, $uid]);
$row = $st->fetch();

$basePrice = 0;
$surcharge = 0;
$totalAmount = 0;

if($row){

    $basePrice = (float)$row['base_price'];

    $surcharge = (float)($row['surcharge'] ?? 0);

    $totalAmount = (float)($row['final_amount'] ?? $row['total_price']);

    if($surcharge <= 0 && (float)$row['pet_weight'] > 10){
        $surcharge = $totalAmount - $basePrice;
    }

    if($surcharge < 0){
        $surcharge = 0;
    }
}

include __DIR__.'/../includes/header.php';

?>

<style>
.invoice-page{
    max-width:850px;
    margin:0 auto;
}

.invoice-card{
    background:#fff;
    border-radius:24px;
    padding:34px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.invoice-head{
    display:flex;
    justify-content:space-between;
    gap:20px;
    align-items:flex-start;
    padding-bottom:22px;
    border-bottom:1px solid #eee;
}

.invoice-title h1{
    margin:0;
    font-size:34px;
    font-weight:800;
}

.invoice-title p{
    margin:6px 0 0;
    color:#666;
}

.invoice-logo{
    text-align:right;
    font-weight:800;
    color:#6f42c1;
    font-size:22px;
}

.invoice-code{
    margin-top:6px;
    color:#666;
    font-size:14px;
}

.invoice-section{
    padding:24px 0;
    border-bottom:1px solid #eee;
}

.invoice-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
}

.invoice-item{
    background:#f8f7ff;
    border-radius:16px;
    padding:14px 16px;
}

.invoice-label{
    display:block;
    font-size:13px;
    color:#666;
    margin-bottom:5px;
}

.invoice-value{
    font-weight:700;
    color:#222;
    line-height:1.5;
}

.invoice-status{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    height:34px;
    padding:0 14px;
    border-radius:999px;
    background:#dcfce7;
    color:#166534;
    font-weight:800;
    font-size:13px;
}

.invoice-breakdown{
    background:#f8f7ff;
    border-radius:20px;
    padding:20px;
}

.breakdown-row{
    display:flex;
    justify-content:space-between;
    gap:16px;
    padding:12px 0;
    border-bottom:1px solid #e8e2f5;
    font-size:15px;
}

.breakdown-row:last-child{
    border-bottom:0;
}

.breakdown-row span{
    color:#555;
}

.breakdown-row strong{
    color:#222;
    white-space:nowrap;
}

.breakdown-row.surcharge strong{
    color:#e67e22;
}

.surcharge-note{
    margin-top:12px;
    padding:12px 14px;
    border-radius:14px;
    background:#fff7ed;
    color:#9a3412;
    line-height:1.5;
    font-size:14px;
}

.invoice-total{
    margin-top:18px;
    background:#6f42c1;
    color:#fff;
    border-radius:20px;
    padding:22px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.invoice-total span{
    font-size:15px;
    opacity:.9;
}

.invoice-total strong{
    font-size:28px;
}

.invoice-actions{
    margin-top:24px;
    display:flex;
    gap:12px;
    flex-wrap:wrap;
}

.invoice-actions button,
.invoice-actions a{
    height:44px;
    padding:0 22px;
    border-radius:999px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:700;
    text-decoration:none;
}

.print-btn{
    border:0;
    background:#6f42c1;
    color:white;
    cursor:pointer;
}

.not-found{
    background:#fff;
    border-radius:24px;
    padding:40px;
    text-align:center;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

@media print{
    header,
    footer,
    .invoice-actions{
        display:none !important;
    }

    body{
        background:white !important;
    }

    .invoice-card{
        box-shadow:none;
        border:1px solid #ddd;
    }
}

@media(max-width:800px){
    .invoice-grid{
        grid-template-columns:1fr;
    }

    .invoice-head{
        flex-direction:column;
    }

    .invoice-logo{
        text-align:left;
    }

    .invoice-total,
    .breakdown-row{
        flex-direction:column;
        align-items:flex-start;
        gap:6px;
    }
}
</style>

<div class="invoice-page">

    <?php if(!$row): ?>

        <div class="not-found">

            <h1>Không tìm thấy hóa đơn</h1>

            <a
                href="<?= BASE_URL ?>/customer/my_bookings.php"
                class="btn secondary"
            >
                ← Quay lại
            </a>

        </div>

    <?php else: ?>

        <div class="invoice-card">

            <div class="invoice-head">

                <div class="invoice-title">
                    <h1>Hóa đơn dịch vụ</h1>
                    <p>Thông tin thanh toán lịch hẹn chăm sóc thú cưng</p>
                </div>

                <div class="invoice-logo">
                    🐾 PetSpa Pro

                    <div class="invoice-code">
                        <?= !empty($row['invoice_code']) ? e($row['invoice_code']) : 'Chưa có mã hóa đơn' ?>
                    </div>
                </div>

            </div>

            <div class="invoice-section">

                <div class="invoice-grid">

                    <div class="invoice-item">
                        <span class="invoice-label">Mã lịch</span>
                        <span class="invoice-value"><?= e($row['code']) ?></span>
                    </div>

                    <div class="invoice-item">
                        <span class="invoice-label">Trạng thái</span>
                        <span class="invoice-status">Đã thanh toán</span>
                    </div>

                    <div class="invoice-item">
                        <span class="invoice-label">Thú cưng</span>
                        <span class="invoice-value">
                            <?= e($row['pet_name']) ?>
                            -
                            <?= e($row['pet_weight']) ?> kg
                        </span>
                    </div>

                    <div class="invoice-item">
                        <span class="invoice-label">Phương thức thanh toán</span>
                        <span class="invoice-value">
                            <?= !empty($row['payment_method']) ? e($row['payment_method']) : 'Tiền mặt' ?>
                        </span>
                    </div>

                    <div class="invoice-item">
                        <span class="invoice-label">Ngày hẹn</span>
                        <span class="invoice-value">
                            <?= date('d/m/Y', strtotime($row['appointment_date'])) ?>
                        </span>
                    </div>

                    <div class="invoice-item">
                        <span class="invoice-label">Giờ hẹn</span>
                        <span class="invoice-value">
                            <?= e(substr($row['appointment_time'],0,5)) ?>
                        </span>
                    </div>

                    <div class="invoice-item" style="grid-column:1 / -1;">
                        <span class="invoice-label">Dịch vụ</span>
                        <span class="invoice-value"><?= e($row['service_name']) ?></span>
                    </div>

                </div>

            </div>

            <div class="invoice-section">

                <div class="invoice-breakdown">

                    <div class="breakdown-row">
                        <span>Giá dịch vụ</span>
                        <strong><?= money($basePrice) ?></strong>
                    </div>

                    <?php if($surcharge > 0): ?>

                        <div class="breakdown-row surcharge">
                            <span>Phụ thu thú cưng trên 10kg (20%)</span>
                            <strong>+ <?= money($surcharge) ?></strong>
                        </div>

                        <div class="surcharge-note">
                            Bé <?= e($row['pet_name']) ?> nặng <?= e($row['pet_weight']) ?> kg,
                            hệ thống áp dụng phụ thu 20% theo chính sách của PetSpa Pro.
                        </div>

                    <?php else: ?>

                        <div class="breakdown-row">
                            <span>Phụ thu</span>
                            <strong><?= money(0) ?></strong>
                        </div>

                    <?php endif; ?>

                </div>

                <div class="invoice-total">

                    <span>Tổng tiền thanh toán</span>

                    <strong>
                        <?= money($totalAmount) ?>
                    </strong>

                </div>

            </div>

            <div class="invoice-actions">

               
                <a
                    href="<?= BASE_URL ?>/customer/my_bookings.php"
                    class="btn secondary"
                >
                    ← Quay lại
                </a>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>