<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../mail/mailer.php';

require_admin();

function status_text($s){
    return match($s){
        'pending' => 'Chờ duyệt',
        'confirmed' => 'Đã xác nhận',
        'in_progress' => 'Đang thực hiện',
        'completed' => 'Hoàn thành',
        'rejected' => 'Từ chối',
        'customer_cancelled' => 'Khách đã hủy',
        default => 'Chờ duyệt'
    };
}

function status_class($s){
    return match($s){
        'pending' => 'badge-warning',
        'confirmed' => 'badge-primary',
        'in_progress' => 'badge-info',
        'completed' => 'badge-success',
        'rejected' => 'badge-danger',
        'customer_cancelled' => 'badge-danger',
        default => 'badge-warning'
    };
}

/* CHUYỂN TRẠNG THÁI */
if(isset($_GET['next'])){

    $id = (int)$_GET['next'];

    $st = $pdo->prepare("
        SELECT status
        FROM bookings
        WHERE id = ?
        LIMIT 1
    ");

    $st->execute([$id]);
    $booking = $st->fetch();

    if($booking){

        $status = $booking['status'] ?: 'pending';

        switch($status){
            case 'pending':
                $newStatus = 'confirmed';
                break;
            case 'confirmed':
                $newStatus = 'in_progress';
                break;
            case 'in_progress':
                $newStatus = 'completed';
                break;
            default:
                $newStatus = $status;
        }

        $pdo->prepare("
            UPDATE bookings
            SET status = ?
            WHERE id = ?
        ")->execute([$newStatus, $id]);

        flash('success','Đã cập nhật trạng thái lịch hẹn.');
    }

    redirect('/admin/bookings.php');
}

/* THANH TOÁN */
if(isset($_GET['pay'])){

    $id = (int)$_GET['pay'];

    $st = $pdo->prepare("
        SELECT *
        FROM bookings
        WHERE id = ?
        LIMIT 1
    ");

    $st->execute([$id]);
    $booking = $st->fetch();

    if(!$booking){

        flash('error','Không tìm thấy lịch hẹn.');

    }elseif($booking['status'] !== 'completed'){

        flash('error','Chỉ được thanh toán khi lịch đã hoàn thành.');

    }else{

        $check = $pdo->prepare("
            SELECT id
            FROM invoices
            WHERE booking_id = ?
            LIMIT 1
        ");

        $check->execute([$id]);

        if(!$check->fetch()){

            $invoiceCode = 'HD'.date('YmdHis').$id;

            $pdo->prepare("
                INSERT INTO invoices(
                    invoice_code,
                    booking_id,
                    final_amount,
                    payment_method,
                    created_at
                )
                VALUES(?, ?, ?, 'cash', NOW())
            ")->execute([
                $invoiceCode,
                $id,
                $booking['total_price']
            ]);
        }

        flash('success','Đã thanh toán và tạo hóa đơn.');
    }

    redirect('/admin/bookings.php');
}

/* HỦY THANH TOÁN */
if(isset($_GET['unpay'])){

    $id = (int)$_GET['unpay'];

    $pdo->prepare("
        DELETE FROM invoices
        WHERE booking_id = ?
    ")->execute([$id]);

    flash('success','Đã chuyển về chưa thanh toán.');

    redirect('/admin/bookings.php');
}

/* LƯU TRỮ */
if(isset($_GET['archive'])){

    $id = (int)$_GET['archive'];

    $check = $pdo->prepare("
        SELECT
            b.status,
            i.id AS invoice_id
        FROM bookings b
        LEFT JOIN invoices i ON i.booking_id = b.id
        WHERE b.id = ?
        LIMIT 1
    ");

    $check->execute([$id]);
    $booking = $check->fetch();

    if(!$booking){

        flash('error','Không tìm thấy lịch hẹn.');

    }elseif($booking['status'] === 'completed' && empty($booking['invoice_id'])){

        flash('error','Lịch hoàn thành phải thanh toán trước khi lưu trữ.');

    }elseif(
        $booking['status'] === 'completed'
        || $booking['status'] === 'rejected'
        || $booking['status'] === 'customer_cancelled'
    ){

        $pdo->prepare("
            UPDATE bookings
            SET archived = 1
            WHERE id = ?
        ")->execute([$id]);

        flash('success','Đã lưu trữ lịch hẹn.');

    }else{

        flash('error','Chỉ lưu trữ lịch đã hoàn thành, từ chối hoặc khách đã hủy.');
    }

    redirect('/admin/bookings.php');
}

/* KHÔI PHỤC */
if(isset($_GET['unarchive'])){

    $id = (int)$_GET['unarchive'];

    $pdo->prepare("
        UPDATE bookings
        SET archived = 0
        WHERE id = ?
    ")->execute([$id]);

    flash('success','Đã khôi phục lịch hẹn.');

    redirect('/admin/bookings.php?archived=1');
}

/* TỪ CHỐI */
if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $reason = trim($_POST['reject_reason'] ?? '');

    if($reason === ''){

        flash('error','Vui lòng nhập lý do từ chối.');

    }else{

        $st = $pdo->prepare("
            SELECT
                b.*,
                u.full_name,
                u.email,
                p.name AS pet_name,
                s.name AS service_name
            FROM bookings b
            JOIN users u ON b.user_id = u.id
            JOIN pets p ON b.pet_id = p.id
            JOIN services s ON b.service_id = s.id
            WHERE b.id = ?
            LIMIT 1
        ");

        $st->execute([$id]);
        $booking = $st->fetch();

        if($booking){

            $pdo->prepare("
                UPDATE bookings
                SET status = 'rejected',
                    reject_reason = ?
                WHERE id = ?
            ")->execute([$reason, $id]);

            $subject = 'Thông báo từ chối lịch hẹn - PetSpa Pro';

            $body = "
                <h2>PetSpa Pro</h2>
                <p>Xin chào <b>".e($booking['full_name'])."</b>,</p>
                <p>Lịch hẹn của bạn đã bị từ chối.</p>
                <ul>
                    <li><b>Mã lịch:</b> ".e($booking['code'])."</li>
                    <li><b>Pet:</b> ".e($booking['pet_name'])."</li>
                    <li><b>Dịch vụ:</b> ".e($booking['service_name'])."</li>
                    <li><b>Thời gian:</b> ".date('d/m/Y', strtotime($booking['appointment_date']))." ".e(substr($booking['appointment_time'],0,5))."</li>
                    <li><b>Lý do:</b> ".e($reason)."</li>
                </ul>
                <p>Vui lòng đặt lịch khác hoặc liên hệ PetSpa Pro để được hỗ trợ.</p>
            ";

            if(function_exists('sendBookingEmail')){
                sendBookingEmail($booking['email'], $subject, $body);
            }

            flash('success','Đã từ chối lịch hẹn và gửi email cho khách.');
        }
    }

    redirect('/admin/bookings.php');
}

$showArchived = isset($_GET['archived']) && $_GET['archived'] == 1;
$archivedValue = $showArchived ? 1 : 0;

$st = $pdo->prepare("
    SELECT
        b.*,
        u.full_name,
        u.email,
        p.name AS pet_name,
        p.weight,
        s.name AS service_name,
        i.id AS invoice_id
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    LEFT JOIN invoices i ON i.booking_id = b.id
    WHERE b.archived = ?
    ORDER BY b.appointment_date DESC, b.appointment_time DESC
");

$st->execute([$archivedValue]);
$rows = $st->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.booking-admin-card{
    background:#fff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
    overflow:hidden;
}

.booking-admin-head{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    margin-bottom:22px;
}

.booking-admin-head h1{
    margin:0;
    font-size:32px;
    font-weight:800;
}

.booking-admin-table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:18px;
}

.booking-admin-table th{
    background:#f4edff;
    color:#44256f;
    text-transform:uppercase;
    font-size:13px;
    padding:14px;
    text-align:left;
}

.booking-admin-table td{
    padding:16px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.booking-admin-table tr:last-child td{
    border-bottom:0;
}

.booking-code{
    font-weight:700;
    white-space:nowrap;
}

.booking-customer{
    min-width:150px;
    line-height:1.5;
}

.booking-service{
    width:260px;
    max-width:260px;
    line-height:1.5;
}

.booking-time,
.booking-money{
    white-space:nowrap;
}

.admin-badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:128px;
    height:36px;
    border-radius:999px;
    padding:0 14px;
    font-size:13px;
    font-weight:700;
    text-decoration:none;
    color:white;
}

.reject-form{
    margin-top:10px;
    display:flex;
    gap:8px;
    align-items:center;
}

.reject-form input{
    width:150px;
    height:36px;
    padding:0 10px;
    border:1px solid #e5e7eb;
    border-radius:10px;
    font-size:13px;
}

.reject-form button{
    height:36px;
    padding:0 12px;
    border-radius:10px;
    font-size:13px;
}

.reject-reason{
    display:block;
    margin-top:8px;
    color:red;
    font-size:13px;
}

.booking-actions{
    display:flex;
    flex-direction:column;
    gap:8px;
    align-items:flex-start;
}

.action-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:86px;
    height:36px;
    padding:0 14px;
    border-radius:999px;
    background:#6f42c1;
    color:white;
    font-size:13px;
    font-weight:700;
    text-decoration:none;
}

.action-btn.secondary{
    background:#f4edff;
    color:#6f42c1;
}

.empty-row{
    text-align:center;
    padding:30px;
    color:#777;
}
.table-scroll{
    width:100%;
    overflow-x:auto;
}

.booking-admin-table{
    min-width:1100px;
}

@media(max-width:1100px){
    .booking-admin-table{
        display:block;
        overflow-x:auto;
        white-space:nowrap;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="booking-admin-card">

    <div class="booking-admin-head">

        <h1><?= $showArchived ? 'Lịch đã lưu trữ' : 'Quản lý lịch hẹn' ?></h1>

        <?php if($showArchived): ?>

            <a class="btn secondary" href="<?= BASE_URL ?>/admin/bookings.php">
                ← Quay lại lịch đang xử lý
            </a>

        <?php else: ?>

            <a class="btn secondary" href="<?= BASE_URL ?>/admin/bookings.php?archived=1">
                Xem lịch đã lưu trữ
            </a>

        <?php endif; ?>

    </div>

   <div class="table-scroll">

<table class="booking-admin-table">

        <tr>
            <th>Mã</th>
            <th>Khách / Pet</th>
            <th>Dịch vụ</th>
            <th>Thời gian</th>
            <th>Tiền</th>
            <th>Trạng thái</th>
            <th>Thanh toán</th>
            <th>Thao tác</th>
        </tr>

        <?php if(!$rows): ?>

            <tr>
                <td colspan="8" class="empty-row">
                    Không có lịch hẹn nào.
                </td>
            </tr>

        <?php endif; ?>

        <?php foreach($rows as $r): ?>

            <?php
                $status = $r['status'] ?: 'pending';
                $isPaid = !empty($r['invoice_id']);
                $canNext = in_array($status, ['pending','confirmed','in_progress']);
            ?>

            <tr>

                <td class="booking-code">
                    <?= e($r['code']) ?>
                </td>

                <td class="booking-customer">
                    <strong><?= e($r['full_name']) ?></strong><br>
                    <?= e($r['pet_name']) ?> (<?= e($r['weight']) ?>kg)
                </td>

                <td>
                    <div class="booking-service">
                        <?= e($r['service_name']) ?>
                    </div>
                </td>

                <td class="booking-time">
                    <?= date('d/m/Y', strtotime($r['appointment_date'])) ?><br>
                    <?= e(substr($r['appointment_time'],0,5)) ?>
                </td>

                <td class="booking-money">
                    <?= money($r['total_price']) ?>
                </td>

                <td>

                    <?php if($canNext && !$showArchived): ?>

                        <a
                            href="<?= BASE_URL ?>/admin/bookings.php?next=<?= $r['id'] ?>"
                            class="badge <?= status_class($status) ?> admin-badge"
                        >
                            <?= status_text($status) ?> →
                        </a>

                    <?php else: ?>

                        <span class="badge <?= status_class($status) ?> admin-badge">
                            <?= status_text($status) ?>
                        </span>

                    <?php endif; ?>

                    <?php if(
                        !$showArchived
                        && $status !== 'completed'
                        && $status !== 'rejected'
                        && $status !== 'customer_cancelled'
                    ): ?>

                        <form method="post" class="reject-form">

                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">

                            <input
                                name="reject_reason"
                                placeholder="Lý do từ chối"
                            >

                            <button type="submit" class="btn danger">
                                Từ chối
                            </button>

                        </form>

                    <?php endif; ?>

                    <?php if($status === 'rejected' && !empty($r['reject_reason'])): ?>

                        <span class="reject-reason">
                            Lý do: <?= e($r['reject_reason']) ?>
                        </span>

                    <?php endif; ?>

                </td>

                <td>

                    <?php if($status === 'completed' && !$showArchived): ?>

                        <?php if($isPaid): ?>

                            <a
                                href="<?= BASE_URL ?>/admin/bookings.php?unpay=<?= $r['id'] ?>"
                                class="badge badge-success admin-badge"
                            >
                                Đã thanh toán
                            </a>

                        <?php else: ?>

                            <a
                                href="<?= BASE_URL ?>/admin/bookings.php?pay=<?= $r['id'] ?>"
                                class="badge badge-warning admin-badge"
                            >
                                Chưa thanh toán
                            </a>

                        <?php endif; ?>

                    <?php else: ?>

                        <?php if($isPaid): ?>

                            <span class="badge badge-success admin-badge">
                                Đã thanh toán
                            </span>

                        <?php else: ?>

                            <span class="badge badge-warning admin-badge">
                                Chưa thanh toán
                            </span>

                        <?php endif; ?>

                    <?php endif; ?>

                </td>

                <td>

                    <div class="booking-actions">

                        <?php if($showArchived): ?>

                            <a
                                href="<?= BASE_URL ?>/admin/bookings.php?unarchive=<?= $r['id'] ?>"
                                class="action-btn"
                            >
                                Khôi phục
                            </a>

                            <a
                                href="<?= BASE_URL ?>/admin/test_reminder.php?id=<?= $r['id'] ?>"
                                class="action-btn secondary"
                                target="_blank"
                            >
                                        Test Email
                            </a>

                        <?php else: ?>

                            <?php if(
                                ($status === 'completed' && $isPaid)
                                || $status === 'rejected'
                                || $status === 'customer_cancelled'
                            ): ?>

                                <a
                                    href="<?= BASE_URL ?>/admin/bookings.php?archive=<?= $r['id'] ?>"
                                    class="action-btn"
                                >
                                    Lưu trữ
                                </a>

                            <?php else: ?>

                                <span style="color:#999;">—</span>

                            <?php endif; ?>

                        <?php endif; ?>

                    </div>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</div>

</table>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>