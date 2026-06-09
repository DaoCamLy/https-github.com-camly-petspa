<?php

require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/functions.php';

$q = trim($_GET['q'] ?? '');

if($q !== ''){

    $kw = '%'.$q.'%';

    $st = $pdo->prepare("
        SELECT *
        FROM services
        WHERE is_active = 1
AND (
    name LIKE ?
    OR description LIKE ?
    OR category LIKE ?
)
        ORDER BY category, name
    ");

    $st->execute([
        $kw,
        $kw,
        $kw
    ]);

}else{

    $st = $pdo->query("
        SELECT *
        FROM services
        WHERE is_active = 1
        ORDER BY category, name
    ");
}

$services = $st->fetchAll();

$groups = [];

foreach($services as $s){

    $cat = $s['category'] ?? 'Khác';

    if($cat === ''){
        $cat = 'Khác';
    }

    $groups[$cat][] = $s;
}

include __DIR__.'/includes/header.php';

?>

<style>
.service-hero{
    background:linear-gradient(135deg,#6f42c1,#8b5cf6);
    color:white;
    border-radius:28px;
    padding:34px;
    margin-bottom:24px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 16px 38px rgba(111,66,193,.22);
}

.service-hero h1{
    margin:0;
    font-size:38px;
    font-weight:900;
}

.service-hero p{
    margin:8px 0 0;
    opacity:.95;
}

.service-hero .icon{
    font-size:90px;
    opacity:.85;
}

.search-service{
background:white;
padding:20px;
border-radius:22px;

display:flex;
align-items:center;

gap:14px;

box-shadow:
0 10px 28px rgba(15,23,42,.08);

margin-bottom:28px;
}

.search-service input{
flex:1;

height:58px;

padding:0 20px;

border-radius:999px;
}
.search-service button,
.search-service a{

height:52px;

min-width:120px;

padding:0 22px;

display:flex;

align-items:center;

justify-content:center;

border-radius:999px;

font-size:15px;

font-weight:700;

box-sizing:border-box;

text-decoration:none;

}
.search-service button{

background:#6f42c1;

color:white;

border:none;

}

.search-service a{

background:white;

border:1px solid #e5e7eb;

color:#6f42c1;

}
.category-block{
    margin-bottom:34px;
}

.category-title{
    font-size:28px;
    font-weight:900;
    margin-bottom:16px;
    display:flex;
    align-items:center;
    gap:10px;
}

.service-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
    gap:20px;
}

.service-card{
    background:white;
    border-radius:24px;
    padding:24px;
    box-shadow:0 12px 30px rgba(15,23,42,.08);
    transition:.2s;
}

.service-card:hover{
    transform:translateY(-4px);
}

.service-card h3{
    font-size:22px;
    margin-bottom:10px;
}

.service-desc{
    color:#555;
    min-height:48px;
    line-height:1.5;
}

.service-price{
    color:#6f42c1;
    font-size:28px;
    font-weight:900;
    margin:14px 0;
}

.service-note{
    font-size:14px;
    color:#777;
    margin-bottom:18px;
}

.empty-service{
    background:white;
    border-radius:22px;
    padding:30px;
    text-align:center;
    color:#777;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

@media(max-width:900px){
    .service-hero .icon{
        display:none;
    }

    .search-service{
        flex-direction:column;
    }

    .search-service a{
        padding:14px;
    }
}
</style>

<div class="service-hero">

    <div>
        <h1>🐾 Bảng giá dịch vụ</h1>
        <p>Chọn gói chăm sóc phù hợp cho thú cưng của bạn.</p>
    </div>

    <div class="icon">
        🐶🐱✨
    </div>

</div>

<form
    method="get"
    class="search-service"
>

    <input
        id="searchInput"
        type="text"
        name="q"
        placeholder="Gõ tên dịch vụ hoặc danh mục..."
        value="<?= e($q) ?>"
        autocomplete="off"
    >

    <button type="submit">
        Tìm kiếm
    </button>

    <a href="<?= BASE_URL ?>/services.php">
        Làm mới
    </a>

</form>

<?php if(!$services): ?>

    <div class="empty-service">
        Không tìm thấy dịch vụ phù hợp.
    </div>

<?php endif; ?>

<?php foreach($groups as $category => $items): ?>

    <div class="category-block">

        <h2 class="category-title">
            🛍️ <?= e($category) ?>
        </h2>

        <div class="service-grid">

            <?php foreach($items as $s): ?>

                <div class="service-card">

                    <h3><?= e($s['name']) ?></h3>

                    <p class="service-desc">
                        <?= e($s['description']) ?>
                    </p>

                    <div class="service-price">
                        <?= money($s['base_price']) ?>
                    </div>

                    <p class="service-note">
                        Giá sàn cho Pet ≤ 10kg. Trên 10kg phụ thu 20%.
                    </p>

                    <a
                        class="btn"
                        href="<?= BASE_URL ?>/service_detail.php?id=<?= $s['id'] ?>"
                    >
                        Xem chi tiết
                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

<?php endforeach; ?>

<script>
const box = document.getElementById('searchInput');

let timer = null;

if(box){

    box.addEventListener('input', function(){

        clearTimeout(timer);

        timer = setTimeout(function(){

            const value = box.value.trim();

            if(value === ''){
                window.location = '<?= BASE_URL ?>/services.php';
            }else{
                window.location = '?q=' + encodeURIComponent(value);
            }

        }, 500);

    });
}
</script>

<?php include __DIR__.'/includes/footer.php'; ?>