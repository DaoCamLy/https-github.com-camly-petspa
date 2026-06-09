<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$uid = current_user()['id'];

/*
|--------------------------------------------------------------------------
| KHÔI PHỤC LỊCH
|--------------------------------------------------------------------------
*/
if(isset($_GET['restore'])){

    $id = (int)$_GET['restore'];

    $pdo->prepare("
        UPDATE bookings
        SET archived = 0
        WHERE id = ?
        AND user_id = ?
    ")->execute([$id, $uid]);

    flash('success','Đã khôi phục lịch');

    redirect('/customer/archived_bookings.php');
}

/*
|--------------------------------------------------------------------------
| DANH SÁCH LỊCH LƯU TRỮ
|--------------------------------------------------------------------------
*/
$st = $pdo->prepare("
    SELECT
        b.*,
        p.name AS pet_name,
        s.name AS service_name,
        i.id AS invoice_id
    FROM bookings b
    JOIN pets p ON p.id = b.pet_id
    JOIN services s ON s.id = b.service_id
    LEFT JOIN invoices i ON i.booking_id = b.id
    WHERE b.user_id = ?
    AND b.archived = 1
    ORDER BY b.id DESC
");

$st->execute([$uid]);
$rows = $st->fetchAll();

function statusName($s){
    return match($s){
        'rejected' => 'Từ chối',
        'customer_cancelled' => 'Đã hủy',
        'completed' => 'Hoàn thành',
        'pending' => 'Chờ duyệt',
        'confirmed' => 'Đã xác nhận',
        'in_progress' => 'Đang thực hiện',
        default => 'Khác'
    };
}

include __DIR__.'/../includes/header.php';

?>

<style>
.archive-card{
    background:#fff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.archive-card h1{
    margin:0 0 20px;
    font-size:32px;
    font-weight:800;
}

.archive-top{
    margin-bottom:20px;
}

.archive-table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:18px;
}

.archive-table th{
    background:#f4edff;
    color:#44256f;
    text-transform:uppercase;
    font-size:13px;
    padding:14px;
    text-align:left;
}

.archive-table td{
    padding:15px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.archive-table tr:last-child td{
    border-bottom:0;
}

.archive-actions{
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

.action-link.muted{
    color:#555;
}

.empty-row{
    text-align:center;
    color:#777;
    padding:30px;
}

@media(max-width:900px){
    .archive-table{
        display:block;
        overflow-x:auto;
        white-space:nowrap;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="archive-card">

    <h1>Lịch đã lưu trữ</h1>

    <div class="archive-top">

        <a
            href="<?= BASE_URL ?>/customer/my_bookings.php"
            class="btn secondary"
        >
            ← Quay lại lịch đã đặt
        </a>

    </div>

    <table class="archive-table">

        <tr>
            <th>Mã</th>
            <th>Pet</th>
            <th>Dịch vụ</th>
            <th>Ngày</th>
            <th>Tiền</th>
            <th>Trạng thái</th>
            <th>Thao tác</th>
        </tr>

        <?php if(!$rows): ?>

            <tr>
                <td colspan="7" class="empty-row">
                    Chưa có lịch nào được lưu trữ.
                </td>
            </tr>

        <?php endif; ?>

        <?php foreach($rows as $r): ?>

            <tr>

                <td><?= e($r['code']) ?></td>

                <td><?= e($r['pet_name']) ?></td>

                <td><?= e($r['service_name']) ?></td>

                <td>
                    <?= date('d/m/Y', strtotime($r['appointment_date'])) ?>
                    <br>
                    <?= e(substr($r['appointment_time'],0,5)) ?>
                </td>

                <td><?= money($r['total_price']) ?></td>

                <td><?= statusName($r['status']) ?></td>

                <td>
                    <div class="archive-actions">

                        <?php if($r['status'] === 'completed' && !empty($r['invoice_id'])): ?>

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
                            href="?restore=<?= $r['id'] ?>"
                            class="action-link muted"
                            onclick="return appConfirm
                                ? appConfirm('Khôi phục lịch này?', this.href)
                                : confirm('Khôi phục lịch này?')"
                        >
                            Khôi phục
                        </a>

                    </div>
                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>