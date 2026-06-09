<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$user=current_user();

$uid=$user['id'];

$totalPets=$pdo
->prepare("SELECT COUNT(*) FROM pets WHERE user_id=?");

$totalPets->execute([$uid]);

$totalPets=$totalPets->fetchColumn();

$totalBookings=$pdo
->prepare("SELECT COUNT(*) FROM bookings WHERE user_id=?");

$totalBookings->execute([$uid]);

$totalBookings=$totalBookings->fetchColumn();

$completed=$pdo
->prepare("
SELECT COUNT(*)
FROM bookings
WHERE user_id=?
AND status='completed'
");

$completed->execute([$uid]);

$completed=$completed->fetchColumn();

include __DIR__.'/../includes/header.php';

?>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div>

<div
class="hero-box"
style="
background:linear-gradient(135deg,#6f42c1,#8e61e9);
border-radius:28px;
padding:40px;
color:white;
position:relative;
overflow:hidden;
margin-bottom:25px;
box-shadow:0 15px 35px rgba(111,66,193,.25);
"
>

<div style="max-width:700px;position:relative;z-index:2;">

<h1 style="
font-size:48px;
font-weight:900;
margin-bottom:10px;
">
🐶 Xin chào <?=e($user['full_name'])?>
</h1>

<p style="
font-size:20px;
opacity:.95;
line-height:1.7;
">
Quản lý thú cưng, đặt lịch spa và theo dõi lịch hẹn dễ dàng cùng PetSpa Pro ✨
</p>

<br>



</div>

<div
style="
position:absolute;
right:40px;
bottom:0;
font-size:160px;
opacity:.15;
"
>
🐾
</div>

</div>

<div
style="
display:grid;
grid-template-columns:repeat(3,1fr);
gap:20px;
margin-bottom:25px;
"
>

<div class="card" style="padding:25px;">

<div style="font-size:50px;">🐕</div>

<h3>Thú cưng</h3>

<h1 style="
color:#6f42c1;
font-size:42px;
font-weight:900;
">
<?=$totalPets?>
</h1>

<p>
Số lượng thú cưng đã thêm
</p>

</div>

<div class="card" style="padding:25px;">

<div style="font-size:50px;">📅</div>

<h3>Lịch hẹn</h3>

<h1 style="
color:#6f42c1;
font-size:42px;
font-weight:900;
">
<?=$totalBookings?>
</h1>

<p>
Tổng lịch đã đặt
</p>

</div>

<div class="card" style="padding:25px;">

<div style="font-size:50px;">✨</div>

<h3>Hoàn thành</h3>

<h1 style="
color:#6f42c1;
font-size:42px;
font-weight:900;
">
<?=$completed?>
</h1>

<p>
Dịch vụ đã hoàn tất
</p>

</div>

</div>

<div
class="card"
style="
padding:30px;
background:linear-gradient(135deg,#fff,#f4edff);
"
>

<h2 style="margin-bottom:15px;">
🐱 Chăm sóc thú cưng chuyên nghiệp
</h2>

<p style="
font-size:17px;
line-height:1.8;
color:#555;
">
PetSpa Pro giúp bạn quản lý lịch hẹn, theo dõi thú cưng,
xem hóa đơn và đánh giá dịch vụ nhanh chóng.
Trải nghiệm spa hiện đại dành cho boss của bạn 💜
</p>

<br>

<div style="
display:flex;
gap:15px;
flex-wrap:wrap;
">

<div class="badge badge-success">
✔ Spa thú cưng
</div>

<div class="badge badge-primary">
✔ Đặt lịch online
</div>

<div class="badge badge-warning">
✔ Theo dõi hóa đơn
</div>

</div>

</div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>