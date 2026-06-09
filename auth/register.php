<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if($role !== 'customer'){
        $role = 'customer';
    }

    if($name === ''){

        flash('error','Vui lòng nhập họ tên');

    }elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){

        flash('error','Email không đúng định dạng');

    }elseif(!preg_match('/^0[0-9]{9}$/', $phone)){

        flash('error','Số điện thoại phải có 10 số và bắt đầu bằng 0');

    }elseif(strlen($password) < 6){

        flash('error','Mật khẩu tối thiểu 6 ký tự');

    }elseif($password !== $confirm_password){

        flash('error','Nhập lại mật khẩu không khớp');

    }else{

        $check = $pdo->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $check->execute([$email]);

        if($check->fetch()){

            flash('error','Email này đã có tài khoản. Vui lòng đăng nhập hoặc dùng email khác.');

        }else{

            $pass = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try{

                $st = $pdo->prepare("
                    INSERT INTO users(
                        full_name,
                        email,
                        phone,
                        password_hash,
                        role,
                        status
                    )
                    VALUES(?,?,?,?,?, 'active')
                ");

                $st->execute([
                    $name,
                    $email,
                    $phone,
                    $pass,
                    $role
                ]);

                flash('success','Đăng ký thành công. Vui lòng đăng nhập.');

                redirect('/auth/login.php');

            }catch(PDOException $e){

                flash('error','Không thể đăng ký. Vui lòng kiểm tra lại thông tin.');
            }
        }
    }
}

include __DIR__.'/../includes/header.php';

?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">

<div class="auth-wrap">

    <div class="auth-card">

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <h2 style="text-align:center;margin-bottom:18px;">
                Đăng ký tài khoản
            </h2>

            <input
                type="hidden"
                name="role"
                value="customer"
            >

            <div class="auth-group">

                <label>Họ tên</label>

                <input
                    class="auth-input"
                    name="name"
                    value="<?= e($_POST['name'] ?? '') ?>"
                    required
                >

            </div>

            <div class="auth-group">

                <label>Email</label>

                <input
                    class="auth-input"
                    type="email"
                    name="email"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    required
                >

            </div>

            <div class="auth-group">

                <label>Số điện thoại</label>

                <input
                    class="auth-input"
                    name="phone"
                    value="<?= e($_POST['phone'] ?? '') ?>"
                    placeholder=""
                    required
                >

            </div>

            <div class="auth-group">

                <label>Mật khẩu</label>

                <input
                    class="auth-input"
                    type="password"
                    name="password"
                    placeholder="Tối thiểu 6 ký tự"
                    required
                >

            </div>

            <div class="auth-group">

                <label>Nhập lại mật khẩu</label>

                <input
                    class="auth-input"
                    type="password"
                    name="confirm_password"
                    required
                >

            </div>

            <button class="auth-btn" type="submit">
                Đăng ký
            </button>

        </form>

        <div class="auth-bottom">

            Đã có tài khoản?

            <a href="login.php">
                Đăng nhập
            </a>

        </div>

    </div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>