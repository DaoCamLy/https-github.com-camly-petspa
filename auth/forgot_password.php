<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../mail/mailer.php';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $email = trim($_POST['email'] ?? '');

    if($email === ''){

        flash('error','Vui lòng nhập email');

    }elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){

        flash('error','Email không đúng định dạng');

    }else{

        $st = $pdo->prepare("
            SELECT *
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $st->execute([$email]);
        $user = $st->fetch(PDO::FETCH_ASSOC);

        if(!$user){

            flash('error','Email không tồn tại trong hệ thống');

        }else{

            $otp = random_int(100000, 999999);

            $expiresAt = date('Y-m-d H:i:s', time() + 30 * 60);

            $pdo->prepare("
                UPDATE password_resets
                SET used_at = NOW()
                WHERE email = ?
                AND used_at IS NULL
            ")->execute([$email]);

            $pdo->prepare("
                INSERT INTO password_resets(
                    user_id,
                    email,
                    otp,
                    expires_at,
                    otp_attempts
                )
                VALUES(?,?,?,?,0)
            ")->execute([
                $user['id'],
                $email,
                $otp,
                $expiresAt
            ]);

            $sent = sendOtpEmail($email, $otp);

            if($sent){

                $_SESSION['reset_email'] = $email;

                flash(
                    'success',
                    'Mã OTP đã được gửi đến email của bạn. Mã có hiệu lực trong 15 phút.'
                );

                redirect('/auth/verify_otp.php');

            }else{

                flash('error','Gửi email thất bại. Vui lòng thử lại sau.');
            }
        }
    }
}

include __DIR__.'/../includes/header.php';

?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">

<div class="auth-wrap">

    <div class="auth-card">

        <h2 style="text-align:center;margin-bottom:10px;">
            Quên mật khẩu
        </h2>

        <p style="text-align:center;color:#666;margin-bottom:22px;">
            Nhập email đã đăng ký để nhận mã OTP đặt lại mật khẩu.
        </p>

        <form method="post" novalidate>

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <div class="auth-group">

                <label>Email</label>

                <input
                    class="auth-input"
                    type="text"
                    name="email"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    placeholder="example@gmail.com"
                    required
                >

            </div>

            <button class="auth-btn" type="submit">
                Gửi mã OTP
            </button>

        </form>

        <div class="auth-bottom">

            <a href="<?= BASE_URL ?>/auth/login.php">
                ← Quay lại đăng nhập
            </a>

        </div>

    </div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>