<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$rows = $pdo->query("
    SELECT
        r.*,
        u.full_name,
        p.name AS pet_name,
        s.name AS service_name,
        b.code AS booking_code
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    JOIN bookings b ON r.booking_id = b.id
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    ORDER BY r.created_at DESC
")->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.review-card{
    background:#fff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
    overflow:hidden;
}

.review-card h1{
    margin:0 0 22px;
    font-size:32px;
    font-weight:800;
}

.review-table-wrap{
    width:100%;
    overflow-x:auto;
}

.review-table{
    width:100%;
    min-width:950px;
    border-collapse:separate;
    border-spacing:0;
    border-radius:18px;
    overflow:hidden;
}

.review-table th{
    background:#f4edff;
    color:#44256f;
    text-transform:uppercase;
    font-size:13px;
    padding:14px;
    text-align:left;
}

.review-table td{
    padding:16px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.review-table tr:last-child td{
    border-bottom:0;
}

.review-customer{
    font-weight:800;
    white-space:nowrap;
}

.review-service{
    max-width:260px;
    line-height:1.5;
}

.review-content{
    max-width:420px;
    line-height:1.55;
}

.review-rating{
    font-weight:800;
    color:#6f42c1;
    margin-bottom:8px;
}

.reply-box{
    max-width:260px;
    line-height:1.5;
    color:#444;
}

.reply-empty{
    color:#999;
}

.review-actions{
    display:flex;
    flex-direction:column;
    gap:8px;
    align-items:flex-start;
}

.action-link{
    color:#6f42c1;
    font-weight:700;
    text-decoration:none;
}

.action-link:hover{
    text-decoration:underline;
}

.empty-row{
    text-align:center;
    color:#777;
    padding:30px;
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="review-card">

    <h1>Quản lý đánh giá</h1>

    <div class="review-table-wrap">

        <table class="review-table">

            <tr>
                <th>Khách</th>
                <th>Pet / Dịch vụ</th>
                <th>Đánh giá</th>
                <th>Phản hồi admin</th>
                <th>Thao tác</th>
            </tr>

            <?php if(!$rows): ?>

                <tr>
                    <td colspan="5" class="empty-row">
                        Chưa có đánh giá nào.
                    </td>
                </tr>

            <?php endif; ?>

            <?php foreach($rows as $r): ?>

                <tr>

                    <td>
                        <div class="review-customer">
                            <?= e($r['full_name']) ?>
                        </div>
                    </td>

                    <td>
                        <div class="review-service">
                            <strong><?= e($r['pet_name']) ?></strong><br>
                            <?= e($r['service_name']) ?><br>
                            <small><?= e($r['booking_code']) ?></small>
                        </div>
                    </td>

                    <td>
                        <div class="review-content">
                            <div class="review-rating">
                                <?= e($r['rating']) ?>/5 ⭐
                            </div>

                            <?= nl2br(e($r['content'])) ?>
                        </div>
                    </td>

                    <td>
                        <div class="reply-box">
                            <?php if(!empty($r['admin_reply'])): ?>
                                <?= nl2br(e($r['admin_reply'])) ?>
                            <?php else: ?>
                                <span class="reply-empty">Chưa phản hồi</span>
                            <?php endif; ?>
                        </div>
                    </td>

                    <td>
                        <div class="review-actions">

                            <a
                                href="<?= BASE_URL ?>/admin/review_reply.php?id=<?= $r['id'] ?>"
                                class="action-link"
                            >
                                <?= !empty($r['admin_reply']) ? 'Sửa phản hồi' : 'Phản hồi' ?>
                            </a>

                        </div>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>