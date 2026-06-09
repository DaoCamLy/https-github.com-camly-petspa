<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$user = current_user();

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $st = $pdo->prepare("
        SELECT password_hash
        FROM users
        WHERE id = ?
    ");

    $st->execute([$user['id']]);
    $db = $st->fetch();

    if(!password_verify($old, $db['password_hash'])){

        flash('error','Mật khẩu hiện tại không đúng');

    }elseif(strlen($new) < 6){

        flash('error','Mật khẩu mới tối thiểu 6 ký tự');

    }elseif($new !== $confirm){

        flash('error','Xác nhận mật khẩu không khớp');

    }else{

        $hash = password_hash(
            $new,
            PASSWORD_DEFAULT
        );

        $pdo->prepare("
            UPDATE users
            SET password_hash = ?
            WHERE id = ?
        ")->execute([
            $hash,
            $user['id']
        ]);

        flash('success','Đổi mật khẩu thành công');

        redirect('/customer/change_password.php');
    }
}

include __DIR__.'/../includes/header.php';

?>

<style>
.password-page{
    width:100%;
    max-width:620px;
    margin:0 auto;
}

.password-card{
    background:#fff;
    border-radius:24px;
    padding:30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.password-card h1{
    margin:0 0 8px;
    font-size:30px;
    font-weight:800;
}

.password-card .sub{
    color:#666;
    margin-bottom:24px;
    font-size:14px;
}

.password-form label{
    display:block;
    font-size:14px;
    font-weight:700;
    margin-bottom:7px;
    color:#444;
}

.password-form input{
    width:100%;
    height:48px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:0 14px;
    margin-bottom:16px;
    font-size:14px;
    box-sizing:border-box;
}

.password-form input:focus{
    outline:none;
    border-color:#6f42c1;
    box-shadow:0 0 0 3px rgba(111,66,193,.12);
}

.password-actions{
    margin-top:4px;
}

.password-actions button{
    height:46px;
    padding:0 24px;
    border:none;
    border-radius:999px;
    background:#6f42c1;
    color:white;
    font-size:15px;
    font-weight:700;
    cursor:pointer;
}

.password-note{
    margin-top:18px;
    padding:14px 16px;
    background:#f8f7ff;
    border-radius:14px;
    color:#666;
    font-size:13px;
    line-height:1.6;
}

.layout{
    grid-template-columns:260px minmax(0,1fr);
}

.layout > div{
    min-width:0;
}

@media(max-width:900px){
    .password-page{
        max-width:100%;
    }

    .password-card{
        padding:24px;
    }

    .password-card h1{
        font-size:26px;
    }

    .password-actions button{
        width:100%;
    }
}
</style>

<div class="layout">

    <?php include __DIR__.'/_nav.php'; ?>

    <div class="password-page">

        <div class="password-card">

            <h1>Đổi mật khẩu</h1>

            <div class="sub">
                Cập nhật mật khẩu mới để bảo vệ tài khoản của bạn.
            </div>

            <form method="post" class="password-form">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= csrf_token() ?>"
                >

                <label>Mật khẩu hiện tại</label>

                <input
                    type="password"
                    name="old_password"
                    required
                >

                <label>Mật khẩu mới</label>

                <input
                    type="password"
                    name="new_password"
                    minlength="6"
                    required
                >

                <label>Nhập lại mật khẩu mới</label>

                <input
                    type="password"
                    name="confirm_password"
                    minlength="6"
                    required
                >

                <div class="password-actions">

                    <button type="submit">
                        Lưu mật khẩu
                    </button>

                </div>

            </form>

            <div class="password-note">
                Mật khẩu nên có tối thiểu 6 ký tự. Không nên dùng lại mật khẩu cũ hoặc thông tin dễ đoán như số điện thoại, ngày sinh.
            </div>

        </div>

    </div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>