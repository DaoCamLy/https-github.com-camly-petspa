<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$pending = $pdo->query("
    SELECT COUNT(*)
    FROM bookings
    WHERE status = 'pending'
")->fetchColumn();

$todayBookings = $pdo->query("
    SELECT COUNT(*)
    FROM bookings
    WHERE appointment_date = CURDATE()
")->fetchColumn();

$paid = $pdo->query("
    SELECT COUNT(*)
    FROM invoices
")->fetchColumn();

$revenue = $pdo->query("
    SELECT COALESCE(SUM(final_amount),0)
    FROM invoices
")->fetchColumn();

$pets = $pdo->query("
    SELECT COUNT(*)
    FROM pets
")->fetchColumn();

$customers = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'customer'
")->fetchColumn();

$reviews = $pdo->query("
    SELECT COUNT(*)
    FROM reviews
")->fetchColumn();

include __DIR__.'/../includes/header.php';

?>

<style>
.dashboard{
    display:flex;
    flex-direction:column;
    gap:22px;
}

.admin-hero{
    background:linear-gradient(135deg,#6f42c1,#9b5de5);
    color:white;
    border-radius:28px;
    padding:34px;
    position:relative;
    overflow:hidden;
    box-shadow:0 18px 40px rgba(111,66,193,.22);
}

.admin-hero:after{
    content:"🐶🐱";
    position:absolute;
    right:35px;
    bottom:-18px;
    font-size:120px;
    opacity:.18;
}

.admin-hero h1{
    margin:0;
    font-size:38px;
    font-weight:900;
}

.admin-hero p{
    margin-top:10px;
    font-size:17px;
    opacity:.95;
}

.admin-stats{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
}

.admin-card{
    background:white;
    border-radius:24px;
    padding:26px;
    box-shadow:0 12px 30px rgba(15,23,42,.08);
    transition:.2s;
}

.admin-card:hover{
    transform:translateY(-4px);
}

.admin-icon{
    font-size:34px;
    margin-bottom:10px;
}

.admin-title{
    font-weight:800;
    color:#555;
    margin-bottom:8px;
}

.admin-number{
    font-size:36px;
    font-weight:900;
    color:#6f42c1;
}

.admin-bottom{
    display:grid;
    grid-template-columns:2fr 1fr;
    gap:18px;
}

.admin-panel{
    background:white;
    border-radius:24px;
    padding:26px;
    box-shadow:0 12px 30px rgba(15,23,42,.08);
}

.progress-box{
    height:16px;
    background:#eee;
    border-radius:999px;
    overflow:hidden;
}

.progress-fill{
    height:100%;
    width:81%;
    background:linear-gradient(90deg,#6f42c1,#9b5de5);
    border-radius:999px;
}

.quick-links{
    display:flex;
    flex-direction:column;
    gap:12px;
}

.quick-links a{
    background:#f4edff;
    padding:12px 16px;
    border-radius:16px;
    font-weight:700;
    color:#6f42c1;
}

@media(max-width:900px){
    .admin-stats,
    .admin-bottom{
        grid-template-columns:1fr;
    }
}
</style>

<div class="layout">

    <?php include __DIR__.'/_nav.php'; ?>

    <div class="dashboard">

        <div class="admin-hero">

            <h1>🐾 Dashboard Admin</h1>

            <p>
                Chào mừng quay lại PetSpa Pro — quản lý lịch hẹn, thú cưng,
                hóa đơn và đánh giá dễ dàng hơn.
            </p>

        </div>

        <div class="admin-stats">

            <div class="admin-card">
                <div class="admin-icon">📅</div>
                <div class="admin-title">Lịch chờ duyệt</div>
                <div class="admin-number"><?= $pending ?></div>
            </div>

            <div class="admin-card">
                <div class="admin-icon">🛁</div>
                <div class="admin-title">Lịch hôm nay</div>
                <div class="admin-number"><?= $todayBookings ?></div>
            </div>

            

            

            <div class="admin-card">
                <div class="admin-icon">🐶</div>
                <div class="admin-title">Thú cưng</div>
                <div class="admin-number"><?= $pets ?></div>
            </div>

            <div class="admin-card">
                <div class="admin-icon">👤</div>
                <div class="admin-title">Khách hàng</div>
                <div class="admin-number"><?= $customers ?></div>
            </div>

        </div>

        <div class="admin-bottom">

            

                <br>

                

            </div>

           

            </div>

        </div>

    </div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>