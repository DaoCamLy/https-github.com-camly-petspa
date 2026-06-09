<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

if(isset($_GET['lock'])){

    $id = (int)$_GET['lock'];

    $pdo->prepare("
        UPDATE users
        SET status = IF(status='active','locked','active')
        WHERE id = ?
        AND role = 'customer'
    ")->execute([$id]);

    flash('success','Đã đổi trạng thái khách hàng');
    redirect('/admin/customers.php');
}



$q = trim($_GET['q'] ?? '');

$st = $pdo->prepare("
    SELECT *
    FROM users
    WHERE role = 'customer'
    AND (
        full_name LIKE ?
        OR email LIKE ?
        OR phone LIKE ?
    )
    ORDER BY id DESC
");

$kw = '%'.$q.'%';

$st->execute([$kw, $kw, $kw]);
$rows = $st->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.customer-page{
    display:flex;
    flex-direction:column;
    gap:22px;
}

.customer-header{
    background:white;
    border-radius:24px;
    padding:26px 30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.customer-header h1{
    margin:0;
    font-size:32px;
    font-weight:800;
}

.customer-header p{
    margin:8px 0 0;
    color:#666;
    font-size:15px;
}

.customer-card{
    background:white;
    border-radius:24px;
    padding:28px 30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.customer-card h2{
    margin:0 0 22px;
    font-size:26px;
    font-weight:800;
}

.customer-form-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:18px;
}

.customer-form-grid label{
    display:block;
    font-size:14px;
    font-weight:700;
    margin-bottom:7px;
    color:#444;
}

.customer-form-grid input{
    width:100%;
    height:48px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:0 14px;
    font-size:14px;
    box-sizing:border-box;
}

.customer-actions{
    margin-top:18px;
}

.customer-actions button{
    height:46px;
    padding:0 24px;
    border:none;
    border-radius:999px;
    background:#6f42c1;
    color:white;
    font-weight:700;
    cursor:pointer;
}

.search-row{
    display:flex;
    gap:12px;
    margin-bottom:20px;
}

.search-row input{
    flex:1;
    height:48px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:0 14px;
}

.search-row button,
.search-row a{
    height:48px;
    padding:0 22px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:999px;
    font-weight:700;
}

.customer-table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
    border-radius:18px;
}

.customer-table th{
    background:#f4edff;
    color:#44256f;
    text-transform:uppercase;
    font-size:13px;
    padding:14px;
    text-align:left;
}

.customer-table td{
    padding:15px 14px;
    border-bottom:1px solid #eef0f6;
    vertical-align:middle;
    font-size:15px;
}

.customer-table tr:last-child td{
    border-bottom:0;
}

.customer-name{
    font-weight:800;
}

.status-active,
.status-locked{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:120px;
    height:34px;
    border-radius:999px;
    font-size:13px;
    font-weight:700;
    color:white;
}

.status-active{
    background:#22c55e;
}

.status-locked{
    background:#ef4444;
}

.customer-empty{
    text-align:center;
    padding:30px;
    color:#777;
}

.lock-link{
    font-weight:700;
    text-decoration:none;
}

@media(max-width:900px){
    .customer-form-grid{
        grid-template-columns:1fr;
    }

    .search-row{
        flex-direction:column;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="customer-page">

    <div class="customer-header">
        <h1>Quản lý khách hàng</h1>
       
    </div>

    

    <div class="customer-card">

        <h2>Danh sách khách hàng</h2>

        <form method="get" class="search-row">

            <input
                name="q"
                value="<?= e($q) ?>"
                placeholder="Tìm theo tên, email hoặc số điện thoại"
            >

            <button type="submit">
                Tìm kiếm
            </button>

            <a class="btn secondary" href="<?= BASE_URL ?>/admin/customers.php">
                Làm mới
            </a>

        </form>

        <table class="customer-table">

            <tr>
                <th>Tên</th>
                <th>Email</th>
                <th>SĐT</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>

            <?php if(!$rows): ?>

                <tr>
                    <td colspan="5" class="customer-empty">
                        Không có khách hàng nào.
                    </td>
                </tr>

            <?php endif; ?>

            <?php foreach($rows as $r): ?>

                <tr>

                    <td>
                        <div class="customer-name">
                            <?= e($r['full_name']) ?>
                        </div>
                    </td>

                    <td><?= e($r['email']) ?></td>

                    <td><?= e($r['phone']) ?></td>

                    <td>
                        <?php if($r['status'] === 'active'): ?>
                            <span class="status-active">Đang hoạt động</span>
                        <?php else: ?>
                            <span class="status-locked">Đã khóa</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <a
                            class="lock-link"
                            href="?lock=<?= $r['id'] ?>"
                            onclick="return appConfirm
                                ? appConfirm('Bạn có chắc muốn đổi trạng thái tài khoản này không?', this.href)
                                : confirm('Bạn có chắc muốn đổi trạng thái tài khoản này không?')"
                        >
                            <?= $r['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
                        </a>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>