<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

require_admin();

$templateInfo = [
    'booking_confirm' => [
        'title' => 'Email xác nhận đặt lịch',
        'desc'  => 'Gửi cho khách sau khi đặt lịch thành công.',
        'icon'  => '✅'
    ],
    'booking_cancel' => [
        'title' => 'Email khách hủy lịch',
        'desc'  => 'Gửi cho khách sau khi khách tự hủy lịch.',
        'icon'  => '❌'
    ],
    'booking_reject' => [
        'title' => 'Email từ chối lịch',
        'desc'  => 'Gửi khi admin từ chối lịch và nhập lý do.',
        'icon'  => '⚠️'
    ],
    'reminder' => [
        'title' => 'Email nhắc lịch hẹn',
        'desc'  => 'Dùng để nhắc khách trước lịch hẹn.',
        'icon'  => '⏰'
    ],
    'care_reminder' => [
        'title' => 'Email nhắc chăm sóc định kỳ',
        'desc'  => 'Gửi khi thú cưng đến chu kỳ chăm sóc lại.',
        'icon'  => '🐾'
    ],
];

$requiredKeys = [
    'booking_confirm' => [
        '[BOOKING_CODE]',
        '[TEN_KHACH]',
        '[TEN_PET]',
        '[DICH_VU]',
        '[THOI_GIAN]',
        '[GIA_GOC]',
        '[PHU_THU]',
        '[TONG_TIEN]'
    ],
    'booking_cancel' => [
        '[BOOKING_CODE]',
        '[TEN_KHACH]',
        '[TEN_PET]',
        '[DICH_VU]',
        '[THOI_GIAN]'
    ],
    'booking_reject' => [
        '[BOOKING_CODE]',
        '[TEN_KHACH]',
        '[TEN_PET]',
        '[DICH_VU]',
        '[THOI_GIAN]',
        '[LY_DO]'
    ],
    'reminder' => [
        '[BOOKING_CODE]',
        '[TEN_KHACH]',
        '[TEN_PET]',
        '[DICH_VU]',
        '[THOI_GIAN]'
    ],
    'care_reminder' => [
        '[TEN_KHACH]',
        '[TEN_PET]',
        '[DICH_VU]',
        '[NGAY_CU]',
        '[SO_NGAY]',
        '[NGAY_NHAC]'
    ],
];

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $templateKey = trim($_POST['template_key'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $body = trim($_POST['body'] ?? '');

    $missing = [];

    if(isset($requiredKeys[$templateKey])){

        foreach($requiredKeys[$templateKey] as $key){

            if(strpos($subject, $key) === false && strpos($body, $key) === false){
                $missing[] = $key;
            }
        }
    }

    if($templateKey === '' || $subject === '' || $body === ''){

        flash('error','Vui lòng nhập đầy đủ tiêu đề và nội dung template.');

    }elseif(!empty($missing)){

        flash(
            'error',
            'Template '.e($templateKey).' đang thiếu từ khóa bắt buộc: '.implode(', ', $missing)
        );

    }else{

        $pdo->prepare("
            UPDATE email_templates
            SET subject = ?,
                body = ?
            WHERE template_key = ?
        ")->execute([
            $subject,
            $body,
            $templateKey
        ]);

        flash('success','Đã lưu template email.');

        redirect('/admin/email_templates.php');
    }
}

$rows = $pdo->query("
    SELECT *
    FROM email_templates
    ORDER BY
        FIELD(
            template_key,
            'booking_confirm',
            'booking_cancel',
            'booking_reject',
            'reminder',
            'care_reminder'
        ),
        template_key
")->fetchAll();

include __DIR__.'/../includes/header.php';

?>

<style>
.template-page{
    display:flex;
    flex-direction:column;
    gap:22px;
}

.template-head{
    background:white;
    border-radius:24px;
    padding:28px 30px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.template-head h1{
    margin:0;
    font-size:32px;
    font-weight:800;
}

.template-head p{
    margin:8px 0 0;
    color:#666;
    line-height:1.6;
}

.template-card{
    background:white;
    border-radius:24px;
    padding:26px 28px;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}

.template-top{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:16px;
    margin-bottom:20px;
}

.template-title{
    display:flex;
    align-items:flex-start;
    gap:14px;
}

.template-icon{
    width:46px;
    height:46px;
    border-radius:16px;
    background:#f4edff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    flex:0 0 auto;
}

.template-title h2{
    margin:0;
    font-size:24px;
    font-weight:800;
}

.template-title p{
    margin:5px 0 0;
    color:#666;
    line-height:1.5;
}

.template-key{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:8px 12px;
    border-radius:999px;
    background:#f4edff;
    color:#6f42c1;
    font-size:13px;
    font-weight:800;
    white-space:nowrap;
}

.template-form label{
    display:block;
    margin:14px 0 7px;
    color:#444;
    font-size:14px;
    font-weight:800;
}

.template-form input,
.template-form textarea{
    width:100%;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:12px 14px;
    font-size:14px;
    box-sizing:border-box;
    background:#fff;
}

.template-form input{
    height:48px;
}

.template-form textarea{
    min-height:180px;
    max-height:260px;
    resize:vertical;
    line-height:1.6;
}

.template-form input:focus,
.template-form textarea:focus{
    outline:none;
    border-color:#6f42c1;
    box-shadow:0 0 0 3px rgba(111,66,193,.12);
}

.key-box{
    margin-top:14px;
    padding:14px;
    border-radius:16px;
    background:#f8f7ff;
}

.key-box strong{
    display:block;
    margin-bottom:10px;
    font-size:14px;
}

.key-list{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}

.key-list span{
    display:inline-flex;
    align-items:center;
    padding:7px 10px;
    border-radius:999px;
    background:white;
    color:#6f42c1;
    border:1px solid #eadcff;
    font-size:13px;
    font-weight:800;
}

.template-actions{
    margin-top:18px;
    display:flex;
    gap:10px;
    align-items:center;
    flex-wrap:wrap;
}

.template-actions button{
    height:44px;
    padding:0 22px;
    border:0;
    border-radius:999px;
    background:#6f42c1;
    color:white;
    font-weight:800;
    cursor:pointer;
}

.template-actions .hint{
    color:#777;
    font-size:13px;
}

@media(max-width:900px){
    .template-top{
        flex-direction:column;
    }

    .template-key{
        align-self:flex-start;
    }
}
</style>

<div class="layout">

<?php include __DIR__.'/_nav.php'; ?>

<div class="template-page">

    <div class="template-head">
        <h1>Cấu hình Email Template</h1>
        <p>
            Admin có thể chỉnh nội dung email tại đây. Khi hệ thống gửi email,
            các từ khóa như [TEN_KHACH], [TEN_PET], [DICH_VU] sẽ được tự động thay bằng dữ liệu thật.
        </p>
    </div>

    <?php foreach($rows as $r): ?>

        <?php
            $key = $r['template_key'];
            $info = $templateInfo[$key] ?? [
                'title' => $key,
                'desc'  => 'Mẫu email của hệ thống.',
                'icon'  => '📧'
            ];

            $keys = $requiredKeys[$key] ?? [
                '[BOOKING_CODE]',
                '[TEN_KHACH]',
                '[TEN_PET]',
                '[DICH_VU]',
                '[THOI_GIAN]',
                '[TONG_TIEN]',
                '[LY_DO]'
            ];
        ?>

        <div class="template-card">

            <form method="post" class="template-form">

                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="template_key" value="<?= e($key) ?>">

                <div class="template-top">

                    <div class="template-title">

                        <div class="template-icon">
                            <?= $info['icon'] ?>
                        </div>

                        <div>
                            <h2><?= e($info['title']) ?></h2>
                            <p><?= e($info['desc']) ?></p>
                        </div>

                    </div>

                    <div class="template-key">
                        <?= e($key) ?>
                    </div>

                </div>

                <label>Tiêu đề email</label>

                <input
                    name="subject"
                    value="<?= e($r['subject']) ?>"
                    placeholder="Nhập tiêu đề email"
                >

                <label>Nội dung email</label>

                <textarea
                    name="body"
                    placeholder="Nhập nội dung email"
                ><?= e($r['body']) ?></textarea>

                <div class="key-box">

                    <strong>Từ khóa có thể dùng</strong>

                    <div class="key-list">

                        <?php foreach($keys as $k): ?>

                            <span><?= e($k) ?></span>

                        <?php endforeach; ?>

                    </div>

                </div>

                <div class="template-actions">

                    <button type="submit">
                        Lưu Template
                    </button>

                    <span class="hint">
                        Không nên xóa các từ khóa bắt buộc để email hiển thị đủ thông tin.
                    </span>

                </div>

            </form>

        </div>

    <?php endforeach; ?>

</div>

</div>

<?php include __DIR__.'/../includes/footer.php'; ?>