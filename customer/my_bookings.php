<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../mail/mailer.php';

require_login();

$uid = current_user()['id'];

function customer_status_text($status){
    return match($status){
        'pending' => 'Chờ duyệt',
        'confirmed' => 'Đã xác nhận',
        'in_progress' => 'Đang thực hiện',
        'completed' => 'Hoàn thành',
        'rejected' => 'Từ chối',
        'customer_cancelled' => 'Đã hủy',
        default => 'Chờ duyệt'
    };
}

function customer_status_class($status){
    return match($status){
        'pending' => 'badge-warning',
        'confirmed' => 'badge-primary',
        'in_progress' => 'badge-info',
        'completed' => 'badge-success',
        'rejected' => 'badge-danger',
        'customer_cancelled' => 'badge-danger',
        default => 'badge-warning'
    };
}

/* HỦY LỊCH */
if(isset($_GET['cancel'])){

    $id = (int)$_GET['cancel'];

    $st = $pdo->prepare("
    SELECT
        b.*,
        p.name AS pet_name,
        s.name AS service_name
    FROM bookings b
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    WHERE b.id = ?
    AND b.user_id = ?
    LIMIT 1
");

    $st->execute([$id, $uid]);
    $booking = $st->fetch();

    if(!$booking){

        flash('error','Lịch đặt không tồn tại');

    }else{

        $status = $booking['status'] ?: 'pending';

        $appointmentTime = strtotime(
            $booking['appointment_date'].' '.$booking['appointment_time']
        );

        if(!in_array($status, ['pending','confirmed'])){

            flash('error','Chỉ được hủy khi lịch đang chờ duyệt hoặc đã xác nhận');

        }elseif(($appointmentTime - time()) < 7200){

            flash('error','Bạn chỉ được hủy lịch trước giờ hẹn tối thiểu 2 tiếng');

        }else{

            $pdo->prepare("
                UPDATE bookings
                SET status = 'customer_cancelled'
                WHERE id = ?
                AND user_id = ?
            ")->execute([$id, $uid]);

            $template = getEmailTemplate(
    $pdo,
    'booking_cancel'
);

if($template){

    $data = [

        'BOOKING_CODE' => $booking['code'],

        'TEN_KHACH' => current_user()['full_name'],

        'TEN_PET' => $booking['pet_name'] ?? '',

        'DICH_VU' => $booking['service_name'],

        'THOI_GIAN' =>
            date(
                'd/m/Y',
                strtotime($booking['appointment_date'])
            )
            .' lúc '.
            substr(
                $booking['appointment_time'],
                0,
                5
            )

    ];

    $subject = renderEmailTemplate(
        $template['subject'],
        $data
    );

    $bodyContent = renderEmailTemplate(
        $template['body'],
        $data
    );

    $body = "
        <div style='font-family:Arial;line-height:1.8'>
            <h2 style='color:#6f42c1'>
                🐾 PetSpa Pro
            </h2>

            ".$bodyContent."
        </div>
    ";

}else{

    $subject = 'Thông báo hủy lịch - PetSpa Pro';

    $body = "
        <p>Lịch hẹn của bạn đã được hủy.</p>
    ";
}

            if(function_exists('sendBookingEmail')){
                sendBookingEmail(current_user()['email'], $subject, $body);
            }

            flash('success','Hủy lịch thành công');
        }
    }

    redirect('/customer/my_bookings.php');
}

/* LƯU TRỮ LỊCH */
if(isset($_GET['archive'])){

    $id = (int)$_GET['archive'];

    $st = $pdo->prepare("
        SELECT id
        FROM bookings
        WHERE id = ?
        AND user_id = ?
        AND status IN ('rejected','customer_cancelled','completed')
        LIMIT 1
    ");

    $st->execute([$id, $uid]);

    if($st->fetch()){

        $pdo->prepare("
            UPDATE bookings
            SET archived = 1
            WHERE id = ?
            AND user_id = ?
        ")->execute([$id, $uid]);

        flash('success','Đã lưu trữ lịch');
    }

    redirect('/customer/my_bookings.php');
}

/* DANH SÁCH LỊCH */
$st = $pdo->prepare("
    SELECT
        b.*,
        p.name AS pet_name,
        s.name AS service_name,
        i.id AS invoice_id
    FROM bookings b
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    LEFT JOIN invoices i ON i.booking_id = b.id
    WHERE b.user_id = ?
    AND (b.archived IS NULL OR b.archived = 0)
    ORDER BY b.id DESC
");

$st->execute([$uid]);
$rows = $st->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.booking-card{
    background:#fff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.booking-card h1{
    margin:0 0 22px;
    font-size:34px;
    font-weight:800;
}

.booking-table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:18px;
}

.booking-table th{
    background:#f4edff;
    color:#44256f;
    text-transform:uppercase;
    font-size:13px;
    padding:14px;
    text-align:left;
}

.booking-table td{
    padding:16px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.booking-table tr:last-child td{
    border-bottom:0;
}

.booking-service{
    max-width:270px;
    line-height:1.5;
}

.booking-actions{
    display:flex;
    flex-direction:column;
    gap:8px;
    align-items:flex-start;
}

.action-link{
    font-weight:700;
    color:#6f42c1;
    text-decoration:none;
    font-size:15px;
}

.action-link:hover{
    text-decoration:underline;
}

.action-link.danger{
    color:#e53935;
}

.action-link.muted{
    color:#555;
}

.reject-reason{
    display:block;
    margin-top:10px;
    color:red;
    font-size:13px;
}

.empty-row{
    text-align:center;
    color:#777;
    padding:30px;
}

.badge-info{
    background:#0ea5e9;
    color:white;
}

@media(max-width:900px){
    .booking-table{
        display:block;
        overflow-x:auto;
        white-space:nowrap;
    }
}
</style>

<div class="layout">

    <?php include __DIR__.'/_nav.php'; ?>

    <div class="booking-card">

        <h1>Lịch đã đặt</h1>

        <table class="booking-table">

            <tr>
                <th>Mã</th>
                <th>Pet</th>
                <th>Dịch vụ</th>
                <th>Thời gian</th>
                <th>Tiền</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>

            <?php if(!$rows): ?>

                <tr>
                    <td colspan="7" class="empty-row">
                        Bạn chưa có lịch đặt nào.
                    </td>
                </tr>

            <?php endif; ?>

            <?php foreach($rows as $r): ?>

                <?php
                    $status = $r['status'] ?: 'pending';

                    $appointmentTime = strtotime(
                        $r['appointment_date'].' '.$r['appointment_time']
                    );

                    $canCancel = (
                        in_array($status, ['pending','confirmed'])
                        && ($appointmentTime - time() >= 7200)
                    );
                ?>

                <tr>

                    <td><?= e($r['code']) ?></td>

                    <td><?= e($r['pet_name']) ?></td>

                    <td>
                        <div class="booking-service">
                            <?= e($r['service_name']) ?>
                        </div>
                    </td>

                    <td>
                        <?= date('d/m/Y', strtotime($r['appointment_date'])) ?><br>
                        <?= e(substr($r['appointment_time'],0,5)) ?>
                    </td>

                    <td><?= money($r['total_price']) ?></td>

                    <td>
                        <span class="badge <?= customer_status_class($status) ?>">
                            <?= customer_status_text($status) ?>
                        </span>

                        <?php if($status === 'rejected' && !empty($r['reject_reason'])): ?>
                            <span class="reject-reason">
                                Lý do: <?= e($r['reject_reason']) ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td>

                        <div class="booking-actions">

                            <?php if($canCancel): ?>

                                <a
                                    href="?cancel=<?= $r['id'] ?>"
                                    class="action-link danger"
                                    onclick="return appConfirm
                                        ? appConfirm('Bạn chỉ được hủy lịch trước giờ hẹn tối thiểu 2 tiếng. Bạn chắc chắn muốn hủy?', this.href)
                                        : confirm('Bạn chỉ được hủy lịch trước giờ hẹn tối thiểu 2 tiếng. Bạn chắc chắn muốn hủy?')"
                                >
                                    Hủy lịch
                                </a>

                            <?php endif; ?>

                            <?php if($status === 'completed'): ?>

                                <?php if(!empty($r['invoice_id'])): ?>

                                    <a
                                        href="<?= BASE_URL ?>/customer/invoice.php?id=<?= $r['id'] ?>"
                                        class="action-link"
                                    >
                                        Xem hóa đơn
                                    </a>

                                <?php else: ?>

                                    <a
                                        href="<?= BASE_URL ?>/customer/booking_detail.php?id=<?= $r['id'] ?>"
                                        class="action-link"
                                    >
                                        Chi tiết lịch
                                    </a>

                                <?php endif; ?>

                                <a
                                    href="?archive=<?= $r['id'] ?>"
                                    class="action-link muted"
                                    onclick="return appConfirm
                                        ? appConfirm('Lưu lịch này vào kho lưu trữ?', this.href)
                                        : confirm('Lưu lịch này vào kho lưu trữ?')"
                                >
                                    Lưu trữ
                                </a>

                            <?php elseif($status === 'rejected'): ?>

                                <a
                                    href="<?= BASE_URL ?>/customer/booking_detail.php?id=<?= $r['id'] ?>"
                                    class="action-link"
                                >
                                    Chi tiết lịch bị từ chối
                                </a>

                                <a
                                    href="?archive=<?= $r['id'] ?>"
                                    class="action-link muted"
                                    onclick="return appConfirm
                                        ? appConfirm('Lưu trữ lịch này?', this.href)
                                        : confirm('Lưu trữ lịch này?')"
                                >
                                    Lưu trữ
                                </a>

                            <?php elseif($status === 'customer_cancelled'): ?>

                                <a
                                    href="<?= BASE_URL ?>/customer/booking_detail.php?id=<?= $r['id'] ?>"
                                    class="action-link"
                                >
                                    Chi tiết lịch hủy
                                </a>

                                <a
                                    href="?archive=<?= $r['id'] ?>"
                                    class="action-link muted"
                                    onclick="return appConfirm
                                        ? appConfirm('Lưu trữ lịch này?', this.href)
                                        : confirm('Lưu trữ lịch này?')"
                                >
                                    Lưu trữ
                                </a>

                            <?php else: ?>

                                <a
                                    href="<?= BASE_URL ?>/customer/booking_detail.php?id=<?= $r['id'] ?>"
                                    class="action-link"
                                >
                                    Chi tiết lịch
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