@echo off
chcp 65001 > nul
title Hệ thống Tự động Khởi tạo DMOJ LAN v3.0
cls

echo ========================================================
echo   KHỞI TẠO HỆ THỐNG CHẤM THI DMOJ LAN HOÀN TOÀN MỚI
echo ========================================================
echo.

:: 1. Tạo cấu trúc thư mục hệ thống
echo [+] Đang tạo các thư mục core...
mkdir assets 2>nul
mkdir assets\css 2>nul
mkdir assets\js 2>nul
mkdir includes 2>nul
mkdir contests 2>nul

:: Tạo thử 2 thư mục Contest mẫu theo cấu trúc của bạn để test hệ thống
echo [+] Đang tạo các thư mục Contest mẫu (CD_So_hoc, 8_2025)...
mkdir contests\CD_So_hoc 2>nul
mkdir contests\CD_So_hoc\Code 2>nul
mkdir contests\CD_So_hoc\De 2>nul
mkdir contests\CD_So_hoc\Test 2>nul
mkdir contests\CD_So_hoc\Test_an 2>nul
mkdir contests\CD_So_hoc\Logs 2>nul

mkdir contests\8_2025 2>nul
mkdir contests\8_2025\Code 2>nul
mkdir contests\8_2025\De 2>nul
mkdir contests\8_2025\Test 2>nul
mkdir contests\8_2025\Test_an 2>nul
mkdir contests\8_2025\Logs 2>nul

echo --------------------------------------------------------
echo [+] Đang khởi tạo mã nguồn cho các file lõi...

:: 2. File kết nối Database (includes/mysql.php)
(
echo ^<?php
echo session_start^(^);
echo error_reporting^(E_ALL ^& ~E_NOTICE ^& ~E_WARNING^);
echo $servername = "localhost";
echo $username = "root";
echo $password = "";
echo $dbname = "trangweb";
echo $conn = new mysqli^($servername, $username, $password, $dbname^);
echo if ^($conn-^>connect_error^) { die^("Kết nối database thất bại."^); }
echo $conn-^>set_charset^("utf8mb4"^);
echo ^?^>
) > includes\mysql.php

:: 3. File Giao diện Trên (includes/header.php) - Hỗ trợ auto quét danh sách Contest
(
echo ^<?php require_once^("mysql.php"^); 
echo $contests = array_filter^(glob^('contests/*'^), 'is_dir'^);
echo if^(isset^($_GET['contest']^)^) { $_SESSION['current_contest'] = $_GET['contest']; }
echo if^(!isset^($_SESSION['current_contest']^)^) { 
echo     $_SESSION['current_contest'] = !empty^($contests^) ? basename^($contests[0]^) : ""; 
echo }
echo $current_contest = $_SESSION['current_contest'];
echo ^?^>
echo ^<!DOCTYPE html^>
echo ^<html lang="vi"^>
echo ^<head^>
echo     ^<meta charset="UTF-8"^>
echo     ^<meta name="viewport" content="width=device-width, initial-scale=1.0"^>
echo     ^<title^>DMOJ LAN Chấm Thi Tự Động^</title^>
echo     ^<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"^>
echo ^</head^>
echo ^<body class="bg-light"^>
echo ^<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4"^>
echo     ^<div class="container"^>
echo         ^<a class="navbar-brand fw-bold" href="index.php"^>🚀 DMOJ LAN^</a^>
echo         ^<div class="navbar-nav me-auto"^>
echo             ^<a class="nav-link" href="index.php"^>Nộp Bài^</a^>
echo             ^<a class="nav-link" href="data-rank.php"^>Bảng Xếp Hạng^</a^>
echo         ^</div^>
echo         ^<form class="d-flex align-items-center"^>
echo             ^<span class="text-white me-2 text-nowrap"^>Kỳ thi:^</span^>
echo             ^<select class="form-select form-select-sm" onchange="location = this.value;"^>
echo                 ^<?php foreach^($contests as $ct^): $ct_name = basename^($ct^); ^?^>
echo                 ^<option value="?contest=^<?php echo $ct_name;^^>" ^<?php echo $ct_name == $current_contest ? 'selected' : ''; ^?^>^<?php echo $ct_name; ^^>^</option^>
echo                 ^<?php endforeach; ^?^>
echo             ^</select^>
echo         ^</form^>
echo     ^</div^>
echo ^</nav^>
echo ^<div class="container"^>
) > includes\header.php

:: 4. File Giao diện Dưới (includes/footer.php)
(
echo ^</div^>
echo ^<footer class="text-center text-muted py-4 mt-5 border-top"^>
echo     ^<p^>Hệ thống DMOJ LAN v3.0 - Thiết kế vận hành chuyên nghiệp trên Windows^</p^>
echo ^</footer^>
echo ^<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"^>^</script^>
echo ^</body^>
echo ^</html^>
) > includes\footer.php

:: 5. File CSS Custom (assets/css/style.css)
echo /* Style tùy chỉnh hệ thống */ > assets\css\style.css

:: 6. Tạo File index.php rỗng chuẩn bị viết Form nộp bài
echo ^<?php // Trang nộp bài ^?> > index.php

:: 7. Tạo File data-rank.php rỗng chuẩn bị viết Thuật toán điểm
echo ^<?php // Trang bảng điểm ^?> > data-rank.php

echo.
echo ========================================================
echo   KHỞI TẠO THÀNH CÔNG HỆ THỐNG MỚI!
echo ========================================================
echo  Bây giờ cấu trúc thư mục của bạn đã sẵn sàng 100%%.
echo ========================================================
pause