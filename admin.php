<?php
// Mở session và kết nối database trực tiếp
session_start();
require_once("includes/mysql.php");

$msg = "";

// 1. XỬ LÝ BACKEND: Lưu hoặc Cập nhật cấu hình Kỳ thi (Contest)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_contest'])) {
    $cid    = trim($_POST['contest_id']);
    $title  = trim($_POST['title']);
    $start  = $_POST['start_time'];
    $end    = $_POST['end_time'];
    $reg    = isset($_POST['allow_register']) ? 1 : 0;
    $pen    = isset($_POST['penalty_mode']) ? 1 : 0;
    $p_mins = intval($_POST['penalty_mins']);

    if (!empty($cid) && !empty($title)) {
        $stmt = $conn->prepare("INSERT INTO contests (contest_id, title, start_time, end_time, allow_register, penalty_mode, penalty_mins) 
                                VALUES (?, ?, ?, ?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE title=?, start_time=?, end_time=?, allow_register=?, penalty_mode=?, penalty_mins=?");
        $stmt->bind_param("ssssiiisssiiii", $cid, $title, $start, $end, $reg, $pen, $p_mins, $title, $start, $end, $reg, $pen, $p_mins);
        
        if ($stmt->execute()) {
            $msg = "<div class='alert alert-success fw-bold'>🔹 Cập nhật cấu hình cuộc thi [{$title}] thành công!</div>";
        } else {
            $msg = "<div class='alert alert-danger'>❌ Lỗi kết nối database khi lưu cuộc thi!</div>";
        }
        $stmt->close();
    }
}

// 2. XỬ LÝ BACKEND: Cấu hình giới hạn lượt nộp cho từng bài tập cụ thể
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_prob'])) {
    $c_id   = $_POST['c_id'];
    $p_code = strtoupper(trim($_POST['prob_code']));
    $max_s  = intval($_POST['max_submits']);

    if (!empty($c_id) && !empty($p_code)) {
        $stmt = $conn->prepare("INSERT INTO problems (contest_id, prob_code, max_submits) VALUES (?, ?, ?) 
                                ON DUPLICATE KEY UPDATE max_submits = ?");
        $stmt->bind_param("ssii", $c_id, $p_code, $max_s, $max_s);
        
        if ($stmt->execute()) {
            $msg = "<div class='alert alert-success fw-bold'>🔹 Thiết lập giới hạn bài [{$p_code}] thành công: Tối đa {$max_s} lần nộp!</div>";
        } else {
            $msg = "<div class='alert alert-danger'>❌ Lỗi thiết lập giới hạn bài tập!</div>";
        }
        $stmt->close();
    }
}

// 3. ĐỌC DỮ LIỆU: Lấy danh sách các Contest đã cấu hình để hiển thị lên bảng điều khiển
$all_contests = $conn->query("SELECT * FROM contests ORDER BY start_time DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Control Panel - DMOJ LAN Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .card { border-radius: 12px; border: none; }
        .card-header { border-top-left-radius: 12px !important; border-top-right-radius: 12px !important; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h1 class="fw-bold text-danger mb-0">⚙️ DMOJ LAN MANAGEMENT PANEL</h1>
            <p class="text-muted mb-0">Trang quản trị cấu hình quy chế phòng thi, thời gian và penalty.</p>
        </div>
        <a href="index.php" class="btn btn-dark fw-bold shadow-sm px-4">🌍 Quay lại Trang Chủ</a>
    </div>

    <?php echo $msg; ?>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="card-title mb-0 fw-bold">🏆 THÊM / CẤU HÌNH KỲ THI (CONTEST)</h5>
                </div>
                <div class="card-body p-4 bg-white">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Mã thư mục Contest</label>
                            <input type="text" name="contest_id" class="form-control" placeholder="Ví dụ: CD_So_hoc (Trùng tên thư mục trong contests/)" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Tên kỳ thi hiển thị</label>
                            <input type="text" name="title" class="form-control" placeholder="Ví dụ: Kiểm tra Chuyên đề Số học Tổ 1" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-bold">Thời gian mở cổng thi</label>
                                <input type="datetime-local" name="start_time" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-bold">Thời gian khóa cổng thi</label>
                                <input type="datetime-local" name="end_time" class="form-control" required>
                            </div>
                        </div>
                        
                        <hr>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="allow_register" value="1" id="regSwitch" checked>
                            <label class="form-check-label fw-bold" for="regSwitch">Cho phép thí sinh tự Đăng ký tài khoản ngoài net</label>
                        </div>
                        
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="penalty_mode" value="1" id="penaltySwitch">
                            <label class="form-check-label fw-bold text-danger" for="penaltySwitch">Áp dụng luật thi đấu ACM-ICPC (Tính Penalty)</label>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label small text-muted fw-bold">Số phút phạt cho mỗi lần nộp bài sai cấu trúc/kết quả:</label>
                            <input type="number" name="penalty_mins" class="form-control" value="20" min="0">
                        </div>
                        
                        <button type="submit" name="save_contest" class="btn btn-danger w-100 fw-bold py-2 shadow-sm">💾 Cập Nhật Quy Chế Kỳ Thi</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-secondary text-white py-3">
                    <h5 class="card-title mb-0 fw-bold">🔒 GIỚI HẠN LƯỢT SUBMIT TỪNG BÀI</h5>
                </div>
                <div class="card-body p-4 bg-white">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Chọn Kỳ Thi</label>
                            <select name="c_id" class="form-select" required>
                                <option value="">-- Chọn một kỳ thi cấu hình --</option>
                                <?php 
                                if($all_contests && $all_contests->num_rows > 0) {
                                    $all_contests->data_seek(0);
                                    while($c = $all_contests->fetch_assoc()) {
                                        echo "<option value='{$c['contest_id']}'>{$c['title']} ({$c['contest_id']})</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Mã bài tập</label>
                                <input type="text" name="prob_code" class="form-control" placeholder="Ví dụ: UOCSO" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Lượt nộp tối đa</label>
                                <input type="number" name="max_submits" class="form-control" value="20" min="1" required>
                            </div>
                        </div>
                        <button type="submit" name="save_prob" class="btn btn-secondary w-100 fw-bold shadow-sm">🔒 Khóa Giới Hạn Bài Làm</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="card-title mb-0 fw-bold">📋 DANH SÁCH CONTEST ĐÃ CẤU HÌNH</h5>
                </div>
                <div class="card-body p-0 bg-white">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0 text-center small">
                            <thead class="table-dark">
                                <tr>
                                    <th>Mã Folder</th>
                                    <th>Tên hiển thị</th>
                                    <th>ACM Rank</th>
                                    <th>Thời gian thi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if($all_contests && $all_contests->num_rows > 0) {
                                    $all_contests->data_seek(0);
                                    while($c = $all_contests->fetch_assoc()) {
                                        $p_status = $c['penalty_mode'] == 1 ? "<span class='badge bg-danger'>Bật (ACM)</span>" : "<span class='badge bg-secondary'>Tắt</span>";
                                        echo "<tr>";
                                        echo "<td class='fw-bold'>{$c['contest_id']}</td>";
                                        echo "<td class='text-start'>{$c['title']}</td>";
                                        echo "<td>{$p_status}</td>";
                                        echo "<td class='text-muted'>".date('d/m H:i', strtotime($c['start_time']))." đến ".date('d/m H:i', strtotime($c['end_time']))."</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center text-muted p-3'><i>Chưa có cuộc thi nào được cấu hình quy chế.</i></td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>