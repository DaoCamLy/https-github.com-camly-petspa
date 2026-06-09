<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

$email = $_SESSION['reset_email'] ?? null;
$verified = $_SESSION['reset_verified'] ?? false;

if(!$email || !$verified){

    flash('error','Bạn cần xác minh OTP trước.');

    redirect('/auth/forgot_password.php');
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if($password === '' || $confirm === ''){

        flash('error','Vui lòng nhập đầy đủ thông tin');

    }elseif(strlen($password) < 6){

        flash('error','Mật khẩu phải có tối thiểu 6 ký tự');

    }elseif($password !== $confirm){

        flash('error','Mật khẩu xác nhận không khớp');

    }else{

        $hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $pdo->prepare("
            UPDATE users
            SET
                password_hash = ?,
                failed_login_attempts = 0,
                locked_until = NULL,
                status = 'active'
            WHERE email = ?
        ")->execute([
            $hash,
            $email
        ]);

        $pdo->prepare("
            UPDATE password_resets
            SET used_at = NOW()
            WHERE email = ?
            AND used_at IS NULL
        ")->execute([$email]);

        unset($_SESSION['reset_email']);
        unset($_SESSION['reset_verified']);

        flash('success','Đặt lại mật khẩu thành công. Vui lòng đăng nhập.');

        redirect('/auth/login.php');
    }
}

include __DIR__.'/../includes/header.php';

?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">

<div class="auth-wrap">

    <div class="auth-card">

        <h2 style="text-align:center;margin-bottom:22px;">
            Đặt lại mật khẩu
        </h2>

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <div class="auth-group">

                <label>Mật khẩu mới</label>

                <input
                    class="auth-input"
                    type="password"
                    name="password"
                    placeholder="Tối thiểu 6 ký tự"
                    required
                >

            </div>

            <div class="auth-group">

                <label>Xác nhận mật khẩu mới</label>

                <input
                    class="auth-input"
                    type="password"
                    name="confirm"
                    required
                >

            </div>

            <button class="auth-btn" type="submit">
                Cập nhật mật khẩu
            </button>

        </form>

    </div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>