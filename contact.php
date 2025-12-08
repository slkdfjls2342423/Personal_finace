<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Kiểm tra đăng nhập (không bắt buộc cho trang liên hệ)
$is_logged_in = isset($_SESSION['user_id']);
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message_text = trim($_POST['message']);
    
    if (empty($name) || empty($email) || empty($subject) || empty($message_text)) {
        $message = '<div class="alert alert-danger">Vui lòng điền đầy đủ thông tin!</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="alert alert-danger">Email không hợp lệ!</div>';
    } else {
        $stmt = $conn->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $subject, $message_text);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi sớm nhất.</div>';
            
            // Reset form values
            $name = $email = $subject = $message_text = '';
        } else {
            $message = '<div class="alert alert-danger">Có lỗi xảy ra. Vui lòng thử lại sau!</div>';
        }
    }
}

// Nếu đã đăng nhập, lấy thông tin người dùng
if ($is_logged_in) {
    $user_info = getUserInfo($conn, $_SESSION['user_id']);
    $name = $user_info['full_name'] ?? $_SESSION['username'];
    $email = $user_info['email'];
} else {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
}
$subject = $_POST['subject'] ?? '';
$message_text = $_POST['message'] ?? '';
?>

<?php 
$page_title = 'Liên hệ';
include 'includes/header.php'; 
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="fas fa-envelope me-2"></i>Liên hệ với chúng tôi</h1>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Gửi tin nhắn</h5>
            </div>
            <div class="card-body">
                <?php echo $message; ?>
                
                <form method="POST" action="">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Họ và tên *</label>
                            <input type="text" name="name" class="form-control" required 
                                   value="<?php echo htmlspecialchars($name); ?>"
                                   <?php echo $is_logged_in ? 'readonly' : ''; ?>>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required 
                                   value="<?php echo htmlspecialchars($email); ?>"
                                   <?php echo $is_logged_in ? 'readonly' : ''; ?>>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Tiêu đề *</label>
                        <input type="text" name="subject" class="form-control" required 
                               value="<?php echo htmlspecialchars($subject); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Nội dung *</label>
                        <textarea name="message" class="form-control" rows="6" required><?php echo htmlspecialchars($message_text); ?></textarea>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane me-2"></i>Gửi tin nhắn
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Thông tin liên hệ</h5>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <h6><i class="fas fa-map-marker-alt text-primary me-2"></i>Địa chỉ</h6>
                    <p class="text-muted">123 Đường ABC, Quận XYZ<br>Thành phố Hồ Chí Minh, Việt Nam</p>
                </div>
                
                <div class="mb-4">
                    <h6><i class="fas fa-phone text-primary me-2"></i>Điện thoại</h6>
                    <p class="text-muted">+84 123 456 789</p>
                </div>
                
                <div class="mb-4">
                    <h6><i class="fas fa-envelope text-primary me-2"></i>Email</h6>
                    <p class="text-muted">support@personal-finance.com</p>
                </div>
                
                <div class="mb-4">
                    <h6><i class="fas fa-clock text-primary me-2"></i>Thời gian làm việc</h6>
                    <p class="text-muted">Thứ 2 - Thứ 6: 8:00 - 17:00<br>Thứ 7: 8:00 - 12:00<br>Chủ nhật: Nghỉ</p>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>Hỗ trợ nhanh</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-question me-2"></i>Hướng dẫn sử dụng
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-file-alt me-2"></i>Chính sách bảo mật
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-shield-alt me-2"></i>Điều khoản sử dụng
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-download me-2"></i>Tải ứng dụng
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>