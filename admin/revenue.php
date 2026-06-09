<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if($from > $to){
    $tmp = $from;
    $from = $to;
    $to = $tmp;
}

/*
|------------------------------------------------------------------
| Thống kê theo ngày
|------------------------------------------------------------------
*/
$st = $pdo->prepare("
    SELECT
        DATE(created_at) AS day,
        COUNT(*) AS total_invoice,
        SUM(final_amount) AS revenue
    FROM invoices
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at)
");

$st->execute([$from, $to]);
$data = $st->fetchAll();

/*
|------------------------------------------------------------------
| Tổng quan
|------------------------------------------------------------------
*/
$summary = $pdo->prepare("
    SELECT
        COUNT(*) AS total_invoice,
        COALESCE(SUM(final_amount),0) AS total_revenue,
        COALESCE(AVG(final_amount),0) AS avg_invoice
    FROM invoices
    WHERE DATE(created_at) BETWEEN ? AND ?
");

$summary->execute([$from, $to]);
$sum = $summary->fetch(PDO::FETCH_ASSOC);

$totalRevenue = (float)$sum['total_revenue'];
$totalInvoice = (int)$sum['total_invoice'];
$avgInvoice = (float)$sum['avg_invoice'];

/*
|------------------------------------------------------------------
| Số dịch vụ/lịch hoàn thành trong khoảng ngày
|------------------------------------------------------------------
*/
$completed = $pdo->prepare("
    SELECT COUNT(*)
    FROM bookings
    WHERE status = 'completed'
    AND DATE(appointment_date) BETWEEN ? AND ?
");

$completed->execute([$from, $to]);
$totalCompleted = (int)$completed->fetchColumn();

$labels = [];
$values = [];

foreach($data as $r){
    $labels[] = date('d/m', strtotime($r['day']));
    $values[] = (float)$r['revenue'];
}

include __DIR__.'/../includes/header.php';

?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
.revenue-page{
    display:flex;
    flex-direction:column;
    gap:22px;
}

.revenue-hero{
    background:linear-gradient(135deg,#6f42c1,#8b5cf6);
    color:white;
    border-radius:28px;
    padding:32px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 16px 38px rgba(111,66,193,.22);
}

.revenue-hero h1{
    margin:0;
    font-size:36px;
    font-weight:900;
}

.revenue-hero p{
    margin:8px 0 0;
    opacity:.92;
}

.revenue-hero span{
    font-size:76px;
}

.revenue-stats{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:16px;
}

.revenue-stat{
    background:white;
    border-radius:22px;
    padding:22px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.revenue-stat p{
    margin:0 0 10px;
    color:#666;
    font-size:14px;
}

.revenue-stat h2{
    margin:0;
    font-size:26px;
    font-weight:900;
    color:#242d33;
}

.revenue-card{
    background:white;
    border-radius:24px;
    padding:26px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.revenue-card h2,
.revenue-card h3{
    margin:0 0 18px;
    font-weight:900;
}

.revenue-filter{
    display:grid;
    grid-template-columns:1fr 1fr auto auto;
    gap:14px;
    align-items:end;
}

.revenue-filter label{
    display:block;
    margin-bottom:7px;
    font-size:14px;
    font-weight:800;
    color:#444;
}

.revenue-filter input{
    width:100%;
    height:48px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:0 14px;
    box-sizing:border-box;
}

.revenue-filter button,
.revenue-filter a{
    height:48px;
    padding:0 22px;
    border-radius:999px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:800;
    text-decoration:none;
}

.revenue-filter button{
    border:0;
    background:#6f42c1;
    color:white;
    cursor:pointer;
}

.chart-box{
    height:340px;
}

.table-wrap{
    width:100%;
    overflow-x:auto;
}

.revenue-table{
    width:100%;
    min-width:650px;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:18px;
}

.revenue-table th{
    background:#f4edff;
    color:#44256f;
    text-transform:uppercase;
    font-size:13px;
    padding:14px;
    text-align:left;
}

.revenue-table td{
    padding:15px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.revenue-table tr:last-child td{
    border-bottom:0;
}

.money{
    font-weight:900;
    color:#6f42c1;
    white-space:nowrap;
}

.empty{
    text-align:center;
    color:#777;
    padding:28px;
}

@media(max-width:1100px){
    .revenue-stats{
        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:800px){
    .revenue-hero span{
        display:none;
    }

    .revenue-stats{
        grid-template-columns:1fr;
    }

    .revenue-filter{
        grid-template-columns:1fr;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="revenue-page">

    <div class="revenue-hero">

        <div>
            <h1>Thống kê doanh thu</h1>
            
        </div>

        <span>📈</span>

    </div>

    <div class="revenue-stats">

        <div class="revenue-stat">
            <p>Tổng doanh thu</p>
            <h2><?= money($totalRevenue) ?></h2>
        </div>

        <div class="revenue-stat">
            <p>Tổng hóa đơn</p>
            <h2><?= $totalInvoice ?></h2>
        </div>

        <div class="revenue-stat">
            <p>Dịch vụ hoàn thành</p>
            <h2><?= $totalCompleted ?></h2>
        </div>

        <div class="revenue-stat">
            <p>Trung bình / hóa đơn</p>
            <h2><?= money($avgInvoice) ?></h2>
        </div>

    </div>

    <div class="revenue-card">

        <h2>Bộ lọc thời gian</h2>

        <form method="get" class="revenue-filter">

            <div>
                <label>Từ ngày</label>
                <input
                    type="date"
                    name="from"
                    value="<?= e($from) ?>"
                >
            </div>

            <div>
                <label>Đến ngày</label>
                <input
                    type="date"
                    name="to"
                    value="<?= e($to) ?>"
                >
            </div>

            <button type="submit">
                Lọc dữ liệu
            </button>

            <a
                class="btn secondary"
                href="<?= BASE_URL ?>/admin/revenue.php"
            >
                Tháng này
            </a>

        </form>

    </div>

    <div class="revenue-card">

        <h3>Biểu đồ doanh thu theo ngày</h3>

        <div class="chart-box">
            <canvas id="revChart"></canvas>
        </div>

    </div>

    <div class="revenue-card">

        <h3>Doanh thu theo ngày</h3>

        <div class="table-wrap">

            <table class="revenue-table">

                <tr>
                    <th>Ngày</th>
                    <th>Số hóa đơn</th>
                    <th>Doanh thu</th>
                </tr>

                <?php if(!$data): ?>

                    <tr>
                        <td colspan="3" class="empty">
                            Không có dữ liệu trong khoảng thời gian này.
                        </td>
                    </tr>

                <?php endif; ?>

                <?php foreach($data as $r): ?>

                    <tr>
                        <td><?= date('d/m/Y', strtotime($r['day'])) ?></td>
                        <td><?= (int)$r['total_invoice'] ?></td>
                        <td class="money"><?= money($r['revenue']) ?></td>
                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

    </div>

</div>

</div>

<script>
new Chart(
    document.getElementById('revChart'),
    {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Doanh thu',
                data: <?= json_encode($values) ?>,
                borderRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context){
                            return Number(context.raw).toLocaleString('vi-VN') + ' VNĐ';
                        }
                    }
                }
            },
            scales: {
                y: {
                    ticks: {
                        callback: function(value){
                            return Number(value).toLocaleString('vi-VN');
                        }
                    }
                }
            }
        }
    }
);
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>