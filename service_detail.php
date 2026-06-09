<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/functions.php';

$id=(int)($_GET['id']??0);

$st=$pdo->prepare("
SELECT *
FROM services
WHERE id=?
AND is_active=1
");

$st->execute([$id]);

$s=$st->fetch();

if(!$s){
die('Không tìm thấy dịch vụ');
}

include __DIR__.'/includes/header.php';
?>

<style>

.service-wrap{
max-width:1100px;
margin:auto;
}

.service-card{
background:#fff;
border-radius:22px;
padding:40px;
box-shadow:0 10px 30px rgba(0,0,0,.05);
}

.service-head{
display:flex;
justify-content:space-between;
align-items:center;
gap:30px;
padding-bottom:28px;
border-bottom:1px solid #eee;
}

.service-title{
font-size:42px;
font-weight:800;
line-height:1.2;
margin:0;
color:#232323;
}

.service-price{
font-size:34px;
font-weight:700;
color:#6c43d6;
}

.box{
margin-top:28px;
padding:24px;
border-radius:18px;
background:#faf8ff;
}

.box h3{
margin:0 0 15px;
font-size:22px;
}

.box p,
.box li{
font-size:18px;
line-height:1.8;
color:#444;
}

.box ol{
padding-left:22px;
}

.action{
margin-top:35px;
display:flex;
gap:14px;
}

.btn-book{
background:#6b46d6;
color:#fff;
padding:16px 38px;
border-radius:999px;
text-decoration:none;
font-weight:700;
}

.btn-back{
text-decoration:none;
color:#666;
padding:16px 26px;
}

.rule{
font-size:15px;
color:#666;
margin-top:10px;
}

@media(max-width:900px){

.service-head{
flex-direction:column;
align-items:flex-start;
}

.service-title{
font-size:30px;
}

}

</style>

<div class="service-wrap">

<div class="service-card">

<div class="service-head">

<div>

<h1 class="service-title">
<?= e($s['name']) ?>
</h1>

</div>

<div class="service-price">

<?= money($s['base_price']) ?>

</div>

</div>

<div class="box">

<h3>📌 Mô tả dịch vụ</h3>

<p>

<?= nl2br(e($s['description'])) ?>

</p>

</div>

<div class="box">

<h3>🛁 Quy trình dịch vụ</h3>

<p>

<?= nl2br(e($s['process'])) ?>

</p>

</div>

<div class="box">

<h3>💰 Quy tắc tính giá</h3>

<ul>

<li>Áp dụng cho Pet ≤ 10kg</li>

<li>Pet trên 10kg phụ thu 20%</li>

<li>Giá đã bao gồm chăm sóc cơ bản</li>

</ul>

</div>

<div class="action">

<a
class="btn-book"
href="<?= BASE_URL ?>/customer/bookings.php?service_id=<?= $s['id'] ?>"
>

Đặt lịch ngay

</a>
<a
class="btn-back"
href="<?= BASE_URL ?>/services.php"
>

← Quay lại

</a>

</div>

</div>

</div>

<?php include __DIR__.'/includes/footer.php'; ?>