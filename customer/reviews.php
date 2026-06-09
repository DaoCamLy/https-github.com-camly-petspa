<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$user = current_user();

$st = $pdo->prepare("
    SELECT
        b.id,
        b.code,
        p.name AS pet_name,
        s.name AS service_name,
        b.appointment_date,
        b.appointment_time,
        r.id AS review_id,
        r.rating,
        r.content,
        r.admin_reply
    FROM bookings b
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    LEFT JOIN reviews r ON r.booking_id = b.id
    WHERE b.user_id = ?
    AND b.status = 'completed'
    ORDER BY b.id DESC
");

$st->execute([$user['id']]);
$rows = $st->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.review-card{
    background:#fff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.review-card h1{
    margin:0 0 22px;
    font-size:32px;
    font-weight:800;
}

.review-table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:18px;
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
    padding:15px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.review-table tr:last-child td{
    border-bottom:0;
}

.review-service{
    max-width:320px;
    line-height:1.5;
}

.review-time{
    line-height:1.5;
}

.status-pending,
.status-reviewed{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:110px;
    height:34px;
    border-radius:999px;
    font-size:13px;
    font-weight:700;
}

.status-pending{
    background:#fff3cd;
    color:#856404;
}

.status-reviewed{
    background:#d4edda;
    color:#155724;
}

.review-actions{
    display:flex;
    flex-direction:column;
    gap:8px;
    align-items:flex-start;
}

.review-link{
    color:#6f42c1;
    font-weight:700;
    text-decoration:none;
    font-size:15px;
}

.review-link:hover{
    text-decoration:underline;
}

.btn-review{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:105px;
    height:38px;
    padding:0 16px;
    border-radius:999px;
    background:#6f42c1;
    color:white;
    font-weight:700;
    text-decoration:none;
    font-size:14px;
}

.btn-review:hover{
    color:white;
    opacity:.92;
}

.empty-row{
    text-align:center;
    color:#777;
    padding:30px;
}

@media(max-width:900px){
    .review-table{
        display:block;
        overflow-x:auto;
        white-space:nowrap;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="review-card">

    <h1>Đánh giá dịch vụ</h1>

    <table class="review-table">

        <tr>
            <th>Mã lịch</th>
            <th>Pet</th>
            <th>Dịch vụ</th>
            <th>Thời gian</th>
            <th>Trạng thái</th>
            <th>Thao tác</th>
        </tr>

        <?php if(empty($rows)): ?>

            <tr>
                <td colspan="6" class="empty-row">
                    Không có lịch nào đủ điều kiện đánh giá.
                </td>
            </tr>

        <?php endif; ?>

        <?php foreach($rows as $r): ?>

            <tr>

                <td><?= e($r['code']) ?></td>

                <td><?= e($r['pet_name']) ?></td>

                <td>
                    <div class="review-service">
                        <?= e($r['service_name']) ?>
                    </div>
                </td>

                <td>
                    <div class="review-time">
                        <?= date('d/m/Y', strtotime($r['appointment_date'])) ?>
                        <br>
                        <?= e(substr($r['appointment_time'],0,5)) ?>
                    </div>
                </td>

                <td>
                    <?php if($r['review_id']): ?>

                        <span class="status-reviewed">
                            Đã đánh giá
                        </span>

                    <?php else: ?>

                        <span class="status-pending">
                            Chưa đánh giá
                        </span>

                    <?php endif; ?>
                </td>

                <td>
                    <div class="review-actions">

                        <?php if($r['review_id']): ?>

                            <a
                                class="review-link"
                                href="<?= BASE_URL ?>/customer/review_detail.php?id=<?= $r['review_id'] ?>"
                            >
                                Xem đánh giá
                            </a>

                        <?php else: ?>

                            <a
                                class="btn-review"
                                href="<?= BASE_URL ?>/customer/review_form.php?booking_id=<?= $r['id'] ?>"
                            >
                                Đánh giá
                            </a>

                        <?php endif; ?>

                    </div>
                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>