<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

if(isset($_GET['restore'])){

    $id = (int)$_GET['restore'];

    $pdo->prepare("
        UPDATE pets
        SET archived = 0
        WHERE id = ?
    ")->execute([$id]);

    flash('success','Đã khôi phục thú cưng');

    redirect('/admin/archived_pets.php');
}

$rows = $pdo->query("
    SELECT 
        p.*,
        u.full_name,
        u.email,
        u.phone
    FROM pets p
    JOIN users u ON p.user_id = u.id
    WHERE p.archived = 1
    ORDER BY p.id DESC
")->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="card">

<h1>Thú cưng đã lưu trữ</h1>

<br>

<a class="btn" href="<?= BASE_URL ?>/admin/pets.php">
    ← Quay lại quản lý thú cưng
</a>

<br><br>

<table>

<tr>
    <th>Pet</th>
    <th>Chủ</th>
    <th>Email/SĐT</th>
    <th>Loại/Giống</th>
    <th>Cân nặng</th>
    <th>Ghi chú</th>
    <th>Thao tác</th>
</tr>

<?php if(!$rows): ?>

<tr>
    <td colspan="7" style="text-align:center;color:#777;padding:30px;">
        Chưa có thú cưng nào được lưu trữ.
    </td>
</tr>

<?php endif; ?>

<?php foreach($rows as $r): ?>

<tr>
    <td><?= e($r['name']) ?></td>

    <td><?= e($r['full_name']) ?></td>

    <td>
        <?= e($r['email']) ?><br>
        <?= e($r['phone']) ?>
    </td>

    <td>
        <?= e($r['species']) ?>
        <?php if(!empty($r['breed'])): ?>
            / <?= e($r['breed']) ?>
        <?php endif; ?>
    </td>

    <td><?= e($r['weight']) ?> kg</td>

    <td><?= e($r['note']) ?></td>

    <td>
        <a
            class="btn"
            href="?restore=<?= $r['id'] ?>"
            onclick="return confirm('Khôi phục thú cưng này?')"
        >
            Khôi phục
        </a>
    </td>
</tr>

<?php endforeach; ?>

</table>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>