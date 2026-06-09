<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$user = current_user();
$uid = $user['id'];

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if($name === '' || $phone === ''){
        flash('error','Họ tên và số điện thoại là bắt buộc');
    }elseif(!preg_match('/^(0[0-9]{9})$/', $phone)){
        flash('error','Số điện thoại không đúng định dạng');
    }else{

        $pdo->prepare("
            UPDATE users
            SET full_name = ?, phone = ?, address = ?
            WHERE id = ?
        ")->execute([$name, $phone, $address, $uid]);

        $_SESSION['user']['full_name'] = $name;
        $_SESSION['user']['phone'] = $phone;
        $_SESSION['user']['address'] = $address;

        flash('success','Đã cập nhật hồ sơ');
        redirect('/customer/profile.php');
    }
}

include __DIR__.'/../includes/header.php';

?>

<style>
.profile-wrap{
    max-width:900px;
    margin:0 auto;
}

.profile-hero{
    background:linear-gradient(135deg,#6f42c1,#9b5de5);
    color:white;
    border-radius:28px;
    padding:28px 34px;
    margin-bottom:22px;
    position:relative;
    overflow:hidden;
    box-shadow:0 16px 35px rgba(111,66,193,.22);
}

.profile-hero:after{
    content:"🐶";
    position:absolute;
    right:30px;
    bottom:-18px;
    font-size:110px;
    opacity:.18;
}

.profile-hero h1{
    margin:0;
    font-size:34px;
    font-weight:900;
}

.profile-hero p{
    margin:8px 0 0;
    opacity:.95;
}

.profile-card{
    background:white;
    border-radius:26px;
    padding:30px;
    box-shadow:0 14px 35px rgba(15,23,42,.08);
}

.form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:18px;
}

.form-group.full{
    grid-column:1 / -1;
}

.form-group label{
    display:block;
    margin-bottom:7px;
    font-weight:800;
    color:#3f3f46;
}

.form-group input,
.form-group textarea{
    width:100%;
    min-height:48px;
    border-radius:16px;
    border:1px solid #e5e7eb;
    padding:12px 15px;
    font-size:15px;
}

.form-group textarea{
    min-height:90px;
    resize:vertical;
}

.form-group input[readonly]{
    background:#f8f8fb;
    color:#777;
}

.profile-actions{
    margin-top:22px;
    display:flex;
    align-items:center;
    gap:14px;
    flex-wrap:wrap;
}

.profile-note{
    background:#f4edff;
    color:#6f42c1;
    padding:12px 16px;
    border-radius:16px;
    font-weight:700;
}

@media(max-width:900px){
    .form-grid{
        grid-template-columns:1fr;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="profile-wrap">

    <div class="profile-hero">
        <h1>👤 Hồ sơ cá nhân</h1>
        <p>Cập nhật thông tin liên hệ để PetSpa Pro hỗ trợ bạn tốt hơn.</p>
    </div>

    <div class="profile-card">

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label>Họ tên</label>
                    <input
                        name="full_name"
                        value="<?= e($user['full_name'] ?? '') ?>"
                        placeholder="Nhập họ tên"
                    >
                </div>

                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input
                        name="phone"
                        value="<?= e($user['phone'] ?? '') ?>"
                        placeholder="Ví dụ: 0384719169"
                    >
                </div>

                <div class="form-group full">
                    <label>Email định danh</label>
                    <input
                        value="<?= e($user['email'] ?? '') ?>"
                        readonly
                    >
                </div>

                <div class="form-group full">
                    <label>Địa chỉ</label>
                    <textarea
                        name="address"
                        placeholder="Nhập địa chỉ của bạn"
                    ><?= e($user['address'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="profile-actions">

                <button type="submit">
                    Lưu thay đổi
                </button>

                <a
                    class="btn secondary"
                    href="<?= BASE_URL ?>/customer/change_password.php"
                >
                    🔒 Đổi mật khẩu
                </a>

                <span class="profile-note">
                    🐾 Email không thể thay đổi
                </span>

            </div>

        </form>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>