<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/config.php';

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($amount){
    return number_format((float)$amount, 0, ',', '.') . ' VNĐ';
}
function redirect($path){ header('Location: ' . BASE_URL . $path); exit; }
function flash($type=null,$msg=null){
    if($type && $msg){ $_SESSION['flash']=['type'=>$type,'msg'=>$msg]; return; }
    if(isset($_SESSION['flash'])){ $f=$_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}
function current_user(){ return (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null; }
function is_admin(){ $u=current_user(); return $u && isset($u['role']) && $u['role']==='admin'; }
function require_login(){ if(!current_user()) redirect('/auth/login.php'); }
function require_admin(){ require_login(); if(!is_admin()) redirect('/customer/dashboard.php'); }
function csrf_token(){ if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(){ if(($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) die('CSRF token không hợp lệ'); }
function calc_price($base, $weight){
    $surcharge = ((float)$weight > SURCHARGE_WEIGHT) ? (float)$base * SURCHARGE_RATE : 0;
    return ['surcharge'=>$surcharge, 'total'=>(float)$base + $surcharge];
}
function booking_code(){ return 'BK' . date('YmdHis') . random_int(10,99); }
function invoice_code(){ return 'HD' . date('YmdHis') . random_int(10,99); }
function validate_business_time($date, $time, $bufferMinutes = 30) {
    // 1. Kiểm tra ngày/giờ trong quá khứ hoặc chưa đủ thời gian đệm (buffer)
    $bookingTimestamp = strtotime($date . ' ' . $time);
    $minAllowedTimestamp = time() + ($bufferMinutes * 60);

    if ($bookingTimestamp < $minAllowedTimestamp) {
        return 'Vui lòng đặt lịch cách thời điểm hiện tại ít nhất ' . $bufferMinutes . ' phút.';
    }

    // 2. Kiểm tra giờ hành chính
    $hm = substr($time, 0, 5);
    if ($hm < BUSINESS_START || $hm > BUSINESS_END) {
        return 'Chỉ đặt lịch trong giờ hành chính ' . BUSINESS_START . '-' . BUSINESS_END;
    }
    return null;
}
