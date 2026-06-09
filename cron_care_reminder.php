<?php

require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/mail/mailer.php';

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
    WHERE b.status = 'completed'
    AND b.care_reminder_sent = 0
    AND DATE_ADD(b.appointment_date, INTERVAL s.reminder_days DAY) <= CURDATE()
");

$st->execute();
$rows = $st->fetchAll();

$count = 0;

foreach($rows as $r){

    $nextDate = date(
        'd/m/Y',
        strtotime($r['appointment_date'].' +'.$r['reminder_days'].' days')
    );

    $subject = 'Nhắc lịch chăm sóc định kỳ cho '.$r['pet_name'];

    $body = "
        <div style='font-family:Arial,sans-serif;line-height:1.6;color:#333;'>

            <h2 style='color:#6f42c1;'>PetSpa Pro</h2>

            <p>Xin chào <b>".e($r['full_name'])."</b>,</p>

            <p>
                Đã đến thời gian chăm sóc định kỳ cho bé
                <b>".e($r['pet_name'])."</b>.
            </p>

            <p>
                Lần gần nhất bé sử dụng dịch vụ:
                <b>".e($r['service_name'])."</b>
                vào ngày
                <b>".date('d/m/Y', strtotime($r['appointment_date']))."</b>.
            </p>

            <p>
                Theo chu kỳ chăm sóc khoảng
                <b>".e($r['reminder_days'])." ngày</b>,
                PetSpa Pro gợi ý bạn nên đặt lịch lại cho bé từ ngày
                <b>".$nextDate."</b>.
            </p>

            <p>
                Cảm ơn bạn đã tin tưởng PetSpa Pro.
            </p>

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

        $up = $pdo->prepare("
            UPDATE bookings
            SET care_reminder_sent = 1
            WHERE id = ?
        ");

        $up->execute([$r['id']]);

        $count++;
    }
}

echo "Đã gửi ".$count." email nhắc chăm sóc định kỳ.";