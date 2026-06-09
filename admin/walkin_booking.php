<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$services = $pdo->query("
    SELECT *
    FROM services
    WHERE is_active = 1
    ORDER BY name
")->fetchAll();

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $pet_name = trim($_POST['pet_name'] ?? '');
    $species = trim($_POST['species'] ?? '');
    $breed = trim($_POST['breed'] ?? '');
    $weight = (float)($_POST['weight'] ?? 0);
    $note = trim($_POST['note'] ?? '');

    $service_id = (int)($_POST['service_id'] ?? 0);

    if($full_name === '' || $phone === ''){

        flash('error','Vui lòng nhập tên và số điện thoại khách hàng');

    }elseif($pet_name === '' || $species === '' || $weight <= 0){

        flash('error','Vui lòng nhập đầy đủ thông tin thú cưng hợp lệ');

    }elseif(!$service_id){

        flash('error','Vui lòng chọn dịch vụ');

    }else{

        $pdo->beginTransaction();

        try{

            /*
                1. Tìm khách theo số điện thoại
            */
            $st = $pdo->prepare("
                SELECT *
                FROM users
                WHERE phone = ?
                LIMIT 1
            ");

            $st->execute([$phone]);
            $user = $st->fetch();

            /*
                2. Nếu chưa có khách thì tạo tài khoản khách tự động
            */
            if(!$user){

                if($email === ''){
                    $email = 'walkin_'.$phone.'@petspa.local';
                }

                $password = password_hash('123456', PASSWORD_DEFAULT);

                $pdo->prepare("
                    INSERT INTO users(
                        full_name,
                        phone,
                        email,
                        password_hash,
                        role,
                        status
                    )
                    VALUES(?,?,?,?, 'customer', 'active')
                ")->execute([
                    $full_name,
                    $phone,
                    $email,
                    $password
                ]);

                $user_id = $pdo->lastInsertId();

            }else{

                $user_id = $user['id'];
            }

            /*
                3. Thêm pet cho khách
            */
            $pdo->prepare("
                INSERT INTO pets(
                    user_id,
                    name,
                    species,
                    breed,
                    weight,
                    note,
                    archived
                )
                VALUES(?,?,?,?,?,?,0)
            ")->execute([
                $user_id,
                $pet_name,
                $species,
                $breed,
                $weight,
                $note
            ]);

            $pet_id = $pdo->lastInsertId();

            /*
                4. Lấy dịch vụ
            */
            $st = $pdo->prepare("
                SELECT *
                FROM services
                WHERE id = ?
                AND is_active = 1
                LIMIT 1
            ");

            $st->execute([$service_id]);
            $service = $st->fetch();

            if(!$service){
                throw new Exception('Dịch vụ không hợp lệ');
            }

            /*
                5. Tính giá
            */
            $price = calc_price(
                $service['base_price'],
                $weight
            );

            $code = booking_code();

            /*
                6. Tạo lịch tại quầy
                Vì khách đã mang pet đến, để trạng thái là in_progress
            */
            $pdo->prepare("
                INSERT INTO bookings(
                    code,
                    user_id,
                    pet_id,
                    service_id,
                    appointment_date,
                    appointment_time,
                    total_price,
                    surcharge,
                    status
                )
                VALUES(?,?,?,?,?,?,?,?, 'in_progress')
            ")->execute([
                $code,
                $user_id,
                $pet_id,
                $service_id,
                date('Y-m-d'),
                date('H:i:s'),
                $price['total'],
                $price['surcharge']
            ]);

            $pdo->commit();

            flash('success','Đã tiếp nhận khách tại quầy. Mã lịch: '.$code);

            redirect('/admin/bookings.php');

        }catch(Exception $e){

            $pdo->rollBack();

            flash('error','Có lỗi xảy ra: '.$e->getMessage());
        }
    }
}

include __DIR__.'/../includes/header.php';

?>

<style>
.walkin-page{
    max-width:900px;
    margin:0 auto;
}

.walkin-card{
    background:#fff;
    border-radius:24px;
    padding:30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.walkin-card h1{
    margin:0 0 8px;
    font-size:32px;
    font-weight:800;
}

.walkin-card p{
    margin:0 0 24px;
    color:#666;
}

.walkin-section{
    border-top:1px solid #eee;
    padding-top:22px;
    margin-top:22px;
}

.walkin-section:first-of-type{
    border-top:0;
    padding-top:0;
    margin-top:0;
}

.walkin-section h2{
    margin:0 0 16px;
    font-size:22px;
    font-weight:800;
}

.walkin-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
}

.walkin-group.full{
    grid-column:1 / -1;
}

.walkin-group label{
    display:block;
    font-size:14px;
    font-weight:800;
    color:#444;
    margin-bottom:7px;
}

.walkin-group input,
.walkin-group select,
.walkin-group textarea{
    width:100%;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:12px 14px;
    box-sizing:border-box;
    font-size:14px;
}

.walkin-group input,
.walkin-group select{
    height:48px;
}

.walkin-group textarea{
    min-height:90px;
    resize:vertical;
}

.walkin-note{
    margin-top:10px;
    padding:12px 14px;
    border-radius:14px;
    background:#f8f7ff;
    color:#666;
    font-size:13px;
    line-height:1.6;
}

.walkin-actions{
    margin-top:24px;
    display:flex;
    gap:12px;
}

.walkin-actions button{
    height:46px;
    padding:0 24px;
    border:0;
    border-radius:999px;
    background:#6f42c1;
    color:#fff;
    font-weight:800;
    cursor:pointer;
}

@media(max-width:800px){
    .walkin-grid{
        grid-template-columns:1fr;
    }

    .walkin-group.full{
        grid-column:auto;
    }

    .walkin-card{
        padding:24px;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="walkin-page">

    <div class="walkin-card">

        <h1>Tiếp nhận tại quầy</h1>

       

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <div class="walkin-section">

                <h2>Thông tin khách hàng</h2>

                <div class="walkin-grid">

                    <div class="walkin-group">
                        <label>Họ tên khách</label>
                        <input
                            name="full_name"
                            required
                            placeholder=""
                        >
                    </div>

                    <div class="walkin-group">
                        <label>Số điện thoại</label>
                        <input
                            name="phone"
                            required
                            placeholder=""
                        >
                    </div>

                    <div class="walkin-group full">
                        <label>Email</label>
                        <input
                            type="email"
                            name="email"
                            placeholder=""
                        >

                        <div class="walkin-note">
                            Nếu khách chưa có tài khoản và không cung cấp email,
                            hệ thống sẽ tự tạo email nội bộ dạng walkin_sodienthoai@petspa.local.
                            Mật khẩu mặc định là 123456.
                        </div>
                    </div>

                </div>

            </div>

            <div class="walkin-section">

                <h2>Thông tin thú cưng</h2>

                <div class="walkin-grid">

                    <div class="walkin-group">
                        <label>Tên pet</label>
                        <input
                            name="pet_name"
                            required
                            placeholder=""
                        >
                    </div>

                    <div class="walkin-group">
                        <label>Loài</label>
                        <input
                            name="species"
                            required
                            placeholder=""
                        >
                    </div>

                    <div class="walkin-group">
                        <label>Giống</label>
                        <input
                            name="breed"
                            placeholder=""
                        >
                    </div>

                    <div class="walkin-group">
                        <label>Cân nặng</label>
                        <input
                            type="number"
                            step="0.1"
                            min="0.1"
                            name="weight"
                            required
                            placeholder="Ví dụ: 5.5"
                        >
                    </div>

                    <div class="walkin-group full">
                        <label>Ghi chú</label>
                        <textarea
                            name="note"
                            placeholder=""
                        ></textarea>
                    </div>

                </div>

            </div>

            <div class="walkin-section">

                <h2>Dịch vụ sử dụng</h2>

                <div class="walkin-grid">

                    <div class="walkin-group full">
                        <label>Chọn dịch vụ</label>

                        <select name="service_id" required>

                            <option value="">
                                -- Chọn dịch vụ --
                            </option>

                            <?php foreach($services as $s): ?>

                                <option value="<?= $s['id'] ?>">
                                    <?= e($s['name']) ?>
                                    -
                                    <?= money($s['base_price']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <div class="walkin-note">
                            Nếu pet trên 10kg, hệ thống tự cộng phụ thu 20%
                            giống quy tắc đặt lịch online.
                        </div>
                    </div>

                </div>

            </div>

            <div class="walkin-actions">

                <button type="submit">
                    Tiếp nhận khách
                </button>

                <a
                    href="<?= BASE_URL ?>/admin/bookings.php"
                    class="btn secondary"
                >
                    Quay lại lịch hẹn
                </a>

            </div>

        </form>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>