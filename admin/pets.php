<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$q = trim($_GET['q'] ?? '');
$edit = null;

/*
|--------------------------------------------------------------------------
| LƯU TRỮ THÚ CƯNG
|--------------------------------------------------------------------------
*/
if(isset($_GET['archive'])){

    $id = (int)$_GET['archive'];

    $pdo->prepare("
        UPDATE pets
        SET archived = 1
        WHERE id = ?
    ")->execute([$id]);

    flash('success','Đã lưu trữ thú cưng');
    redirect('/admin/pets.php');
}

/*
|--------------------------------------------------------------------------
| LẤY THÚ CƯNG CẦN SỬA
|--------------------------------------------------------------------------
*/
if(isset($_GET['edit'])){

    $id = (int)$_GET['edit'];

    $st = $pdo->prepare("
        SELECT
            p.*,
            u.full_name,
            u.email,
            u.phone
        FROM pets p
        JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
        LIMIT 1
    ");

    $st->execute([$id]);
    $edit = $st->fetch();
}

/*
|--------------------------------------------------------------------------
| CẬP NHẬT THÚ CƯNG
|--------------------------------------------------------------------------
*/
if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $id = (int)$_POST['id'];
    $name = trim($_POST['name'] ?? '');
    $species = trim($_POST['species'] ?? '');
    $breed = trim($_POST['breed'] ?? '');
    $weight = (float)($_POST['weight'] ?? 0);
    $note = trim($_POST['note'] ?? '');

    if($name === '' || $species === '' || $weight <= 0){

        flash('error','Vui lòng nhập đầy đủ thông tin hợp lệ');

    }else{

        $pdo->prepare("
            UPDATE pets
            SET
                name = ?,
                species = ?,
                breed = ?,
                weight = ?,
                note = ?
            WHERE id = ?
        ")->execute([
            $name,
            $species,
            $breed,
            $weight,
            $note,
            $id
        ]);

        flash('success','Đã cập nhật thú cưng');
        redirect('/admin/pets.php');
    }
}

/*
|--------------------------------------------------------------------------
| DANH SÁCH THÚ CƯNG
|--------------------------------------------------------------------------
*/
$st = $pdo->prepare("
    SELECT
        p.*,
        u.full_name,
        u.email,
        u.phone
    FROM pets p
    JOIN users u ON p.user_id = u.id
    WHERE
        (p.archived IS NULL OR p.archived = 0)
        AND u.phone LIKE ?
    ORDER BY p.id DESC
");

$st->execute(['%'.$q.'%']);
$rows = $st->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.pet-admin-card{
    background:#fff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.pet-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    margin-bottom:18px;
}

.pet-header h1{
    margin:0;
    font-size:34px;
}

.search-box{
    display:flex;
    gap:12px;
    margin-bottom:22px;
}

.search-box input{
    flex:1;
}

.pet-table{
    width:100%;
}

.pet-table th{
    background:#f4edff;
    color:#44256f;
}

.pet-table td,
.pet-table th{
    padding:15px;
    vertical-align:middle;
}

.owner{
    line-height:1.55;
    color:#555;
}

.pet-name{
    font-weight:800;
}

.pet-note{
    max-width:230px;
    color:#555;
    line-height:1.5;
}

.action-box{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}

.btn-small{
    padding:9px 15px;
    border-radius:999px;
    font-weight:800;
    display:inline-block;
    text-decoration:none;
    border:0;
    cursor:pointer;
}

.btn-detail{
    background:#eef2ff;
    color:#4338ca;
}

.btn-edit{
    background:#6f42c1;
    color:white;
}

.btn-archive{
    background:#eee;
    color:#444;
}

.edit-form-card{
    background:#fff;
    border-radius:24px;
    padding:28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
    margin-bottom:24px;
}

.edit-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
}

.edit-grid .full{
    grid-column:1 / -1;
}

.edit-grid label{
    font-weight:800;
    display:block;
    margin-bottom:7px;
}

.edit-grid input,
.edit-grid textarea{
    width:100%;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:12px 14px;
}

.edit-grid textarea{
    min-height:90px;
}

.edit-actions{
    margin-top:18px;
    display:flex;
    gap:10px;
}

.detail-box{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.35);
    z-index:9999;
    align-items:center;
    justify-content:center;
}

.detail-card{
    background:#fff;
    width:440px;
    border-radius:22px;
    padding:28px;
    box-shadow:0 20px 60px rgba(0,0,0,.18);
}

.detail-card h2{
    margin-top:0;
}

.detail-card p{
    margin:10px 0;
    color:#444;
    line-height:1.5;
}

@media(max-width:900px){
    .search-box,
    .pet-header{
        flex-direction:column;
        align-items:stretch;
    }

    .edit-grid{
        grid-template-columns:1fr;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div>

    <?php if($edit): ?>

        <div class="edit-form-card">

            <h2>Sửa thú cưng</h2>

            <form method="post">

                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= e($edit['id']) ?>">

                <div class="edit-grid">

                    <div>
                        <label>Tên thú cưng</label>
                        <input
                            name="name"
                            value="<?= e($edit['name']) ?>"
                        >
                    </div>

                    <div>
                        <label>Cân nặng (kg)</label>
                        <input
                            type="number"
                            step="0.1"
                            min="0.1"
                            name="weight"
                            value="<?= e($edit['weight']) ?>"
                        >
                    </div>

                    <div>
                        <label>Loại</label>
                        <input
                            name="species"
                            value="<?= e($edit['species']) ?>"
                        >
                    </div>

                    <div>
                        <label>Giống</label>
                        <input
                            name="breed"
                            value="<?= e($edit['breed']) ?>"
                        >
                    </div>

                    <div class="full">
                        <label>Ghi chú</label>
                        <textarea name="note"><?= e($edit['note']) ?></textarea>
                    </div>

                </div>

                <div class="edit-actions">

                    <button type="submit">
                        Lưu thay đổi
                    </button>

                    <a class="btn secondary" href="<?= BASE_URL ?>/admin/pets.php">
                        Hủy
                    </a>

                </div>

            </form>

        </div>

    <?php endif; ?>

    <div class="pet-admin-card">

        <div class="pet-header">

            <h1>Quản lý thú cưng</h1>

            <a class="btn secondary" href="<?= BASE_URL ?>/admin/archived_pets.php">
                Xem thú cưng lưu trữ
            </a>

        </div>

        <form method="get" class="search-box">

            <input
                name="q"
                value="<?= e($q) ?>"
                placeholder="Tìm theo số điện thoại chủ"
            >

            <button type="submit">
                Tìm kiếm
            </button>

            <a class="btn secondary" href="<?= BASE_URL ?>/admin/pets.php">
                Làm mới
            </a>

        </form>

        <table class="pet-table">

            <tr>
                <th>Pet</th>
                <th>Chủ</th>
                <th>Email/SĐT</th>
                <th>Loại/Giống</th>
                <th>Cân nặng</th>
               <th>Thao tác</th>
            </tr>

            <?php if(!$rows): ?>

                <tr>
                    <td colspan="6" style="text-align:center;color:#777;padding:30px;">
                        Không có thú cưng nào.
                    </td>
                </tr>

            <?php endif; ?>

            <?php foreach($rows as $r): ?>

                <tr>

                    <td>
                        <div class="pet-name">
                            <?= e($r['name']) ?>
                        </div>
                    </td>

                    <td>
                        <b><?= e($r['full_name']) ?></b>
                    </td>

                    <td>
                        <div class="owner">
                            <?= e($r['email']) ?><br>
                            <?= e($r['phone']) ?>
                        </div>
                    </td>

                    <td>
                        <?= e($r['species']) ?>
                        <?php if(!empty($r['breed'])): ?>
                            / <?= e($r['breed']) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= e($r['weight']) ?> kg
                    </td>

                    

                    <td>
                        <div class="action-box">

                            <button
                                type="button"
                                class="btn-small btn-detail"
                                onclick="showPetDetail(
                                    '<?= e($r['name']) ?>',
                                    '<?= e($r['full_name']) ?>',
                                    '<?= e($r['email']) ?>',
                                    '<?= e($r['phone']) ?>',
                                    '<?= e($r['species']) ?>',
                                    '<?= e($r['breed']) ?>',
                                    '<?= e($r['weight']) ?>',
                                    '<?= e($r['note']) ?>'
                                )"
                            >
                                Chi tiết
                            </button>

                            <a
                                class="btn-small btn-edit"
                                href="?edit=<?= $r['id'] ?>"
                            >
                                Sửa
                            </a>

                            <a
                                href="?archive=<?= $r['id'] ?>"
                                class="btn-small btn-archive"
                                onclick="return appConfirm
                                    ? appConfirm('Bạn có chắc muốn lưu trữ thú cưng này không?', this.href)
                                    : confirm('Bạn có chắc muốn lưu trữ thú cưng này không?')"
                            >
                                Lưu trữ
                            </a>

                        </div>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</div>

</div>

<div id="petDetailBox" class="detail-box">

    <div class="detail-card">

        <h2>Chi tiết thú cưng</h2>

        <div id="petDetailContent"></div>

        <br>

        <button type="button" onclick="closePetDetail()">
            Đóng
        </button>

    </div>

</div>

<script>
function showPetDetail(name, owner, email, phone, species, breed, weight, note){

    document.getElementById('petDetailContent').innerHTML =
        '<p><b>Tên pet:</b> '+name+'</p>' +
        '<p><b>Chủ:</b> '+owner+'</p>' +
        '<p><b>Email:</b> '+email+'</p>' +
        '<p><b>SĐT:</b> '+phone+'</p>' +
        '<p><b>Loại:</b> '+species+'</p>' +
        '<p><b>Giống:</b> '+breed+'</p>' +
        '<p><b>Cân nặng:</b> '+weight+' kg</p>' +
        '<p><b>Ghi chú:</b><br>'+note+'</p>';

    document.getElementById('petDetailBox').style.display = 'flex';
}

function closePetDetail(){
    document.getElementById('petDetailBox').style.display = 'none';
}
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>