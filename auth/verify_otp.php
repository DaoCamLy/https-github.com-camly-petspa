<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

$email = $_SESSION['reset_email'] ?? null;

if(!$email){

    flash('error','Vui lòng gửi OTP trước');

    redirect('/auth/forgot_password.php');
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $otp = trim($_POST['otp'] ?? '');

    if($otp === ''){

        flash('error','Vui lòng nhập mã OTP');

    }else{

        $st = $pdo->prepare("
            SELECT *
            FROM password_resets
            WHERE email = ?
            AND used_at IS NULL
            ORDER BY id DESC
            LIMIT 1
        ");

        $st->execute([$email]);
        $reset = $st->fetch(PDO::FETCH_ASSOC);

        if(!$reset){

            flash('error','Không tìm thấy mã OTP hợp lệ. Vui lòng yêu cầu mã mới.');

            redirect('/auth/forgot_password.php');

        }elseif((int)$reset['otp_attempts'] >= 3){

            $pdo->prepare("
                UPDATE password_resets
                SET used_at = NOW()
                WHERE id = ?
            ")->execute([$reset['id']]);

            unset($_SESSION['reset_email']);

            flash('error','Bạn đã nhập sai OTP quá 3 lần. Vui lòng yêu cầu mã mới.');

            redirect('/auth/forgot_password.php');

        }elseif(strtotime($reset['expires_at']) < time()){

            $pdo->prepare("
                UPDATE password_resets
                SET used_at = NOW()
                WHERE id = ?
            ")->execute([$reset['id']]);

            unset($_SESSION['reset_email']);

            flash('error','Mã OTP đã hết hạn. Vui lòng yêu cầu mã mới.');

            redirect('/auth/forgot_password.php');

        }elseif($otp !== $reset['otp']){

            $pdo->prepare("
                UPDATE password_resets
                SET otp_attempts = otp_attempts + 1
                WHERE id = ?
            ")->execute([$reset['id']]);

            $remaining = 2 - (int)$reset['otp_attempts'];

            if($remaining <= 0){

                $pdo->prepare("
                    UPDATE password_resets
                    SET used_at = NOW()
                    WHERE id = ?
                ")->execute([$reset['id']]);

                unset($_SESSION['reset_email']);

                flash('error','Bạn đã nhập sai OTP quá 3 lần. Vui lòng yêu cầu mã mới.');

                redirect('/auth/forgot_password.php');

            }else{

                flash('error','Mã OTP không chính xác. Bạn còn '.$remaining.' lần thử.');
            }

        }else{

            $_SESSION['reset_verified'] = true;

            flash('success','Xác minh OTP thành công. Vui lòng đặt mật khẩu mới.');

            redirect('/auth/reset_password.php');
        }
    }
}

include __DIR__.'/../includes/header.php';

?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">

<div class="auth-wrap">

    <div class="auth-card">

        <h2 style="text-align:center;margin-bottom:10px;">
            Xác minh OTP
        </h2>

        <p style="text-align:center;color:#666;margin-bottom:22px;">
            Mã OTP đã được gửi đến email:<br>
            <b><?= e($email) ?></b>
        </p>

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <div class="auth-group">

                <label>Mã OTP</label>

                <input
                    class="auth-input"
                    type="text"
                    name="otp"
                    maxlength="6"
                    placeholder="Nhập mã OTP 6 số"
                    required
                >

            </div>

            <button class="auth-btn" type="submit">
                Xác minh OTP
            </button>

        </form>

        <div class="auth-bottom">

            <a href="<?= BASE_URL ?>/auth/forgot_password.php">
                Gửi lại mã OTP
            </a>

        </div>

    </div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>