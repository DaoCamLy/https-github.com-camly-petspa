<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("
    SELECT
        r.*,
        u.full_name,
        p.name AS pet_name,
        s.name AS service_name,
        b.code AS booking_code,
        b.appointment_date,
        b.appointment_time
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    JOIN bookings b ON r.booking_id = b.id
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    WHERE r.id = ?
    LIMIT 1
");

$st->execute([$id]);
$review = $st->fetch();

if(!$review){
    flash('error','Không tìm thấy đánh giá');
    redirect('/admin/reviews.php');
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $reply = trim($_POST['admin_reply'] ?? '');

    if($reply === ''){

        flash('error','Vui lòng nhập nội dung phản hồi');

    }else{

        $pdo->prepare("
            UPDATE reviews
            SET admin_reply = ?
            WHERE id = ?
        ")->execute([
            $reply,
            $id
        ]);

        flash('success','Đã lưu phản hồi đánh giá');

        redirect('/admin/reviews.php');
    }
}

include __DIR__.'/../includes/header.php';

?>

<style>
.reply-page{
    max-width:850px;
}

.reply-card{
    background:#fff;
    border-radius:24px;
    padding:30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.reply-card h1{
    margin:0 0 22px;
    font-size:32px;
    font-weight:800;
}

.review-info{
    background:#f8f7ff;
    border-radius:18px;
    padding:18px;
    margin-bottom:22px;
    line-height:1.6;
}

.review-info strong{
    color:#333;
}

.review-content{
    background:#fff;
    border:1px solid #eee;
    border-radius:18px;
    padding:18px;
    margin-bottom:22px;
    line-height:1.6;
}

.rating{
    font-weight:800;
    color:#6f42c1;
    margin-bottom:8px;
}

.reply-form label{
    display:block;
    font-size:14px;
    font-weight:700;
    margin-bottom:8px;
}

.reply-form textarea{
    width:100%;
    min-height:150px;
    border:1px solid #e5e7eb;
    border-radius:16px;
    padding:14px;
    font-size:15px;
    line-height:1.6;
    resize:vertical;
    box-sizing:border-box;
}

.reply-actions{
    display:flex;
    gap:10px;
    margin-top:18px;
}

.reply-actions button,
.reply-actions a{
    height:44px;
    padding:0 22px;
    border-radius:999px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:700;
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="reply-page">

    <div class="reply-card">

        <h1><?= !empty($review['admin_reply']) ? 'Sửa phản hồi' : 'Phản hồi đánh giá' ?></h1>

        <div class="review-info">

            <strong>Khách hàng:</strong> <?= e($review['full_name']) ?><br>
            <strong>Pet:</strong> <?= e($review['pet_name']) ?><br>
            <strong>Dịch vụ:</strong> <?= e($review['service_name']) ?><br>
            <strong>Mã lịch:</strong> <?= e($review['booking_code']) ?><br>
            <strong>Thời gian:</strong>
            <?= date('d/m/Y', strtotime($review['appointment_date'])) ?>
            <?= e(substr($review['appointment_time'],0,5)) ?>

        </div>

        <div class="review-content">

            <div class="rating">
                <?= e($review['rating']) ?>/5 ⭐
            </div>

            <?= nl2br(e($review['content'])) ?>

        </div>

        <form method="post" class="reply-form">

            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

            <label>Nội dung phản hồi của admin</label>

            <textarea
                name="admin_reply"
                placeholder="Nhập phản hồi cho khách hàng..."
            ><?= e($review['admin_reply'] ?? '') ?></textarea>

            <div class="reply-actions">

                <button type="submit">
                    Lưu phản hồi
                </button>

                <a
                    href="<?= BASE_URL ?>/admin/reviews.php"
                    class="btn secondary"
                >
                    Quay lại
                </a>

            </div>

        </form>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>