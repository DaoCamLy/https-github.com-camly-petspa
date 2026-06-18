<?php

require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../mail/mailer.php';

require_login();

$uid  = current_user()['id'];
$user = current_user();

$services = $pdo->query("
    SELECT *
    FROM services
    WHERE is_active = 1
    ORDER BY name
")->fetchAll();

$st = $pdo->prepare("
    SELECT *
    FROM pets
    WHERE user_id = ?
    ORDER BY name
");

$st->execute([$uid]);
$pets = $st->fetchAll();

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    verify_csrf();

    $pet_id     = (int)($_POST['pet_id'] ?? 0);
    $service_id = (int)($_POST['service_id'] ?? 0);
    $date       = $_POST['appointment_date'] ?? '';
    $time       = $_POST['appointment_time'] ?? '';

    $err = validate_business_time($date, $time);
    
    if(!$err){
        if($time < '08:00' || $time > '18:00'){
            $err = 'Giờ hẹn phải từ 08:00 đến 18:00';
        }
    }

    if($err){

        flash('error', $err);

    }else{

        $st = $pdo->prepare("
            SELECT *
            FROM pets
            WHERE id = ?
            AND user_id = ?
            LIMIT 1
        ");

        $st->execute([$pet_id, $uid]);
        $pet = $st->fetch(PDO::FETCH_ASSOC);

        $st = $pdo->prepare("
            SELECT *
            FROM services
            WHERE id = ?
            AND is_active = 1
            LIMIT 1
        ");

        $st->execute([$service_id]);
        $srv = $st->fetch(PDO::FETCH_ASSOC);

        $maxSlot = 3;

        $st = $pdo->prepare("
            SELECT COUNT(*)
            FROM bookings
            WHERE appointment_date = ?
            AND appointment_time = ?
            AND status NOT IN ('cancelled','rejected','customer_cancelled')
        ");

        $st->execute([$date, $time]);
        $currentSlot = (int)$st->fetchColumn();

        $isFull = $currentSlot >= $maxSlot;

        if(!$pet || !$srv){

            flash('error','Thú cưng hoặc dịch vụ không hợp lệ.');

        }elseif($isFull){

            flash('error','Khung giờ này đã đủ '.$maxSlot.' lịch, vui lòng chọn giờ khác.');

        }else{

            $price = calc_price($srv['base_price'], $pet['weight']);

            $basePrice = (float)$srv['base_price'];
            $surcharge = (float)$price['surcharge'];
            $totalPrice = (float)$price['total'];

            $code = booking_code();

            $insert = $pdo->prepare("
                INSERT INTO bookings(
                    code,
                    user_id,
                    pet_id,
                    service_id,
                    appointment_date,
                    appointment_time,
                    total_price,
                    surcharge
                )
                VALUES(?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $insert->execute([
                $code,
                $uid,
                $pet_id,
                $service_id,
                $date,
                $time,
                $totalPrice,
                $surcharge
            ]);

            $customerEmail = $user['email'];

            $template = getEmailTemplate(
                $pdo,
                'booking_confirm'
            );

            if($template){

                $appointmentTime =
                    date('d/m/Y', strtotime($date))
                    .' '
                    .substr($time,0,5);

                $data = [
                    'BOOKING_CODE' => $code,
                    'TEN_KHACH' => e($user['full_name']),
                    'TEN_PET' => e($pet['name']),
                    'CAN_NANG' => e($pet['weight']).' kg',
                    'DICH_VU' => e($srv['name']),
                    'THOI_GIAN' => $appointmentTime,
                    'GIA_GOC' => money($basePrice),
                    'PHU_THU' => money($surcharge),
                    'TONG_TIEN' => money($totalPrice)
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
                        <h2 style='color:#6f42c1'>
                            🐾 PetSpa Pro
                        </h2>

                        ".$bodyContent."
                    </div>
                ";

            }else{

                $subject = 'Xác nhận đặt lịch PetSpa - '.$code;

                $body = "
                    <h2>PetSpa Pro</h2>
                    <p>Lịch hẹn của bạn đã được tạo thành công.</p>
                    <p><b>Mã lịch:</b> ".e($code)."</p>
                    <p><b>Pet:</b> ".e($pet['name'])."</p>
                    <p><b>Dịch vụ:</b> ".e($srv['name'])."</p>
                    <p><b>Giá dịch vụ:</b> ".money($basePrice)."</p>
                    <p><b>Phụ thu:</b> ".money($surcharge)."</p>
                    <p><b>Tổng tiền:</b> ".money($totalPrice)."</p>
                ";
            }

            $emailSent = false;

            if(function_exists('sendBookingEmail')){
                $emailSent = sendBookingEmail(
                    $customerEmail,
                    $subject,
                    $body
                );
            }

            if($emailSent){
                flash('success','Đặt lịch thành công. Email xác nhận đã được gửi đến địa chỉ của bạn.');
            }else{
                flash('success','Đặt lịch thành công. Tuy nhiên email xác nhận chưa gửi được, vui lòng kiểm tra cấu hình mail.');
            }

            redirect('/customer/my_bookings.php');
        }
    }
}

include __DIR__.'/../includes/header.php';

?>

<style>
.booking-page{
    width:100%;
    max-width:760px;
    margin:0 auto;
}

.booking-card{
    width:100%;
    background:#fff;
    border-radius:22px;
    padding:28px 30px;
    box-shadow:0 8px 26px rgba(15,23,42,.08);
    overflow:hidden;
}

.booking-card h2{
    margin:0 0 22px;
    font-size:28px;
    line-height:1.2;
    font-weight:800;
}

.booking-form label{
    display:block;
    margin-bottom:7px;
    font-size:14px;
    font-weight:700;
    color:#444;
}

.booking-form select,
.booking-form input{
    width:100%;
    max-width:100%;
    height:48px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:0 14px;
    margin-bottom:16px;
    font-size:14px;
    background:#fff;
    box-sizing:border-box;
}

.booking-form select:focus,
.booking-form input:focus{
    outline:none;
    border-color:#6f42c1;
    box-shadow:0 0 0 3px rgba(111,66,193,.12);
}

.price-preview{
    margin-top:16px;
    padding:16px;
    border-radius:16px;
    background:#f8f7ff;
    border:1px solid #eee7ff;
    display:none;
    line-height:1.6;
}

.price-preview h4{
    margin:0 0 10px;
    font-size:17px;
}

.price-preview p{
    margin:6px 0;
    color:#444;
}

.price-preview .surcharge{
    color:#e67e22;
    font-weight:700;
}

.price-preview .total{
    color:#6f42c1;
    font-size:17px;
    font-weight:800;
}

.booking-submit{
    margin-top:18px;
}

.booking-submit button{
    height:46px;
    padding:0 24px;
    border:none;
    border-radius:999px;
    background:#6f42c1;
    color:white;
    font-size:15px;
    font-weight:700;
    cursor:pointer;
}

.booking-note{
    margin-top:14px;
    font-size:13px;
    color:#666;
    line-height:1.6;
}

.empty-booking{
    text-align:center;
    padding:28px;
}

.empty-booking p{
    margin-bottom:18px;
}

.layout{
    grid-template-columns:260px minmax(0,1fr);
}

.layout > div{
    min-width:0;
}

@media(max-width:900px){
    .booking-page{
        max-width:100%;
    }

    .booking-card{
        padding:24px;
    }

    .booking-card h2{
        font-size:24px;
    }

    .booking-submit button{
        width:100%;
    }
}
</style>

<div class="layout">

    <?php include __DIR__.'/_nav.php'; ?>

    <div class="booking-page">

        <div class="booking-card">

            <h2>Đặt lịch hẹn</h2>

            <?php if(!$pets): ?>

                <div class="empty-booking">

                    <p>Bạn cần thêm hồ sơ Pet trước khi đặt lịch.</p>

                    <a
                        class="btn"
                        href="<?= BASE_URL ?>/customer/pets.php"
                    >
                        Thêm Pet
                    </a>

                </div>

            <?php else: ?>

                <form
                    method="post"
                    class="booking-form"
                    id="bookingForm"
                >

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= csrf_token() ?>"
                    >

                    <label>Chọn Pet</label>

                    <select name="pet_id" required>

                        <?php foreach($pets as $p): ?>

                            <option
                                value="<?= $p['id'] ?>"
                                data-weight="<?= e($p['weight']) ?>"
                            >
                                <?= e($p['name']) ?> - <?= e($p['weight']) ?> kg
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <label>Dịch vụ</label>

                    <select name="service_id" required>

                        <?php foreach($services as $s): ?>

                            <option
                                value="<?= $s['id'] ?>"
                                data-price="<?= e($s['base_price']) ?>"
                                <?= ($_GET['service_id'] ?? '') == $s['id'] ? 'selected' : '' ?>
                            >
                                <?= e($s['name']) ?> - <?= money($s['base_price']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <div id="pricePreview" class="price-preview"></div>

                    <label>Ngày hẹn</label>

                    <input
                        type="date"
                        name="appointment_date"
                        min="<?= date('Y-m-d') ?>"
                        required
                    >

                    <label>Giờ hẹn</label>

                    <input
                        type="time"
                        name="appointment_time"
                        required
                    >

                    <div class="booking-submit">

                        <button type="submit">
                            Xác nhận đặt lịch
                        </button>

                    </div>

                </form>

                <div class="booking-note">
                    Hệ thống tự động cộng phụ thu 20% nếu Pet trên 10kg.
                    Khách sẽ nhìn thấy giá dịch vụ, phụ thu và tổng tạm tính trước khi đặt lịch.
                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<script>
function formatMoney(number){
    return Number(number).toLocaleString('vi-VN') + ' VNĐ';
}

function updatePricePreview(){

    let petSelect = document.querySelector('[name="pet_id"]');
    let serviceSelect = document.querySelector('[name="service_id"]');
    let preview = document.getElementById('pricePreview');

    if(!petSelect || !serviceSelect || !preview){
        return;
    }

    let selectedPet = petSelect.options[petSelect.selectedIndex];
    let selectedService = serviceSelect.options[serviceSelect.selectedIndex];

    let weight = parseFloat(selectedPet.dataset.weight || 0);
    let basePrice = parseFloat(selectedService.dataset.price || 0);

    let surcharge = 0;

    if(weight > 10){
        surcharge = basePrice * 0.2;
    }

    let total = basePrice + surcharge;

    let html = `
        <h4>Tạm tính chi phí</h4>

        <p>
            Giá dịch vụ:
            <b>${formatMoney(basePrice)}</b>
        </p>
    `;

    if(weight > 10){

        html += `
            <p class="surcharge">
                Phụ thu thú cưng trên 10kg (20%):
                <b>${formatMoney(surcharge)}</b>
            </p>

            <p style="font-size:13px;color:#9a3412;">
                Pet đang chọn nặng ${weight} kg nên hệ thống áp dụng phụ thu 20%.
            </p>
        `;

    }else{

        html += `
            <p>
                Phụ thu:
                <b>${formatMoney(0)}</b>
            </p>
        `;
    }

    html += `
        <p class="total">
            Tổng tạm tính:
            ${formatMoney(total)}
        </p>
    `;

    preview.innerHTML = html;
    preview.style.display = 'block';
}

document.addEventListener('DOMContentLoaded', function(){

    updatePricePreview();

    let petSelect = document.querySelector('[name="pet_id"]');
    let serviceSelect = document.querySelector('[name="service_id"]');
    let bookingForm = document.getElementById('bookingForm');

    if(petSelect){
        petSelect.addEventListener('change', updatePricePreview);
    }

    if(serviceSelect){
        serviceSelect.addEventListener('change', updatePricePreview);
    }

    if(bookingForm){

        bookingForm.addEventListener('submit', function(e){

            let timeInput =
                document.querySelector('[name="appointment_time"]');

            let time = timeInput ? timeInput.value : '';

            if(!time){
                return;
            }

            if(time < '08:00' || time > '18:00'){

                e.preventDefault();

                alert(
                    'Vui lòng đặt lịch trong khoảng từ 08:00 đến 18:00.'
                );

                return;
            }

        });
    }

});
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>