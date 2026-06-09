<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$uid = current_user()['id'];
$id = (int)($_GET['booking_id'] ?? 0);

$st = $pdo->prepare("
    SELECT
        b.*,
        p.name AS pet_name,
        s.name AS service_name,
        r.id AS review_id
    FROM bookings b
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    LEFT JOIN reviews r ON r.booking_id = b.id
    WHERE b.id = ?
    AND b.user_id = ?
    AND b.status = 'completed'
    LIMIT 1
");

$st->execute([$id, $uid]);
$booking = $st->fetch();

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    if(!$booking){

        flash('error','Không tìm thấy lịch đủ điều kiện đánh giá');
        redirect('/customer/reviews.php');

    }elseif(!empty($booking['review_id'])){

        flash('error','Lịch này đã được đánh giá');
        redirect('/customer/reviews.php');

    }else{

        $rating = (int)($_POST['rating'] ?? 5);
        $content = trim($_POST['content'] ?? '');

        if($rating < 1 || $rating > 5){

            flash('error','Số sao không hợp lệ');

        }elseif($content === ''){

            flash('error','Vui lòng nhập nhận xét');

        }else{

            $pdo->prepare("
                INSERT INTO reviews(
                    booking_id,
                    user_id,
                    rating,
                    content
                )
                VALUES(?,?,?,?)
            ")->execute([
                $id,
                $uid,
                $rating,
                $content
            ]);

            flash('success','Đã gửi đánh giá');

            redirect('/customer/reviews.php');
        }
    }
}

include __DIR__.'/../includes/header.php';

?>

<style>
.review-page{
    max-width:820px;
    margin:0 auto;
}

.review-card{
    background:#fff;
    border-radius:24px;
    padding:30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.review-head{
    margin-bottom:22px;
}

.review-head h1{
    margin:0;
    font-size:32px;
    font-weight:800;
}

.review-head p{
    margin:8px 0 0;
    color:#666;
    line-height:1.5;
}

.review-info{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
    margin-bottom:24px;
}

.info-item{
    background:#f8f7ff;
    border-radius:16px;
    padding:14px 16px;
}

.info-label{
    display:block;
    color:#666;
    font-size:13px;
    margin-bottom:5px;
}

.info-value{
    color:#222;
    font-weight:800;
    line-height:1.5;
}

.review-form label{
    display:block;
    font-size:14px;
    font-weight:800;
    color:#444;
    margin:14px 0 7px;
}

.review-form select,
.review-form textarea{
    width:100%;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:12px 14px;
    box-sizing:border-box;
    font-size:14px;
    background:#fff;
}

.review-form select{
    height:48px;
}

.review-form textarea{
    min-height:140px;
    resize:vertical;
    line-height:1.6;
}

.review-form select:focus,
.review-form textarea:focus{
    outline:none;
    border-color:#6f42c1;
    box-shadow:0 0 0 3px rgba(111,66,193,.12);
}

.review-actions{
    margin-top:20px;
    display:flex;
    gap:12px;
    flex-wrap:wrap;
}

.review-actions button,
.review-actions a{
    height:44px;
    padding:0 22px;
    border-radius:999px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    font-weight:800;
    text-decoration:none;
}

.review-actions button{
    border:0;
    background:#6f42c1;
    color:white;
    cursor:pointer;
}

.not-found{
    background:#fff;
    border-radius:24px;
    padding:34px;
    text-align:center;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

@media(max-width:800px){
    .review-info{
        grid-template-columns:1fr;
    }

    .review-card{
        padding:24px;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="review-page">

    <?php if(!$booking): ?>

        <div class="not-found">

            <h1>Không tìm thấy lịch đánh giá</h1>

            <p>
                Chỉ những lịch đã hoàn thành mới có thể đánh giá.
            </p>

            <br>

            <a
                href="<?= BASE_URL ?>/customer/reviews.php"
                class="btn secondary"
            >
                ← Quay lại
            </a>

        </div>

    <?php elseif(!empty($booking['review_id'])): ?>

        <div class="not-found">

            <h1>Lịch này đã được đánh giá</h1>

            <p>
                Bạn chỉ có thể gửi đánh giá một lần cho mỗi lịch hẹn.
            </p>

            <br>

            <a
                href="<?= BASE_URL ?>/customer/reviews.php"
                class="btn secondary"
            >
                ← Quay lại
            </a>

        </div>

    <?php else: ?>

        <div class="review-card">

            <div class="review-head">
                <h1>Đánh giá dịch vụ</h1>
                
            </div>

            <div class="review-info">

                <div class="info-item">
                    <span class="info-label">Mã lịch</span>
                    <span class="info-value"><?= e($booking['code']) ?></span>
                </div>

                <div class="info-item">
                    <span class="info-label">Thú cưng</span>
                    <span class="info-value"><?= e($booking['pet_name']) ?></span>
                </div>

                <div class="info-item" style="grid-column:1 / -1;">
                    <span class="info-label">Dịch vụ</span>
                    <span class="info-value"><?= e($booking['service_name']) ?></span>
                </div>

                <div class="info-item">
                    <span class="info-label">Thời gian</span>
                    <span class="info-value">
                        <?= date('d/m/Y', strtotime($booking['appointment_date'])) ?>
                        lúc
                        <?= e(substr($booking['appointment_time'],0,5)) ?>
                    </span>
                </div>

                <div class="info-item">
                    <span class="info-label">Tổng tiền</span>
                    <span class="info-value"><?= money($booking['total_price']) ?></span>
                </div>

            </div>

            <form method="post" class="review-form">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= csrf_token() ?>"
                >

                <label>Số sao đánh giá</label>

                <select name="rating" required>
                    <option value="5">⭐⭐⭐⭐⭐ - Rất hài lòng</option>
                    <option value="4">⭐⭐⭐⭐ - Hài lòng</option>
                    <option value="3">⭐⭐⭐ - Bình thường</option>
                    <option value="2">⭐⭐ - Chưa hài lòng</option>
                    <option value="1">⭐ - Không hài lòng</option>
                </select>

                <label>Nhận xét</label>

                <textarea
                    name="content"
                    required
                    placeholder=""
                ></textarea>

                <div class="review-actions">

                    <button type="submit">
                        Gửi đánh giá
                    </button>

                    <a
                        href="<?= BASE_URL ?>/customer/reviews.php"
                        class="btn secondary"
                    >
                        Quay lại
                    </a>

                </div>

            </form>

        </div>

    <?php endif; ?>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>