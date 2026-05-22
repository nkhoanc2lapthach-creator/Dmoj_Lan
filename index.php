<?php 
require_once("includes/header.php"); 

// Cấu hình các đường dẫn động dựa theo Contest đang chọn trong Session
$contest_dir = "contests/" . $current_contest . "/";
$de_dir      = $contest_dir . "De/";
$code_dir    = $contest_dir . "Code/";

$error_msg = "";
$success_msg = "";

// XỬ LÝ BACKEND: Khi học sinh nhấn nút "Nộp Bài"
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_code'])) {
    $username = trim($_POST['username']);
    $ma_bai   = strtoupper(trim($_POST['ma_bai']));
    
    // Kiểm tra bảo mật thông tin nhập vào
    if (empty($username) || empty($ma_bai)) {
        $error_msg = "Vui lòng nhập đầy đủ Username và Mã bài tập!";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error_msg = "Username không được chứa ký tự đặc biệt hoặc khoảng trắng!";
    } elseif (!isset($_FILES['file_code']) || $_FILES['file_code']['error'] == UPLOAD_ERR_NO_FILE) {
        $error_msg = "Vui lòng chọn file mã nguồn (.cpp, .pas, .py) để nộp!";
    } else {
        // Lấy thông tin file upload
        $file_name = $_FILES['file_code']['name'];
        $file_tmp  = $_FILES['file_code']['tmp_name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Các đuôi file được phép nộp
        $allowed_exts = array('cpp', 'pas', 'py', 'c');
        
        if (!in_array($file_ext, $allowed_exts)) {
            $error_msg = "Định dạng file không hợp lệ! Hệ thống chỉ nhận file .cpp, .pas, .py, .c";
        } else {
            // Định dạng tên file chuẩn Themis: [username][MABAI].ext
            // Ví dụ: [ledanglt][UOCSO].cpp
            $new_file_name = "[" . $username . "][" . $ma_bai . "]." . $file_ext;
            $target_file   = $code_dir . $new_file_name;
            
            // Tiến hành di chuyển file vào thư mục Code của Contest
            if (move_uploaded_file($file_tmp, $target_file)) {
                $success_msg = "Nộp bài thành công! Bài làm của <b>{$username}</b> cho bài <b>{$ma_bai}</b> đã được đưa vào hàng đợi chấm.";
            } else {
                $error_msg = "Có lỗi xảy ra trong quá trình lưu file. Hãy kiểm tra lại phân quyền thư mục XAMPP!";
            }
        }
    }
}

// XỬ LÝ LẤY DANH SÁCH ĐỀ BÀI: Quét thư mục De/ để hiển thị cho học sinh tải
$list_debai = array();
if (is_dir($de_dir)) {
    $files = scandir($de_dir);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, array('pdf', 'doc', 'docx', 'txt'))) {
                $list_debai[] = $file;
            }
        }
    }
}
?>

<div class="row">
    <div class="col-md-7 mb-4">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="card-title mb-0 fw-bold">📤 KHU VỰC NỘP BÀI LÀM</h5>
            </div>
            <div class="card-body p-4 bg-white">
                
                <?php if (!empty($error_msg)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_msg; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success_msg)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success_msg; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="username" class="form-label fw-bold">1. Username (Tên đăng nhập)</label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Ví dụ: ledanglt" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                        <div class="form-text text-muted">Nhập chính xác tài khoản được cấp, không chứa dấu và cách.</div>
                    </div>

                    <div class="mb-3">
                        <label for="ma_bai" class="form-label fw-bold">2. Mã bài tập (Tên bài)</label>
                        <input type="text" class="form-control" id="ma_bai" name="ma_bai" placeholder="Ví dụ: UOCSO" value="<?php echo isset($_POST['ma_bai']) ? htmlspecialchars($_POST['ma_bai']) : ''; ?>" required>
                        <div class="form-text text-muted">Mã bài viết hoa, trùng với tên file chạy của đề bài (Ví dụ: UOCSO, TOTAL).</div>
                    </div>

                    <div class="mb-4">
                        <label for="file_code" class="form-label fw-bold">3. Chọn file mã nguồn bài làm</label>
                        <input class="form-control" type="file" id="file_code" name="file_code" accept=".cpp,.pas,.py,.c" required>
                        <div class="form-text text-danger">Chỉ chấp nhận file định dạng mở rộng: .cpp | .pas | .py | .c</div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" name="submit_code" class="btn btn-primary btn-lg fw-bold shadow-sm">🚀 Bấm Nộp Bài Ngay</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-5 mb-4">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-success text-white py-3">
                <h5 class="card-title mb-0 fw-bold">📄 DANH SÁCH ĐỀ BÀI ĐANG THI</h5>
            </div>
            <div class="card-body p-0 bg-white">
                <?php if (empty($list_debai)): ?>
                    <div class="p-4 text-center text-muted">
                        <i>Chưa có file đề bài nào được upload cho kỳ thi này.</i>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush rounded-bottom-3">
                        <?php foreach ($list_debai as $de): ?>
                            <?php 
                            $ten_bai_hien_thi = strtoupper(pathinfo($de, PATHINFO_FILENAME)); 
                            $file_url = $de_dir . $de;
                            ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center p-3">
                                <div>
                                    <h6 class="mb-1 fw-bold text-dark">Bài: <?php echo $ten_bai_hien_thi; ?></h6>
                                    <small class="text-muted">Tên file đề: <?php echo $de; ?></small>
                                </div>
                                <a href="<?php echo $file_url; ?>" target="_blank" class="btn btn-sm btn-outline-success px-3 rounded-pill fw-bold">
                                    ⬇️ Tải Đề
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-3 bg-light border-0 shadow-sm rounded-3">
            <div class="card-body text-secondary small p-3">
                <h6 class="fw-bold text-dark">💡 Quy tắc làm bài LAN:</h6>
                <ul class="mb-0 ps-3">
                    <li>Chọn đúng <b>Kỳ thi</b> trên thanh Menu trước khi nộp.</li>
                    <li>Sử dụng cấu trúc đọc/ghi file chuẩn nếu đề bài yêu cầu.</li>
                    <li>Theo dõi tiến độ chấm trực tiếp tại <b>Bảng xếp hạng</b>.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once("includes/footer.php"); ?>