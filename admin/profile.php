<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$id = current_user()['id'];

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $name = trim($_POST['full_name'] ?? '');
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if($name === ''){

        flash('error','Vui lòng nhập họ tên admin');

    }elseif($pass !== '' && !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $pass)){

        flash('error','Mật khẩu admin tối thiểu 8 ký tự, gồm chữ và số');

    }elseif($pass !== '' && $pass !== $confirm){

        flash('error','Nhập lại mật khẩu không khớp');

    }else{

        if($pass !== ''){

            $pdo->prepare("
                UPDATE users
                SET full_name = ?,
                    password_hash = ?
                WHERE id = ?
            ")->execute([
                $name,
                password_hash($pass, PASSWORD_DEFAULT),
                $id
            ]);

        }else{

            $pdo->prepare("
                UPDATE users
                SET full_name = ?
                WHERE id = ?
            ")->execute([
                $name,
                $id
            ]);
        }

        $_SESSION['user']['full_name'] = $name;

        flash('success','Đã cập nhật tài khoản admin');

        redirect('/admin/profile.php');
    }
}

$st = $pdo->prepare("
    SELECT *
    FROM users
    WHERE id = ?
    LIMIT 1
");

$st->execute([$id]);
$u = $st->fetch();

include __DIR__.'/../includes/header.php';

?>

<style>
.admin-profile-page{
    max-width:820px;
    margin:0 auto;
}

.profile-card{
    background:#fff;
    border-radius:24px;
    padding:30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.profile-head{
    display:flex;
    align-items:center;
    gap:16px;
    margin-bottom:26px;
}

.profile-avatar{
    width:64px;
    height:64px;
    border-radius:20px;
    background:#f4edff;
    color:#6f42c1;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:28px;
    font-weight:900;
}

.profile-head h1{
    margin:0;
    font-size:32px;
    font-weight:800;
}

.profile-head p{
    margin:5px 0 0;
    color:#666;
    line-height:1.5;
}

.profile-section{
    padding:22px 0;
    border-top:1px solid #eee;
}

.profile-section:first-of-type{
    border-top:0;
    padding-top:0;
}

.profile-section h2{
    margin:0 0 16px;
    font-size:22px;
    font-weight:800;
}

.profile-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:18px;
}

.profile-group.full{
    grid-column:1 / -1;
}

.profile-group label{
    display:block;
    font-size:14px;
    font-weight:800;
    color:#444;
    margin-bottom:7px;
}

.profile-group input{
    width:100%;
    height:48px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:0 14px;
    box-sizing:border-box;
    font-size:14px;
    background:#fff;
}

.profile-group input:focus{
    outline:none;
    border-color:#6f42c1;
    box-shadow:0 0 0 3px rgba(111,66,193,.12);
}

.profile-group input[disabled]{
    background:#f8fafc;
    color:#666;
}

.profile-note{
    margin-top:8px;
    color:#777;
    font-size:13px;
    line-height:1.5;
}

.profile-actions{
    margin-top:24px;
    display:flex;
    gap:12px;
    align-items:center;
    flex-wrap:wrap;
}

.profile-actions button{
    height:46px;
    padding:0 24px;
    border:0;
    border-radius:999px;
    background:#6f42c1;
    color:#fff;
    font-weight:800;
    cursor:pointer;
}

.profile-actions a{
    height:46px;
    padding:0 20px;
    border-radius:999px;
    display:inline-flex;
    align-items:center;
    text-decoration:none;
    font-weight:700;
}

@media(max-width:800px){
    .profile-grid{
        grid-template-columns:1fr;
    }

    .profile-card{
        padding:24px;
    }

    .profile-head{
        align-items:flex-start;
    }

    .profile-head h1{
        font-size:26px;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="admin-profile-page">

    <div class="profile-card">

        <div class="profile-head">

            <div class="profile-avatar">
                👤
            </div>

            <div>
                <h1>Tài khoản Admin</h1>
                
            </div>

        </div>

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <div class="profile-section">

                <h2>Thông tin tài khoản</h2>

                <div class="profile-grid">

                    <div class="profile-group">
                        <label>Họ tên</label>
                        <input
                            name="full_name"
                            value="<?= e($u['full_name']) ?>"
                            required
                        >
                    </div>

                    <div class="profile-group">
                        <label>Email đăng nhập</label>
                        <input
                            value="<?= e($u['email']) ?>"
                            disabled
                        >
                    </div>

                </div>

            </div>

            <div class="profile-section">

                <h2>Đổi mật khẩu</h2>

                <div class="profile-grid">

                    <div class="profile-group">
                        <label>Mật khẩu mới</label>
                        <input
                            type="password"
                            name="password"
                            placeholder="Bỏ trống nếu không đổi"
                        >

                        <div class="profile-note">
                            Mật khẩu tối thiểu 8 ký tự, gồm chữ và số.
                        </div>
                    </div>

                    <div class="profile-group">
                        <label>Nhập lại mật khẩu mới</label>
                        <input
                            type="password"
                            name="confirm_password"
                            placeholder="Nhập lại mật khẩu mới"
                        >
                    </div>

                </div>

            </div>

            <div class="profile-actions">

                <button type="submit">
                    Lưu thay đổi
                </button>

                <a
                    class="btn secondary"
                    href="<?= BASE_URL ?>/admin/dashboard.php"
                >
                    Quay lại Dashboard
                </a>

            </div>

        </form>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>