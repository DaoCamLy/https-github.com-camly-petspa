<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$uid = current_user()['id'];
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("
    SELECT
        r.*,
        b.code,
        p.name AS pet_name,
        s.name AS service_name,
        b.appointment_date,
        b.appointment_time
    FROM reviews r
    JOIN bookings b ON r.booking_id = b.id
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    WHERE r.id = ?
    AND r.user_id = ?
    LIMIT 1
");

$st->execute([$id, $uid]);
$r = $st->fetch();

include __DIR__.'/../includes/header.php';

?>

<style>
.review-detail-page{
    width:100%;
    max-width:900px;
    margin:0 auto;
}

.review-detail-card{
    background:#fff;
    border-radius:24px;
    padding:32px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.review-detail-card h1{
    margin:0 0 24px;
    font-size:32px;
    font-weight:800;
}

.info-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
    margin-bottom:24px;
}

.info-item{
    background:#f8f7ff;
    border-radius:16px;
    padding:14px 16px;
    line-height:1.5;
}

.info-label{
    display:block;
    color:#666;
    font-size:13px;
    margin-bottom:4px;
}

.info-value{
    font-weight:700;
    color:#222;
}

.review-section{
    border-top:1px solid #eee;
    padding-top:22px;
    margin-top:22px;
}

.review-section h3{
    margin:0 0 12px;
    font-size:20px;
}

.rating-line{
    display:inline-flex;
    align-items:center;
    gap:6px;
    background:#fff8db;
    color:#7a5c00;
    padding:8px 14px;
    border-radius:999px;
    font-weight:800;
    margin-bottom:14px;
}

.content-box{
    background:#fff;
    border:1px solid #eee;
    border-radius:18px;
    padding:18px;
    line-height:1.7;
    color:#333;
}

.admin-reply-box{
    background:#f8f7ff;
    border-radius:18px;
    padding:18px;
    line-height:1.7;
    color:#333;
}

.empty-reply{
    color:#999;
}

.back-link{
    display:inline-flex;
    margin-top:24px;
    color:#6f42c1;
    font-weight:700;
    text-decoration:none;
}

.back-link:hover{
    text-decoration:underline;
}

.not-found{
    text-align:center;
    padding:40px;
}

@media(max-width:900px){
    .review-detail-page{
        max-width:100%;
    }

    .review-detail-card{
        padding:24px;
    }

    .info-grid{
        grid-template-columns:1fr;
    }

    .review-detail-card h1{
        font-size:26px;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="review-detail-page">

    <div class="review-detail-card">

        <?php if(!$r): ?>

            <div class="not-found">
                <h1>Không tìm thấy đánh giá</h1>

                <a
                    href="<?= BASE_URL ?>/customer/reviews.php"
                    class="back-link"
                >
                    ← Quay lại danh sách đánh giá
                </a>
            </div>

        <?php else: ?>

            <h1>Chi tiết đánh giá</h1>

            <div class="info-grid">

                <div class="info-item">
                    <span class="info-label">Mã lịch</span>
                    <span class="info-value"><?= e($r['code']) ?></span>
                </div>

                <div class="info-item">
                    <span class="info-label">Pet</span>
                    <span class="info-value"><?= e($r['pet_name']) ?></span>
                </div>

                <div class="info-item">
                    <span class="info-label">Dịch vụ</span>
                    <span class="info-value"><?= e($r['service_name']) ?></span>
                </div>

                <div class="info-item">
                    <span class="info-label">Thời gian</span>
                    <span class="info-value">
                        <?= date('d/m/Y', strtotime($r['appointment_date'])) ?>
                        <?= e(substr($r['appointment_time'],0,5)) ?>
                    </span>
                </div>

            </div>

            <div class="review-section">

                <h3>Đánh giá của bạn</h3>

                <div class="rating-line">
                    <?= e($r['rating']) ?>/5 ⭐
                </div>

                <div class="content-box">
                    <?= nl2br(e($r['content'])) ?>
                </div>

            </div>

            <div class="review-section">

                <h3>Phản hồi từ Admin</h3>

                <div class="admin-reply-box">

                    <?php if(!empty($r['admin_reply'])): ?>

                        <?= nl2br(e($r['admin_reply'])) ?>

                    <?php else: ?>

                        <span class="empty-reply">
                            Admin chưa phản hồi đánh giá này.
                        </span>

                    <?php endif; ?>

                </div>

            </div>

            <a
                href="<?= BASE_URL ?>/customer/reviews.php"
                class="back-link"
            >
                ← Quay lại danh sách đánh giá
            </a>

        <?php endif; ?>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>