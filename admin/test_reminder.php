<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../mail/mailer.php';

require_admin();

$id = (int)($_GET['id'] ?? 0);

if(!$id){
    die('Thiếu ID booking');
}

$st = $pdo->prepare("
    SELECT
        b.*,
        u.full_name,
        u.email,
        p.name AS pet_name,
        s.name AS service_name,
        s.reminder_days
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN pets p ON b.pet_id = p.id
    JOIN services s ON b.service_id = s.id
    WHERE b.id = ?
    LIMIT 1
");

$st->execute([$id]);
$r = $st->fetch(PDO::FETCH_ASSOC);

if(!$r){
    die('Không tìm thấy booking');
}

$reminderDays = (int)($r['reminder_days'] ?? 30);

if($reminderDays <= 0){
    $reminderDays = 30;
}

$lastDate = date(
    'd/m/Y',
    strtotime($r['appointment_date'])
);

$nextDate = date(
    'd/m/Y',
    strtotime($r['appointment_date'].' +'.$reminderDays.' days')
);

$template = getEmailTemplate($pdo, 'care_reminder');

if(!$template){
    die('Chưa có mẫu email care_reminder trong bảng email_templates');
}

$data = [
    'TEN_KHACH' => e($r['full_name']),
    'TEN_PET' => e($r['pet_name']),
    'DICH_VU' => e($r['service_name']),
    'NGAY_CU' => $lastDate,
    'SO_NGAY' => $reminderDays,
    'NGAY_NHAC' => $nextDate
];

$subject = renderEmailTemplate(
    $template['subject'],
    $data
);

$bodyContent = renderEmailTemplate(
    $template['body'],
    $data
);

$body = "
<div style='font-family:Arial,sans-serif;line-height:1.8;color:#333;'>

    <h2 style='color:#6f42c1;margin-bottom:10px;'>
        🐾 PetSpa Pro
    </h2>

    ".$bodyContent."

</div>
";

$sent = false;

if(function_exists('sendBookingEmail')){

    $sent = sendBookingEmail(
        $r['email'],
        $subject,
        $body
    );
}

if($sent){

    echo "
    <div style='font-family:Arial;padding:30px;'>
        <h2 style='color:green;'>Gửi email thành công</h2>

        <p>
            Đã gửi email nhắc chăm sóc định kỳ cho:
            <b>".e($r['full_name'])."</b>
            -
            <b>".e($r['email'])."</b>
        </p>

        <p>
            Email đã lấy nội dung từ mẫu:
            <b>care_reminder</b>
        </p>

        <p>
            Ngày nên quay lại:
            <b>".$nextDate."</b>
        </p>

        <p>
            <a href='".BASE_URL."/admin/bookings.php'>
                ← Quay lại quản lý lịch hẹn
            </a>
        </p>
    </div>
    ";

}else{

    echo "
    <div style='font-family:Arial;padding:30px;'>
        <h2 style='color:red;'>Gửi email thất bại</h2>

        <p>Vui lòng kiểm tra cấu hình mail trong file <b>mail/mailer.php</b>.</p>

        <p>
            <a href='".BASE_URL."/admin/bookings.php'>
                ← Quay lại quản lý lịch hẹn
            </a>
        </p>
    </div>
    ";
}