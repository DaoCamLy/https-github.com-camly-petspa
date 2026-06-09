<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if($email === '' || $password === ''){

        flash('error','Vui lòng nhập đầy đủ email và mật khẩu');

    }else{

        $st = $pdo->prepare("
            SELECT *
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $st->execute([$email]);
        $user = $st->fetch();

        if(!$user){

            flash('error','Tài khoản chưa tồn tại. Vui lòng đăng ký tài khoản mới.');

        }else{

            $lockedUntil = $user['locked_until'] ?? null;

            if(
                $lockedUntil &&
                strtotime($lockedUntil) > time()
            ){

                $remainSeconds = strtotime($lockedUntil) - time();
                $remainMinutes = ceil($remainSeconds / 60);

                flash(
                    'error',
                    'Tài khoản đang bị khóa. Vui lòng thử lại sau khoảng '.$remainMinutes.' phút.'
                );

            }elseif($user['status'] !== 'active'){

                flash(
                    'error',
                    'Tài khoản của bạn đang bị khóa. Vui lòng liên hệ quản trị viên.'
                );

            }elseif(!password_verify($password, $user['password_hash'])){

                $attempts = (int)($user['failed_login_attempts'] ?? 0);
                $attempts++;

                if($attempts >= 5){

                    $lockedTime = date(
                        'Y-m-d H:i:s',
                        time() + 15 * 60
                    );

                    $pdo->prepare("
                        UPDATE users
                        SET
                            failed_login_attempts = 5,
                            locked_until = ?
                        WHERE id = ?
                    ")->execute([
                        $lockedTime,
                        $user['id']
                    ]);

                    flash(
                        'error',
                        'Bạn đã nhập sai 5 lần. Tài khoản bị khóa 15 phút.'
                    );

                }else{

                    $pdo->prepare("
                        UPDATE users
                        SET failed_login_attempts = ?
                        WHERE id = ?
                    ")->execute([
                        $attempts,
                        $user['id']
                    ]);

                    $left = 5 - $attempts;

                    flash(
                        'error',
                        'Mật khẩu không chính xác. Bạn còn '.$left.' lần thử.'
                    );
                }

            }else{

                $pdo->prepare("
                    UPDATE users
                    SET
                        failed_login_attempts = 0,
                        locked_until = NULL
                    WHERE id = ?
                ")->execute([
                    $user['id']
                ]);

                $st = $pdo->prepare("
                    SELECT *
                    FROM users
                    WHERE id = ?
                    LIMIT 1
                ");

                $st->execute([$user['id']]);
                $_SESSION['user'] = $st->fetch();

                if($_SESSION['user']['role'] == 'admin'){
                    redirect('/admin/dashboard.php');
                }

                redirect('/customer/dashboard.php');
            }
        }
    }
}

include __DIR__.'/../includes/header.php';

?>

<link
rel="stylesheet"
href="<?= BASE_URL ?>/assets/css/auth.css"
>

<div class="auth-wrap">

    <div class="auth-card">

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <div class="auth-group">

                <label>Email</label>

                <input
                    class="auth-input"
                    name="email"
                    type="email"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    required
                >

            </div>

            <div class="auth-group">

                <label>Mật khẩu</label>

                <input
                    class="auth-input"
                    type="password"
                    name="password"
                    required
                >

            </div>

            <button class="auth-btn">
                Đăng nhập
            </button>

        </form>

        <div class="auth-bottom">

            Chưa có tài khoản?

            <a href="register.php">
                Đăng ký
            </a>

            <br><br>

            <a href="forgot_password.php">
                Quên mật khẩu
            </a>

        </div>

    </div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>