-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th6 08, 2026 lúc 11:27 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `petspa`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `code` varchar(30) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `total_price` decimal(12,2) NOT NULL,
  `surcharge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reject_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `archived` tinyint(1) NOT NULL DEFAULT 0,
  `care_reminder_sent` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `bookings`
--

INSERT INTO `bookings` (`id`, `code`, `user_id`, `pet_id`, `service_id`, `appointment_date`, `appointment_time`, `status`, `total_price`, `surcharge`, `reject_reason`, `created_at`, `archived`, `care_reminder_sent`) VALUES
(5, 'BK2026053016351385', 4, 4, 10, '2026-06-03', '14:45:00', 'completed', 264000.00, 44000.00, NULL, '2026-05-30 14:35:13', 0, 0),
(6, 'BK2026053104251733', 4, 4, 11, '2026-05-31', '14:30:00', 'completed', 720000.00, 120000.00, NULL, '2026-05-31 02:25:17', 0, 0),
(7, 'BK2026053104521878', 4, 4, 5, '2026-06-04', '12:55:00', 'rejected', 108000.00, 18000.00, 'Khung giờ đã đủ số lượng thú cưng tiếp nhận.', '2026-05-31 02:52:18', 1, 0),
(8, 'BK2026053110502436', 4, 4, 11, '2026-06-02', '10:50:00', 'pending', 720000.00, 120000.00, NULL, '2026-05-31 08:50:24', 0, 0),
(9, 'BK2026053110510185', 4, 4, 6, '2026-06-02', '10:50:00', 'pending', 420000.00, 70000.00, NULL, '2026-05-31 08:51:01', 0, 0),
(10, 'BK2026053110511854', 4, 4, 3, '2026-06-02', '10:50:00', 'completed', 240000.00, 40000.00, NULL, '2026-05-31 08:51:18', 0, 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `recipient` varchar(150) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('success','failed') NOT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `email_templates`
--

CREATE TABLE `email_templates` (
  `id` int(11) NOT NULL,
  `template_key` varchar(50) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `body` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `email_templates`
--

INSERT INTO `email_templates` (`id`, `template_key`, `subject`, `body`) VALUES
(1, 'booking_confirm', 'Xác nhận lịch hẹn [BOOKING_CODE] - PetSpa Pro', 'Xin chào [TEN_KHACH],\r\n\r\nPetSpa Pro đã ghi nhận lịch hẹn cho bé [TEN_PET].\r\n\r\nCân nặng: [CAN_NANG]\r\n\r\nDịch vụ: [DICH_VU]\r\n\r\nThời gian: [THOI_GIAN]\r\n\r\nGiá dịch vụ: [GIA_GOC]\r\n\r\nPhụ thu thú cưng trên 10kg: [PHU_THU]\r\n\r\nTổng tiền tạm tính: [TONG_TIEN]\r\n\r\nCảm ơn bạn đã tin tưởng PetSpa Pro.'),
(2, 'booking_reject', 'Thông báo từ chối lịch hẹn [BOOKING_CODE]', 'Xin chào [TEN_KHACH],\r\n\r\nRất tiếc, PetSpa Pro chưa thể tiếp nhận lịch hẹn của bạn.\r\n\r\nThông tin lịch hẹn:\r\n\r\n• Mã lịch: [BOOKING_CODE]\r\n\r\n• Thú cưng: [TEN_PET]\r\n\r\n• Dịch vụ: [DICH_VU]\r\n\r\n• Thời gian: [THOI_GIAN]\r\n\r\nLý do từ chối:\r\n\r\n[LY_DO]\r\n\r\nVui lòng lựa chọn khung giờ khác hoặc liên hệ PetSpa Pro để được hỗ trợ.\r\n\r\nXin cảm ơn bạn đã tin tưởng PetSpa Pro.\r\n\r\nTrân trọng,\r\nPetSpa Pro'),
(3, 'reminder', 'Nhắc lịch hẹn [BOOKING_CODE]', 'Xin chào [TEN_KHACH],\r\n\r\nPetSpa Pro nhắc bạn: bé [TEN_PET] nên quay lại chăm sóc vào ngày [NGAY_NHAC].\r\n\r\nDịch vụ gần nhất: [DICH_VU].'),
(4, 'care_reminder', 'Nhắc chăm sóc định kỳ cho bé [TEN_PET]', 'Xin chào [TEN_KHACH],\r\n\r\nBé [TEN_PET] đã gần đến thời gian chăm sóc định kỳ.\r\n\r\nLần chăm sóc gần nhất: [NGAY_CU]\r\n\r\nDịch vụ gần nhất: [DICH_VU]\r\n\r\nChu kỳ chăm sóc đề xuất: [SO_NGAY] ngày\r\n\r\nNgày nên quay lại: [NGAY_NHAC]\r\n\r\nPetSpa Pro khuyến nghị bạn đặt lịch lại để bé luôn sạch sẽ và khỏe mạnh.\r\n\r\nCảm ơn bạn đã đồng hành cùng PetSpa Pro!'),
(5, 'booking_cancel', 'Thông báo hủy lịch [BOOKING_CODE]', 'Xin chào [TEN_KHACH],\r\n\r\nPetSpa Pro xác nhận bạn đã hủy lịch hẹn.\r\n\r\nMã lịch: [BOOKING_CODE]\r\n\r\nThú cưng: [TEN_PET]\r\n\r\nDịch vụ: [DICH_VU]\r\n\r\nThời gian: [THOI_GIAN]\r\n\r\nNếu cần chăm sóc cho bé, bạn có thể đặt lịch mới bất cứ lúc nào nhé.\r\n\r\nCảm ơn bạn đã sử dụng dịch vụ của PetSpa Pro.');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `invoice_code` varchar(30) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `payment_method` enum('cash','transfer') NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `final_amount` decimal(12,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `invoices`
--

INSERT INTO `invoices` (`id`, `invoice_code`, `booking_id`, `payment_method`, `discount`, `final_amount`, `created_at`) VALUES
(6, 'HD202605310432046', 6, 'cash', 0.00, 720000.00, '2026-05-31 02:32:04'),
(7, 'HD2026053110532310', 10, 'cash', 0.00, 240000.00, '2026-05-31 08:53:23'),
(8, 'HD202606030514405', 5, 'cash', 0.00, 264000.00, '2026-06-03 03:14:40');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `otp` varchar(10) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `otp_attempts` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `email`, `otp`, `expires_at`, `used_at`, `created_at`, `otp_attempts`) VALUES
(1, 4, 'camly740@gmail.com', '922389', '2026-05-31 10:54:00', '2026-05-31 15:42:02', '2026-05-31 08:39:00', 0),
(2, 4, 'camly740@gmail.com', '455445', '2026-05-31 14:29:53', '2026-05-31 19:00:30', '2026-05-31 11:59:53', 0),
(3, 4, 'camly740@gmail.com', '683708', '2026-05-31 14:30:30', '2026-05-31 19:00:55', '2026-05-31 12:00:30', 3);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `pets`
--

CREATE TABLE `pets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `species` varchar(60) NOT NULL,
  `breed` varchar(100) DEFAULT NULL,
  `weight` decimal(6,2) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `archived` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `pets`
--

INSERT INTO `pets` (`id`, `user_id`, `name`, `species`, `breed`, `weight`, `note`, `created_at`, `archived`) VALUES
(4, 4, 'Miu Miu', 'Mèo', 'Xiêm', 10.50, 'Hay cào ghế sofa, đã có bàn cào móng riêng nhưng vẫn chưa quen.', '2026-05-30 14:34:13', 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `content` text NOT NULL,
  `admin_reply` text DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `reviews`
--

INSERT INTO `reviews` (`id`, `booking_id`, `user_id`, `rating`, `content`, `admin_reply`, `is_visible`, `created_at`) VALUES
(2, 10, 4, 5, 'Rất thích', 'ok', 1, '2026-05-31 08:54:36');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `base_price` decimal(12,2) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','hidden') DEFAULT 'active',
  `process` text DEFAULT NULL,
  `category` varchar(100) DEFAULT 'Khác',
  `reminder_days` int(11) DEFAULT 30
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `services`
--

INSERT INTO `services` (`id`, `name`, `base_price`, `description`, `is_active`, `created_at`, `status`, `process`, `category`, `reminder_days`) VALUES
(2, 'Tắm Khử Mùi Hôi Tuyến Bã Nhờn Chuyên Sâu', 180000.00, 'Đặc trị cho các bé có tuyến dầu hoạt động mạnh, sinh ra mùi hôi chua đặc trưng (như dòng Pug, Bully, Golden). Làm sạch tận gốc nang lông.', 1, '2026-05-23 09:42:25', 'active', '1. Đánh bọt sữa tắm kiềm dầu lần 1.\r\n2. Ủ dầu gội làm sạch bã nhờn lần 2 trong 5 phút. \r\n3. Xả nước ấm áp suất cao để đẩy dầu thừa ra khỏi lỗ chân lông. \r\n4. Sấy khô và xịt khoáng cân bằng độ ẩm da.', 'Tắm vệ sinh', 30),
(3, 'Tắm Trắng Khử Ố Vàng Cho Thú Cưng Lông Trắng', 200000.00, 'Sử dụng dầu gội tinh chất ngọc trai giúp đánh bay các vết ố vàng vùng mắt, miệng và chân của các bé lông trắng như Samoyed, Poodle trắng, Bichon.', 1, '2026-05-23 09:44:48', 'active', '1. Tắm sạch toàn thân bằng nước ấm. \r\n2. Thoa sản phẩm khử ố chuyên dụng lên vùng lông bị ngả màu, massage nhẹ nhàng. 3. Tắm lại bằng sữa tắm dưỡng trắng toàn thân. \r\n4. Sấy khô và xịt bảo vệ màu lông.', 'Tắm vệ sinh', 30),
(4, 'Combo Tắm Tẩy Và Phòng Chống Ve Rận Bọ Chét', 250000.00, 'Tiêu diệt tận gốc các loại ký sinh trùng gây hại trên da lông bằng thuốc tắm an toàn, giảm thiểu tối đa nguy cơ lây lan bệnh dịch.', 1, '2026-05-23 09:45:20', 'active', '1. Thoa thuốc tắm trị ve từ vùng đầu dọc xuống thân để chặn ve bò lên tai, mắt. \r\n2. Ủ thuốc trong 10 phút để ve rận tê liệt. \r\n3. Xả sạch bằng nước và sấy khô tuyệt đối. \r\n4. Nhỏ thuốc gáy phòng ngừa ký sinh trùng quay lại.', 'Tắm vệ sinh', 30),
(5, 'Cắt Tỉa Lông Chân Và Tạo Kiểu \"Bàn Chân Gấu\"', 90000.00, 'Gói cắt tỉa mini tập trung vào phần chân, cạo sạch lông kẽ ngón để tránh tích tụ vi khuẩn và bo tròn lông mu bàn chân thành hình bàn chân gấu cực dễ thương.', 1, '2026-05-23 09:51:40', 'active', '1. Cạo sạch lông ở mặt dưới kẽ chân.\r\n2. Dùng kéo tỉa bo tròn phần lông phía trên mu bàn chân. \r\n3. Lau sạch bằng khăn ẩm và xịt dưỡng móng.', 'Cắt tỉa', 30),
(6, 'Cắt Nhuộm Lông Thẩm Mỹ Cao Cấp (Tai Và Đuôi)', 350000.00, 'Sử dụng thuốc nhuộm organic chuyên dụng cho thú cưng để tạo điểm nhấn màu sắc thời trang ở hai tai, bốn chân hoặc phần đuôi theo yêu cầu của chủ nuôi.', 1, '2026-05-23 09:52:13', 'active', '1. Tắm sấy sạch và làm thẳng lông. \r\n2. Pha màu và bôi đều lên vùng lông cần nhuộm (tai/đuôi). \r\n3. Ủ màu trong bọc nilon 20 phút. \r\n4. Xả sạch thuốc nhuộm thừa bằng dầu xả chuyên dụng. \r\n5. Sấy khô định hình màu.', 'Cắt tỉa', 30),
(7, 'Vệ Sinh Vùng Nhạy Cảm & Cạo Lông Bụng Chống Bẩn', 80000.00, 'Cạo bớt phần lông rậm rạp ở vùng bụng, hậu môn và vùng kín để giúp bé không bị dính bẩn, dính nước tiểu khi đi vệ sinh hằng ngày.', 1, '2026-05-23 09:52:41', 'active', '1. Dùng tông đơ lưỡi nhỏ đi nhẹ nhàng vùng lông bụng. \r\n2. Dọn sạch lông xung quanh hậu môn và bộ phận sinh dục. \r\n3. Lau sạch bằng dung dịch sát khuẩn dịu nhẹ.', 'Cắt tỉa', 30),
(8, 'Massage Tinh Dầu Lavender Giảm Stress Cho Thú Cưng', 180000.00, 'Phù hợp cho các bé vừa trải qua chấn động, các bé nhút nhát hoặc mới đổi chủ. Tinh dầu Lavender giúp xoa dịu thần kinh và làm giảm căng thẳng.', 1, '2026-05-23 09:53:29', 'active', '1. Nhỏ tinh dầu vào lòng bàn tay để tạo độ ấm. \r\n2. Massage dọc theo sống lưng, vùng đầu và hai bên má của bé. \r\n3. Cho bé nằm thư giãn trong không gian nhạc thiền dành riêng cho thú cưng 15 phút.', 'Spa', 30),
(9, 'Liệu Trình Phục Hồi Lông Hư Tổn Xù Rối Bằng Collagen', 300000.00, 'Gói spa chuyên sâu giúp cứu vãn những bộ lông bị xơ, chẻ ngọn, gãy rụng nhiều do dùng sai sữa tắm hoặc do thời tiết khô hanh.', 1, '2026-05-23 09:54:02', 'active', '1. Gội đầu làm sạch chất bẩn. \r\n2. Vuốt đều dưỡng chất hấp collagen lên toàn bộ lông. \r\n3. Ủ ấm bằng khăn trong 15 phút để biểu bì lông mở ra hấp thụ dưỡng chất. \r\n4. Xả sạch bằng nước mát để khóa dưỡng chất. \r\n5. Sấy lạnh.', 'Spa', 30),
(10, 'Xông Hơi Tinh Dầu Tràm Trà Kháng Khuẩn Da', 220000.00, 'Sử dụng máy xông hơi micro để đưa tinh dầu tràm trà thẩm thấu vào da, giúp diệt khuẩn bề mặt, ngăn ngừa các bệnh viêm da dị ứng và làm mượt lông.', 1, '2026-05-23 09:54:32', 'active', '1. Đặt bé vào lồng xông hơi chuyên dụng. \r\n2. Khởi động máy xông hơi nước ấm hòa tinh dầu tràm trà trong 10 phút. \r\n3. Nhân viên lau khô và chải chuốt lại lông cho bé.', 'Spa', 30),
(11, 'Combo Vip Chăm Sóc Toàn Diện Từ Đêm Đến Ngày', 600000.00, 'Gói dịch vụ \"hoàng gia\" bao gồm tất cả các bước vệ sinh, tắm sấy chuyên sâu, cắt tỉa tạo kiểu master và tặng kèm một buổi ngâm bồn sục khí microbubble.', 1, '2026-05-23 10:04:42', 'active', '1. Thực hiện trọn gói vệ sinh tai móng tuyến hôi. \r\n2. Ngâm bồn sục khí thư giãn 15 phút. \r\n3. Tắm sấy dưỡng lông. \r\n4. Cắt tỉa tạo kiểu đỉnh cao chuẩn salon. \r\n5. Chụp ảnh lưu niệm tại khu vực studio của spa.', 'Combo', 30),
(12, 'Gói Chăm Sóc Da Nhạy Cảm Cho Thú Cưng Sơ Sinh', 180000.00, 'Combo thiết kế riêng cho chó mèo con từ 2 - 6 tháng tuổi có làn da non nớt. Sử dụng 100% sản phẩm hữu cơ \"no tears\" không gây kích ứng mắt và da.', 1, '2026-05-23 10:05:18', 'active', '1. Lau tai bằng tăm bông siêu mềm. \r\n2. Bấm nhẹ đầu móng nhọn. \r\n3. Tắm nhẹ nhàng bằng nước ấm và sữa tắm hữu cơ cho cún mèo con. \r\n4. Sấy ở chế độ gió nhẹ nhất với khoảng cách xa để bé không hoảng sợ.', 'Combo', 30),
(13, 'Combo Grooming Toàn Thân Dành Riêng Cho Mèo', 250000.00, 'Mèo là loài rất nhạy cảm với nước và tiếng ồn. Combo này được thực hiện bởi các kỹ thuật viên chuyên về mèo, thao tác nhanh gọn, giảm thiểu stress tối đa.', 1, '2026-05-23 10:05:47', 'active', '1. Cắt móng mèo (tránh móng quắp). \r\n2. Lau tai bằng dung dịch dịu nhẹ. \r\n3. Tắm bằng sữa tắm khô hoặc sữa tắm ướt chuyên dụng cho mèo. \r\n4. Sấy khô bằng máy sấy lồng chuyên dụng yên tĩnh. \r\n5. Chải lông rụng bằng lược chải lông chết.', 'Combo', 30),
(14, 'Vắt Tuyến Hôi Khử Mùi Đặc Trưng Vùng Hậu Môn', 60000.00, 'Giúp làm rỗng túi hôi nằm ở hai bên hậu môn của thú cưng. Nếu không vắt định kỳ, bé dễ bị viêm tuyến hôi, có mùi cực kỳ khó chịu và hay lê mông dưới đất.', 1, '2026-05-23 10:06:22', 'active', '1. Cố định phần đuôi thú cưng hướng lên trên. \r\n2. Dùng ngón tay cái và ngón trỏ bóp nhẹ vào vị trí 4 giờ và 8 giờ ở hậu môn để đẩy dịch hôi ra ngoài. \r\n3. Lau rửa sạch sẽ bằng xà phòng sát khuẩn.', 'Tai / Móng', 30),
(15, 'Vệ Sinh Răng Miệng Khử Mùi Hôi Bằng Tinh Chất Bạc Hà', 90000.00, 'Đánh răng và xịt khoáng khoang miệng giúp loại bỏ mảng bám thức ăn thừa, ngăn ngừa cao răng và mang lại hơi thở thơm mát mùi bạc hà cho bé.', 1, '2026-05-23 10:11:15', 'active', '1. Dùng bàn chải silicon xỏ ngón quét kem đánh răng chuyên dụng vị thịt bò/bạc hà lên răng bé. \r\n2. Chà sát nhẹ nhàng các mặt răng để bong mảng bám. \r\n3. Xịt nước khoáng diệt khuẩn, khử mùi hôi miệng.', 'Tai / Móng', 30),
(16, 'Liệu Trình Sơn Móng Thẩm Mỹ Màu Thời Trang', 100000.00, 'Sử dụng sơn móng tay an toàn không độc hại (Non-toxic) dành riêng cho thú cưng để trang trí bộ móng với nhiều màu sắc nổi bật, sành điệu.', 1, '2026-05-23 10:11:48', 'active', '1. Cắt tỉa và mài dũa móng cho gọn gàng. \r\n2. Lau sạch bụi móng trên chân. \r\n3. Sơn lớp màu nền theo lựa chọn của chủ nuôi. \r\n4. Dùng máy sấy móng mini để làm khô nhanh. \r\n5. Phủ lớp sơn bóng bảo vệ móng.', 'Tai / Móng', 30);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `failed_login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `address`, `password_hash`, `role`, `status`, `failed_login_attempts`, `locked_until`, `created_at`) VALUES
(1, 'Admin PetSpa', 'admin@petspa.local', '0384719169', NULL, '$2y$10$bDGQ83g/P8OqXz5p29gA.Og1wWerReYiURIrsYFzZD22UiVIuAd3W', 'admin', 'active', 0, NULL, '2026-05-21 03:06:41'),
(2, 'Ninh Ngọc', 'ngocninh056@gmail.com', '0384719169', NULL, '$2y$10$yXvvTG59NMjfdOzrLCc3Fu1cKdxeNcpRbhyKDx77.qe0lJRodHHFq', 'customer', 'active', 0, NULL, '2026-05-21 03:14:17'),
(4, 'Camcam', 'camly740@gmail.com', '0339661539', NULL, '$2y$10$AmHB9JKlXApToiVUh3e9PeYo2eCzrQYrb2FEobUMq/flJRBABAOwC', 'customer', 'active', 0, NULL, '2026-05-30 08:28:00'),
(5, 'camdao', 'camdao000@gmail.comhdkdj', '0912378011', NULL, '$2y$10$KeZPcWtKpUVztulh181SveeSjeIzbxbDBLJ75H5s3ZW1Wv9dpsGhy', 'customer', 'active', 0, NULL, '2026-05-31 08:36:29');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `pet_id` (`pet_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Chỉ mục cho bảng `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `email_templates`
--
ALTER TABLE `email_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `template_key` (`template_key`);

--
-- Chỉ mục cho bảng `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_code` (`invoice_code`),
  ADD UNIQUE KEY `booking_id` (`booking_id`);

--
-- Chỉ mục cho bảng `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `pets`
--
ALTER TABLE `pets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `email_templates`
--
ALTER TABLE `email_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `pets`
--
ALTER TABLE `pets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);

--
-- Các ràng buộc cho bảng `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`);

--
-- Các ràng buộc cho bảng `pets`
--
ALTER TABLE `pets`
  ADD CONSTRAINT `pets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
