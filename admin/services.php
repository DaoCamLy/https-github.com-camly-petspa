<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

/* XÓA */
if(isset($_GET['delete'])){

    $id = (int)$_GET['delete'];

    $check = $pdo->prepare("
        SELECT COUNT(*)
        FROM bookings
        WHERE service_id = ?
    ");

    $check->execute([$id]);

    if($check->fetchColumn()){
        flash('error','Không thể xóa vì đã có lịch đặt');
    }else{
        $pdo->prepare("
            DELETE FROM services
            WHERE id = ?
        ")->execute([$id]);

        flash('success','Đã xóa dịch vụ');
    }

    redirect('/admin/services.php');
}

/* ẨN */
if(isset($_GET['hide'])){

    $pdo->prepare("
        UPDATE services
        SET is_active = 0
        WHERE id = ?
    ")->execute([(int)$_GET['hide']]);

    redirect('/admin/services.php');
}

/* KHÔI PHỤC */
if(isset($_GET['restore'])){

    $pdo->prepare("
        UPDATE services
        SET is_active = 1
        WHERE id = ?
    ")->execute([(int)$_GET['restore']]);

    redirect('/admin/services.php');
}

/* SỬA */
$edit = null;

if(isset($_GET['edit'])){

    $st = $pdo->prepare("
        SELECT *
        FROM services
        WHERE id = ?
    ");

    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}

/* LƯU */
if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? 'Khác');
    $price = (float)($_POST['base_price'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    $process = trim($_POST['process'] ?? '');
    $reminder_days = (int)($_POST['reminder_days'] ?? 30);

    if($name === '' || $price <= 0){

        flash('error','Vui lòng nhập tên dịch vụ và giá hợp lệ');

    }elseif($reminder_days <= 0){

        flash('error','Số ngày nhắc lại phải lớn hơn 0');

    }else{

        if($id){

            $pdo->prepare("
                UPDATE services
                SET
                    name = ?,
                    category = ?,
                    base_price = ?,
                    description = ?,
                    process = ?,
                    reminder_days = ?
                WHERE id = ?
            ")->execute([
                $name,
                $category,
                $price,
                $desc,
                $process,
                $reminder_days,
                $id
            ]);

        }else{

            $pdo->prepare("
                INSERT INTO services(
                    name,
                    category,
                    base_price,
                    description,
                    process,
                    reminder_days,
                    is_active
                )
                VALUES(?,?,?,?,?,?,1)
            ")->execute([
                $name,
                $category,
                $price,
                $desc,
                $process,
                $reminder_days
            ]);
        }

        flash('success','Đã lưu dịch vụ');
        redirect('/admin/services.php');
    }
}

$rows = $pdo->query("
    SELECT *
    FROM services
    ORDER BY category, name
")->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.service-page{
    display:flex;
    flex-direction:column;
    gap:22px;
}

.service-header{
    background:white;
    border-radius:24px;
    padding:26px 30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.service-header h1{
    margin:0;
    font-size:32px;
    font-weight:800;
}

.service-card{
    background:white;
    border-radius:24px;
    padding:28px 30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.service-card h2{
    margin:0 0 22px;
    font-size:26px;
    font-weight:800;
}

.service-form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:18px;
}

.service-form-grid .full{
    grid-column:1 / -1;
}

.service-form label{
    display:block;
    font-weight:700;
    font-size:14px;
    margin-bottom:7px;
    color:#444;
}

.service-form input,
.service-form select,
.service-form textarea{
    width:100%;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:12px 14px;
    font-size:14px;
    background:#fff;
    box-sizing:border-box;
}

.service-form input,
.service-form select{
    height:48px;
}

.service-form textarea{
    min-height:90px;
    resize:vertical;
}

.service-actions{
    margin-top:18px;
    display:flex;
    gap:10px;
    align-items:center;
}

.service-actions button{
    height:46px;
    padding:0 24px;
    border:none;
    border-radius:999px;
    background:#6f42c1;
    color:white;
    font-weight:700;
    cursor:pointer;
}

.service-table-wrap{
    width:100%;
    overflow-x:auto;
}

.service-table{
    width:100%;
    min-width:900px;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:18px;
}

.service-table th{
    background:#f4edff;
    color:#44256f;
    text-transform:uppercase;
    font-size:13px;
    padding:14px;
    text-align:left;
}

.service-table td{
    padding:15px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.service-table tr:last-child td{
    border-bottom:0;
}

.service-name{
    font-weight:800;
}

.service-category{
    display:inline-block;
    padding:7px 12px;
    border-radius:999px;
    background:#f6f1ff;
    color:#6f42c1;
    font-weight:700;
    font-size:13px;
}

.service-status.active{
    color:#16a34a;
    font-weight:700;
}

.service-status.hidden{
    color:#777;
    font-weight:700;
}

.service-row-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}

.service-row-actions a{
    font-weight:700;
    text-decoration:none;
}

.service-row-actions .delete{
    color:red;
}

.empty-row{
    text-align:center;
    color:#777;
    padding:30px;
}

@media(max-width:900px){
    .service-form-grid{
        grid-template-columns:1fr;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="service-page">

    <div class="service-header">
        <h1>Quản lý dịch vụ</h1>
    </div>

    <div class="service-card">

        <h2><?= $edit ? 'Sửa dịch vụ' : 'Thêm dịch vụ' ?></h2>

        <form method="post" class="service-form">

            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

            <div class="service-form-grid">

                <div>
                    <label>Tên dịch vụ</label>
                    <input
                        name="name"
                        value="<?= e($edit['name'] ?? '') ?>"
                        placeholder="Ví dụ: Tắm vệ sinh"
                        required
                    >
                </div>

                <div>
                    <label>Danh mục</label>
                    <select name="category">
                        <?php
                            $cats = [
                                'Tắm vệ sinh',
                                'Cắt tỉa',
                                'Spa',
                                'Combo',
                                'Tai / Móng'
                            ];

                            $currentCat = $edit['category'] ?? 'Tắm vệ sinh';
                        ?>

                        <?php foreach($cats as $cat): ?>
                            <option
                                value="<?= e($cat) ?>"
                                <?= $currentCat === $cat ? 'selected' : '' ?>
                            >
                                <?= e($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Giá gốc (VNĐ)</label>
                    <input
                        type="number"
                        name="base_price"
                        min="0"
                        step="1000"
                        value="<?= e((int)($edit['base_price'] ?? 0)) ?>"
                        required
                    >
                </div>

                <div>
                    <label>Số ngày nhắc lại</label>
                    <input
                        type="number"
                        name="reminder_days"
                        min="1"
                        value="<?= e((int)($edit['reminder_days'] ?? 30)) ?>"
                        required
                    >
                </div>

                <div>
                    <label>Trạng thái</label>
                    <input
                        value="<?= $edit ? (($edit['is_active'] ?? 1) ? 'Đang hoạt động' : 'Đã ẩn') : 'Đang hoạt động' ?>"
                        readonly
                    >
                </div>

                <div>
                    <label>Ghi chú nhắc lại</label>
                    <input
                        value="Sau khi hoàn thành dịch vụ, hệ thống sẽ nhắc khách sau số ngày đã nhập"
                        readonly
                    >
                </div>

                <div class="full">
                    <label>Mô tả dịch vụ</label>
                    <textarea
                        name="description"
                        placeholder="Nhập mô tả ngắn về dịch vụ"
                    ><?= e($edit['description'] ?? '') ?></textarea>
                </div>

                <div class="full">
                    <label>Quy trình dịch vụ</label>
                    <textarea
                        name="process"
                        placeholder="Nhập quy trình thực hiện dịch vụ"
                    ><?= e($edit['process'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="service-actions">

                <button type="submit">
                    Lưu dịch vụ
                </button>

                <?php if($edit): ?>
                    <a class="btn secondary" href="<?= BASE_URL ?>/admin/services.php">
                        Hủy sửa
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </div>

    <div class="service-card">

        <h2>Danh sách dịch vụ</h2>

        <div class="service-table-wrap">

            <table class="service-table">

                <tr>
                    <th>Tên</th>
                    <th>Danh mục</th>
                    <th>Giá</th>
                    <th>Nhắc lại</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>

                <?php if(!$rows): ?>

                    <tr>
                        <td colspan="6" class="empty-row">
                            Chưa có dịch vụ nào.
                        </td>
                    </tr>

                <?php endif; ?>

                <?php foreach($rows as $r): ?>

                    <tr>

                        <td>
                            <div class="service-name">
                                <?= e($r['name']) ?>
                            </div>
                        </td>

                        <td>
                            <span class="service-category">
                                <?= e($r['category'] ?: 'Khác') ?>
                            </span>
                        </td>

                        <td>
                            <?= money($r['base_price']) ?>
                        </td>

                        <td>
                            <?= e($r['reminder_days'] ?? 30) ?> ngày
                        </td>

                        <td>
                            <?php if($r['is_active']): ?>
                                <span class="service-status active">Đang hoạt động</span>
                            <?php else: ?>
                                <span class="service-status hidden">Đã ẩn</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="service-row-actions">

                                <a href="?edit=<?= $r['id'] ?>">
                                    Sửa
                                </a>

                                <?php if($r['is_active']): ?>

                                    <a href="?hide=<?= $r['id'] ?>">
                                        Ẩn
                                    </a>

                                    <a
                                        href="?delete=<?= $r['id'] ?>"
                                        class="delete"
                                        onclick="return appConfirm
                                            ? appConfirm('Bạn có chắc muốn xóa dịch vụ này không?', this.href)
                                            : confirm('Bạn có chắc muốn xóa dịch vụ này không?')"
                                    >
                                        Xóa
                                    </a>

                                <?php else: ?>

                                    <a href="?restore=<?= $r['id'] ?>">
                                        Khôi phục
                                    </a>

                                <?php endif; ?>

                            </div>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>