<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_login();

$uid = current_user()['id'];

if(isset($_GET['delete'])){

    $id = (int)$_GET['delete'];

    $check = $pdo->prepare("
        SELECT COUNT(*)
        FROM bookings
        WHERE pet_id = ?
        AND user_id = ?
    ");

    $check->execute([$id, $uid]);

    if($check->fetchColumn() > 0){

        flash('error','Không thể xóa thú cưng đã có lịch đặt');

    }else{

        $pdo->prepare("
            DELETE FROM pets
            WHERE id = ?
            AND user_id = ?
        ")->execute([$id, $uid]);

        flash('success','Đã xóa thú cưng');
    }

    redirect('/customer/pets.php');
}

$edit = null;

if(isset($_GET['edit'])){

    $st = $pdo->prepare("
        SELECT *
        FROM pets
        WHERE id = ?
        AND user_id = ?
    ");

    $st->execute([(int)$_GET['edit'], $uid]);
    $edit = $st->fetch();
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $species = trim($_POST['species'] ?? '');
    $breed = trim($_POST['breed'] ?? '');
    $weight = (float)($_POST['weight'] ?? 0);
    $note = trim($_POST['note'] ?? '');

    if($name === '' || $species === '' || $weight <= 0){

        flash('error','Vui lòng nhập tên, loại và cân nặng hợp lệ');

    }elseif(!empty($_POST['id'])){

        $pdo->prepare("
            UPDATE pets
            SET name = ?,
                species = ?,
                breed = ?,
                weight = ?,
                note = ?
            WHERE id = ?
            AND user_id = ?
        ")->execute([
            $name,
            $species,
            $breed,
            $weight,
            $note,
            (int)$_POST['id'],
            $uid
        ]);

        flash('success','Đã cập nhật thú cưng');

        redirect('/customer/pets.php');

    }else{

        $pdo->prepare("
            INSERT INTO pets(
                user_id,
                name,
                species,
                breed,
                weight,
                note
            )
            VALUES(?,?,?,?,?,?)
        ")->execute([
            $uid,
            $name,
            $species,
            $breed,
            $weight,
            $note
        ]);

        flash('success','Đã thêm thú cưng');

        redirect('/customer/pets.php');
    }
}

$st = $pdo->prepare("
    SELECT *
    FROM pets
    WHERE user_id = ?
    ORDER BY id DESC
");

$st->execute([$uid]);
$pets = $st->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.pet-page{
    display:flex;
    flex-direction:column;
    gap:24px;
}

.pet-hero{
    background:linear-gradient(135deg,#6f42c1,#9b5de5);
    color:white;
    border-radius:28px;
    padding:34px;
    position:relative;
    overflow:hidden;
    box-shadow:0 16px 38px rgba(111,66,193,.22);
}

.pet-hero:after{
    content:"🐶🐱";
    position:absolute;
    right:35px;
    bottom:-25px;
    font-size:125px;
    opacity:.18;
}

.pet-hero h1{
    margin:0;
    font-size:38px;
    font-weight:900;
}

.pet-hero p{
    margin-top:8px;
    font-size:17px;
    opacity:.95;
}

.pet-form-card,
.pet-list-card{
    background:white;
    border-radius:26px;
    padding:30px;
    box-shadow:0 14px 34px rgba(15,23,42,.08);
}

.pet-form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:18px;
}

.pet-form-grid .full{
    grid-column:1 / -1;
}

.pet-form-grid label{
    font-weight:800;
    display:block;
    margin-bottom:7px;
}

.pet-form-grid input,
.pet-form-grid textarea{
    width:100%;
    border-radius:16px;
    border:1px solid #e5e7eb;
    padding:12px 15px;
    min-height:48px;
}

.pet-form-grid textarea{
    min-height:95px;
}

.pet-actions{
    margin-top:22px;
    display:flex;
    gap:12px;
    flex-wrap:wrap;
}

.pet-table td,
.pet-table th{
    vertical-align:middle;
}

.pet-name{
    font-weight:900;
    font-size:17px;
}

.pet-chip{
    display:inline-block;
    padding:7px 12px;
    border-radius:999px;
    background:#f4edff;
    color:#6f42c1;
    font-weight:800;
}

.pet-empty{
    text-align:center;
    padding:35px;
    color:#777;
}

@media(max-width:900px){
    .pet-form-grid{
        grid-template-columns:1fr;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="pet-page">

    <div class="pet-hero">
        <h1>🐾 Quản lý thú cưng</h1>
       
    </div>

    <div class="pet-form-card">

        <h2><?= $edit ? 'Sửa thông tin thú cưng' : 'Thêm thú cưng mới' ?></h2>

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= csrf_token() ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= e($edit['id'] ?? '') ?>"
            >

            <div class="pet-form-grid">

                <div>
                    <label>Tên thú cưng</label>
                    <input
                        name="name"
                        value="<?= e($edit['name'] ?? '') ?>"
                        placeholder=""
                        required
                    >
                </div>

                <div>
                    <label>Loại</label>
                    <input
                        name="species"
                        value="<?= e($edit['species'] ?? '') ?>"
                        placeholder=""
                        required
                    >
                </div>

                <div>
                    <label>Giống</label>
                    <input
                        name="breed"
                        value="<?= e($edit['breed'] ?? '') ?>"
                        placeholder=""
                    >
                </div>

                <div>
                    <label>Cân nặng (kg)</label>
                    <input
                        type="number"
                        step="0.1"
                        min="0.1"
                        name="weight"
                        value="<?= e($edit['weight'] ?? '') ?>"
                        placeholder="Ví dụ: 5.5"
                        required
                    >
                </div>

                <div class="full">
                    <label>Ghi chú</label>
                    <textarea
                        name="note"
                        placeholder=""
                    ><?= e($edit['note'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="pet-actions">

                <button type="submit">
                    <?= $edit ? 'Cập nhật' : 'Lưu thú cưng' ?>
                </button>

                <?php if($edit): ?>

                    <a
                        class="btn secondary"
                        href="<?= BASE_URL ?>/customer/pets.php"
                    >
                        Hủy sửa
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </div>

    <div class="pet-list-card">

        <h2>Danh sách Pet</h2>

        <table class="pet-table">

            <tr>
                <th>Pet</th>
                <th>Thông tin</th>
                <th>Cân nặng</th>
                <th>Ghi chú</th>
                <th>Thao tác</th>
            </tr>

            <?php if(!$pets): ?>

                <tr>
                    <td colspan="5" class="pet-empty">
                        🐾 Bạn chưa thêm thú cưng nào.
                    </td>
                </tr>

            <?php endif; ?>

            <?php foreach($pets as $p): ?>

                <tr>

                    <td>
                        <div class="pet-name">
                            🐾 <?= e($p['name']) ?>
                        </div>
                    </td>

                    <td>
                        <?= e($p['species']) ?>
                        <?php if(!empty($p['breed'])): ?>
                            / <?= e($p['breed']) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <span class="pet-chip">
                            <?= e($p['weight']) ?> kg
                        </span>
                    </td>

                    <td>
                        <?= $p['note'] ? e($p['note']) : '<span style="color:#999;">Không có</span>' ?>
                    </td>

                    <td>
                        <a
                            href="?edit=<?= $p['id'] ?>"
                            style="font-weight:bold;"
                        >
                            Sửa
                        </a>

                        

                        <a
                            href="?delete=<?= $p['id'] ?>"
                            onclick="return confirm('Bạn có chắc muốn xóa thú cưng này không?')"
                            style="color:red;font-weight:bold;"
                        >
                            Xóa
                        </a>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>