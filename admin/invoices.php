<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$q = trim($_GET['q'] ?? '');

if($q !== ''){

    $kw = '%'.$q.'%';

    $st = $pdo->prepare("
        SELECT
            i.*,
            b.code AS booking_code,
            b.total_price,
            b.surcharge,
            u.full_name,
            p.name AS pet_name,
            p.weight AS pet_weight,
            s.name AS service_name,
            s.base_price
        FROM invoices i
        JOIN bookings b ON i.booking_id = b.id
        JOIN users u ON b.user_id = u.id
        JOIN pets p ON b.pet_id = p.id
        JOIN services s ON b.service_id = s.id
        WHERE
            i.invoice_code LIKE ?
            OR b.code LIKE ?
            OR u.full_name LIKE ?
            OR p.name LIKE ?
        ORDER BY i.created_at DESC
    ");

    $st->execute([
        $kw,
        $kw,
        $kw,
        $kw
    ]);

}else{

    $st = $pdo->query("
        SELECT
            i.*,
            b.code AS booking_code,
            b.total_price,
            b.surcharge,
            u.full_name,
            p.name AS pet_name,
            p.weight AS pet_weight,
            s.name AS service_name,
            s.base_price
        FROM invoices i
        JOIN bookings b ON i.booking_id = b.id
        JOIN users u ON b.user_id = u.id
        JOIN pets p ON b.pet_id = p.id
        JOIN services s ON b.service_id = s.id
        ORDER BY i.created_at DESC
    ");
}

$rows = $st->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.invoice-card{
    background:#fff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
    overflow:hidden;
}

.invoice-card h1{
    margin:0 0 22px;
    font-size:32px;
    font-weight:800;
}

.invoice-search{
    display:flex;
    gap:12px;
    margin-bottom:22px;
}

.invoice-search input{
    flex:1;
    height:48px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:0 14px;
    font-size:14px;
}

.invoice-search button,
.invoice-search a{
    height:48px;
    padding:0 22px;
    border-radius:999px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:14px;
    font-weight:700;
}

.invoice-table-wrap{
    width:100%;
    overflow-x:auto;
}

.invoice-table{
    width:100%;
    min-width:1050px;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:18px;
}

.invoice-table th{
    background:#f4edff;
    color:#44256f;
    text-transform:uppercase;
    font-size:13px;
    padding:14px;
    text-align:left;
}

.invoice-table td{
    padding:15px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.invoice-table tr:last-child td{
    border-bottom:0;
}

.invoice-code{
    font-weight:800;
    white-space:nowrap;
}

.invoice-customer{
    line-height:1.5;
    min-width:160px;
}

.invoice-service{
    max-width:310px;
    line-height:1.5;
}

.invoice-money{
    font-weight:800;
    white-space:nowrap;
}

.invoice-detail{
    color:#666;
    font-size:13px;
    line-height:1.6;
    margin-top:5px;
}

.invoice-surcharge{
    color:#e67e22;
    font-size:13px;
    line-height:1.6;
    margin-top:5px;
}

.invoice-method{
    color:#666;
    font-size:13px;
    margin-top:4px;
}

.invoice-date{
    white-space:nowrap;
    line-height:1.5;
}

.empty-row{
    text-align:center;
    color:#777;
    padding:30px;
}

@media(max-width:900px){
    .invoice-search{
        flex-direction:column;
    }

    .invoice-search button,
    .invoice-search a{
        width:100%;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="invoice-card">

    <h1>Kho hóa đơn</h1>

    <form method="get" class="invoice-search">

        <input
            name="q"
            value="<?= e($q) ?>"
            placeholder="Tìm theo mã hóa đơn, mã lịch, khách hàng hoặc pet"
        >

        <button type="submit">
            Tìm kiếm
        </button>

        <a class="btn secondary" href="<?= BASE_URL ?>/admin/invoices.php">
            Làm mới
        </a>

    </form>

    <div class="invoice-table-wrap">

        <table class="invoice-table">

            <tr>
                <th>Mã HĐ</th>
                <th>Mã lịch</th>
                <th>Khách/Pet</th>
                <th>Dịch vụ</th>
                <th>Thanh toán</th>
                <th>Ngày</th>
            </tr>

            <?php if(!$rows): ?>

                <tr>
                    <td colspan="6" class="empty-row">
                        Không có hóa đơn nào.
                    </td>
                </tr>

            <?php endif; ?>

            <?php foreach($rows as $r): ?>

                <?php
                    $shortInvoice = substr($r['invoice_code'],0,2).substr($r['invoice_code'],-5);
                    $shortBooking = substr($r['booking_code'],0,2).substr($r['booking_code'],-5);

                    $basePrice = (float)($r['base_price'] ?? 0);
                    $surcharge = (float)($r['surcharge'] ?? 0);
                    $finalAmount = (float)($r['final_amount'] ?? $r['total_price']);

                    if($surcharge <= 0 && (float)$r['pet_weight'] > 10){
                        $surcharge = $finalAmount - $basePrice;
                    }

                    if($surcharge < 0){
                        $surcharge = 0;
                    }
                ?>

                <tr>

                    <td class="invoice-code" title="<?= e($r['invoice_code']) ?>">
                        <?= e($shortInvoice) ?>
                    </td>

                    <td class="invoice-code" title="<?= e($r['booking_code']) ?>">
                        <?= e($shortBooking) ?>
                    </td>

                    <td>
                        <div class="invoice-customer">
                            <strong><?= e($r['full_name']) ?></strong><br>
                            <?= e($r['pet_name']) ?>
                            -
                            <?= e($r['pet_weight']) ?> kg
                        </div>
                    </td>

                    <td>
                        <div class="invoice-service">
                            <?= e($r['service_name']) ?>
                        </div>
                    </td>

                    <td>
                        <div class="invoice-money">
                            <?= money($finalAmount) ?>
                        </div>

                        <div class="invoice-detail">
                            Giá dịch vụ: <?= money($basePrice) ?>
                        </div>

                        <?php if($surcharge > 0): ?>

                            <div class="invoice-surcharge">
                                + Phụ thu >10kg:
                                <?= money($surcharge) ?>
                            </div>

                        <?php else: ?>

                            <div class="invoice-detail">
                                Phụ thu: <?= money(0) ?>
                            </div>

                        <?php endif; ?>

                        <div class="invoice-method">
                            <?= e($r['payment_method']) ?>
                        </div>
                    </td>

                    <td>
                        <div class="invoice-date">
                            <?= date('d/m/Y', strtotime($r['created_at'])) ?><br>
                            <?= date('H:i', strtotime($r['created_at'])) ?>
                        </div>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>