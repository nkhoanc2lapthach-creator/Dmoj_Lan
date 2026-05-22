<?php 
require_once("includes/header.php"); 

// 1. Định nghĩa các đường dẫn động dựa trên Contest đang chọn
$contest_dir = "contests/" . $current_contest . "/";
$logs_dir    = $contest_dir . "Logs/";

$chuanop = "-"; 
$sltv = 0; 
$tentv = array();
$member_names = array();

// 2. Lấy danh sách thành viên từ Database
$result = $conn->query("SELECT username, name FROM members");
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $sltv++;
        $tentv[$sltv] = $row["username"];
        $member_names[$row["username"]] = $row["name"];
    }
}

// 3. THỰC TẾ: Quét thư mục Logs để tự động trích xuất danh sách MÃ BÀI TẬP THỰC TẾ
$nameb = array(); // Mảng chứa danh sách các bài tập xuất hiện trong log
$user_scores = array(); // Mảng lưu điểm

if (is_dir($logs_dir)) {
    $files = scandir($logs_dir);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $filename = pathinfo($file, PATHINFO_FILENAME);
            $user = ""; $bai = "";
            
            // Tách tên user và mã bài từ file log
            if (strpos($filename, '‣') !== false) {
                $parts = explode('‣', $filename);
                $user = trim($parts[0]); $bai = strtoupper(trim($parts[1]));
            } else if (strpos($filename, ']') !== false) {
                $r = explode(']', $filename);
                $user = trim($r[0], '['); $bai = strtoupper(trim($r[1], '['));
            }

            if (!empty($user) && !empty($bai)) {
                // Đút mã bài vào danh sách nếu chưa tồn tại (Dùng để dựng cột hoặc danh sách)
                if (!in_array($bai, $nameb)) {
                    $nameb[] = $bai;
                }

                // Đọc dòng đầu tiên lấy điểm số từ file log
                $file_path = $logs_dir . $file;
                if (file_exists($file_path)) {
                    $fi = fopen($file_path, "r");
                    $first_line = fgets($fi);
                    fclose($fi);
                    if (preg_match('#:\s*([0-9\.]+)#', $first_line, $res)) {
                        $user_scores[$user][$bai] = (float)trim($res[1]);
                    }
                }
            }
        }
    }
}

// Sắp xếp lại tên bài tập theo thứ tự bảng chữ cái cho đẹp mắt
sort($nameb);
$slbt = count($nameb); // Tổng số bài tập thực tế thu được từ hệ thống chấm

// 4. BIẾN ĐỘNG CHẾ ĐỘ HIỂN THỊ (Dựa vào số lượng bài thực tế phát sinh)
// Nếu tổng số bài học sinh đã nộp làm được từ 1 đến 8 bài -> Hiện Ma trận Kỳ thi
// Nếu vượt quá 8 bài -> Tự động chuyển sang giao diện Luyện tập rút gọn
$is_matrix_mode = ($slbt <= 8) ? true : false;

// 5. TỔNG HỢP DỮ LIỆU VÀ TÍNH ĐIỂM
$rank_data = array();
for ($i = 1; $i <= $sltv; $i++) {
    $u = $tentv[$i];
    $total = 0;
    $solved_count = 0;
    $matrix_points = array();
    $list_details = array();
    
    // Khởi tạo trạng thái mặc định cho chế độ ma trận
    if ($is_matrix_mode) {
        foreach ($nameb as $b_id) {
            $matrix_points[$b_id] = $chuanop;
        }
    }
    
    // Đổ dữ liệu điểm thực tế
    if (isset($user_scores[$u]) && is_array($user_scores[$u])) {
        foreach ($user_scores[$u] as $bai_id => $diem) {
            $total += $diem;
            if ($diem > 0) $solved_count++;
            
            if ($is_matrix_mode) {
                $matrix_points[$bai_id] = $diem;
            }
            $list_details[] = array('name' => $bai_id, 'score' => $diem);
        }
    }
    
    $rank_data[] = array(
        'username' => $u,
        'name' => isset($member_names[$u]) ? $member_names[$u] : '',
        'total_score' => $total,
        'solved_count' => $solved_count,
        'matrix_points' => $matrix_points,
        'list_details' => $list_details
    );
}

// 6. THUẬT TOÁN XẾP HẠNG (Điểm cao đứng trước -> Số bài giải đứng trước)
usort($rank_data, function($a, $b) {
    if ($a['total_score'] == $b['total_score']) {
        return $b['solved_count'] <=> $a['solved_count'];
    }
    return $b['total_score'] <=> $a['total_score'];
});
?>

<div class="card shadow-sm border-0 rounded-3 mb-4 bg-dark text-white text-center py-4">
    <div class="card-body">
        <?php if ($is_matrix_mode): ?>
            <span class="badge bg-danger mb-2 px-3 py-2 text-uppercase fw-bold">🔥 LIVE CONTEST SCOREBOARD</span>
        <?php else: ?>
            <span class="badge bg-success mb-2 px-3 py-2 text-uppercase fw-bold">📚 PRACTICE LAB RANKING</span>
        <?php endif; ?>
        <h2 class="fw-bold mb-1"><?php echo str_replace("_", " ", $current_contest); ?></h2>
        <p class="text-white-50 small mb-0">
            Hệ thống tự động nhận diện bài làm từ Log chấm | <b>Tổng số bài đã kích hoạt: <?php echo $slbt; ?> bài</b>
        </p>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body p-0 bg-white">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle text-center mb-0">
                <thead class="table-secondary text-uppercase fs-6">
                    <tr>
                        <th style="width: 70px;">Hạng</th>
                        <th class="text-start" style="width: 150px;">Username</th>
                        <th class="text-start" style="width: 220px;">Tên Thí Sinh</th>
                        
                        <?php if ($is_matrix_mode): ?>
                            <?php foreach ($nameb as $b_name): ?>
                                <th class='px-4'><?php echo $b_name; ?></th>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <th style="width: 140px;">Số bài nộp</th>
                            <th class="text-start">Chi tiết bài làm</th>
                        <?php endif; ?>
                        
                        <th style="width: 140px;" class="text-primary">Tổng Điểm</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $stt = 0;
                    foreach ($rank_data as $row): 
                        $stt++;
                        $row_style = "";
                        if ($stt == 1) $row_style = "background-color: #f1fcf4;";
                        if ($stt == 2) $row_style = "background-color: #fffdf0;";
                    ?>
                        <tr style="<?php echo $row_style; ?>">
                            <td class="fw-bold fs-5 text-secondary"><?php echo $stt; ?></td>
                            <td class="text-start fw-bold text-dark"><?php echo htmlspecialchars($row['username']); ?></td>
                            <td class="text-start"><?php echo htmlspecialchars($row['name']); ?></td>
                            
                            <?php if ($is_matrix_mode): ?>
                                <?php 
                                foreach ($nameb as $b_name) {
                                    $diem = isset($row['matrix_points'][$b_name]) ? $row['matrix_points'][$b_name] : $chuanop;
                                    
                                    if ($diem === $chuanop) {
                                        echo "<td class='text-muted' style='background-color: #fafafa;'>-</td>";
                                    } else if ($diem == 0) {
                                        echo "<td class='table-danger fw-bold text-danger' style='background-color: #fce8e6;'>0.0</td>";
                                    } else if ($diem == 20) {
                                        echo "<td class='table-success fw-bold text-success' style='background-color: #e6f4ea;'>20.0</td>";
                                    } else {
                                        echo "<td class='table-warning fw-bold' style='background-color: #fef7e0; color: #b06000;'>" . $diem . "</td>";
                                    }
                                }
                                ?>
                            <?php else: ?>
                                <td>
                                    <span class="badge bg-light text-dark border fw-bold px-3 py-2">
                                        🚀 <?php echo $row['solved_count']; ?> bài
                                    </span>
                                end
                                <td class="text-start">
                                    <?php if (empty($row['list_details'])): ?>
                                        <span class="text-muted small"><i>Chưa nộp bài nào</i></span>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php foreach ($row['list_details'] as $bai): ?>
                                                <?php 
                                                    $btn_color = ($bai['score'] == 20) ? "btn-success" : "btn-outline-primary";
                                                    if($bai['score'] == 0) $btn_color = "btn-outline-danger";
                                                ?>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <span class="btn btn-dark btn-sm fw-bold"><?php echo $bai['name']; ?></span>
                                                    <span class="btn <?php echo $btn_color; ?> btn-sm fw-bold px-2"><?php echo $bai['score']; ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            
                            <td class="fw-bold text-primary fs-4" style="background-color: #f4f7ff;"><?php echo $row['total_score']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once("includes/footer.php"); ?>