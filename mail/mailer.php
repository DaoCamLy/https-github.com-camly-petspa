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
        
        // Cấu hình để gửi email dạng HTML
        $mail->isHTML(true); 

        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; padding: 20px; border-radius: 10px;'>
                <h2 style='color: #333;'>PetSpa Pro - Xác thực tài khoản</h2>
                <p>Chào bạn,</p>
                <p>Chúng tôi đã nhận được yêu cầu xác thực từ tài khoản của bạn. Vui lòng sử dụng mã OTP dưới đây để hoàn tất:</p>
                
                <div style='background-color: #f4f4f4; padding: 15px; text-align: center; font-size: 28px; font-weight: bold; letter-spacing: 5px; color: #6f42c1; border-radius: 5px; margin: 20px 0;'>
                    $otp
                </div>
                
                <p style='color: #666; font-size: 14px;'>Mã này có hiệu lực trong vòng <strong>15 phút</strong>.</p>
                <p style='color: #d9534f; font-size: 14px;'><em>Lưu ý: Không chia sẻ mã này với bất kỳ ai để đảm bảo an toàn cho tài khoản của bạn.</em></p>
                <p>Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.</p>
            </div>
        ";

        $mail->AltBody = "Mã OTP đặt lại mật khẩu của bạn là: $otp. Mã có hiệu lực trong 15 phút.";

        return $mail->send();

    } catch (Exception $e) {
        // Lưu ý: Nên dùng log thay vì echo/exit trong môi trường production
        error_log('Lỗi gửi OTP: ' . $e->getMessage());
        return false;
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