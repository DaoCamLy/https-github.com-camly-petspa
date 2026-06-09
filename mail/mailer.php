<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

/*
|--------------------------------------------------------------------------
| Hàm tạo cấu hình mail chung
|--------------------------------------------------------------------------
*/
function createMailer()
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();

    $mail->Host = 'smtp.gmail.com';

    $mail->SMTPAuth = true;

    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ];

    $mail->Username = 'ngocninh056@gmail.com';

    $mail->Password = 'suuh wyxy lout jzyw';

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

    $mail->Port = 587;

    $mail->CharSet = 'UTF-8';

    $mail->setFrom(
        'ngocninh056@gmail.com',
        'PetSpa'
    );

    $mail->isHTML(true);

    return $mail;
}

/*
|--------------------------------------------------------------------------
| Gửi mã OTP quên mật khẩu
|--------------------------------------------------------------------------
*/
function sendOtpEmail($toEmail, $otp)
{
    try {

        $mail = createMailer();

        $mail->addAddress($toEmail);

        $mail->Subject = 'Mã OTP đặt lại mật khẩu';

        $mail->Body = "
            <h2>PetSpa Pro</h2>

            <p>Mã OTP của bạn là:</p>

            <h1 style='color:#6f42c1;'>$otp</h1>

            <p>Mã có hiệu lực trong 15 phút.</p>
        ";

        $mail->AltBody = "Mã OTP đặt lại mật khẩu của bạn là: $otp. Mã có hiệu lực trong 15 phút.";

        return $mail->send();

    } catch (Exception $e) {

        echo 'Lỗi gửi OTP: ' . $mail->ErrorInfo;
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Gửi email xác nhận đặt lịch
|--------------------------------------------------------------------------
*/
function sendBookingEmail($toEmail, $subject, $body)
{
    try {

        $mail = createMailer();

        $mail->addAddress($toEmail);

        $mail->Subject = $subject;

        $mail->Body = $body;

        $mail->AltBody = strip_tags($body);

        return $mail->send();

    } catch (Exception $e) {

        echo 'Lỗi gửi email đặt lịch: ' . $mail->ErrorInfo;
        exit;
    }
}
function getEmailTemplate($pdo, $key){

    $st = $pdo->prepare("
        SELECT *
        FROM email_templates
        WHERE template_key = ?
        LIMIT 1
    ");

    $st->execute([$key]);

    return $st->fetch(PDO::FETCH_ASSOC);
}

function renderEmailTemplate($text, $data){

    foreach($data as $key => $value){

        $text = str_replace(
            '['.$key.']',
            $value,
            $text
        );
    }

    return nl2br($text);
}