<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

$is_logged_in = isset($_SESSION['user_id']);

// Nếu đã đăng nhập, chuyển hướng đến dashboard
if ($is_logged_in) {
    header("Location: dashboard.php");
    exit();
}
?>

<?php 
$page_title = 'Trang chủ';
include 'includes/header.php'; 
?>

<div class="container-fluid px-0">
    <!-- Hero Section -->
    <div class="hero-section" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-6 text-white">
                    <h1 class="display-4 fw-bold mb-4">Quản lý Thu Chi Cá nhân Thông minh</h1>
                    <p class="lead mb-4">Giải pháp toàn diện giúp bạn theo dõi thu nhập, chi tiêu và đạt được mục tiêu tài chính cá nhân một cách dễ dàng.</p>
                    <div class="d-flex gap-3">
                        <a href="register.php" class="btn btn-light btn-lg px-4">
                            <i class="fas fa-rocket me-2"></i>Bắt đầu ngay
                        </a>
                        <a href="#features" class="btn btn-outline-light btn-lg px-4">
                            <i class="fas fa-info-circle me-2"></i>Tìm hiểu thêm
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="https://cdn.pixabay.com/photo/2017/09/07/08/54/money-2724241_1280.jpg" 
                         alt="Personal Finance" 
                         class="img-fluid rounded shadow-lg">
                </div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div id="features" class="container py-5">
        <h2 class="text-center mb-5">Tính năng nổi bật</h2>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="feature-icon mb-4">
                            <i class="fas fa-chart-line fa-3x text-primary"></i>
                        </div>
                        <h4 class="card-title mb-3">Theo dõi thu chi</h4>
                        <p class="card-text">Ghi chép và phân tích thu nhập, chi tiêu theo thời gian thực với biểu đồ trực quan.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="feature-icon mb-4">
                            <i class="fas fa-chart-pie fa-3x text-success"></i>
                        </div>
                        <h4 class="card-title mb-3">Phân tích chi tiêu</h4>
                        <p class="card-text">Phân loại chi tiêu theo danh mục, hiểu rõ thói quen tiêu dùng của bản thân.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 text-center border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="feature-icon mb-4">
                            <i class="fas fa-bell fa-3x text-warning"></i>
                        </div>
                        <h4 class="card-title mb-3">Nhắc nhở ngân sách</h4>
                        <p class="card-text">Thiết lập ngân sách và nhận cảnh báo khi chi tiêu vượt mức cho phép.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="bg-light py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <h2 class="mb-4">Bắt đầu hành trình tài chính thông minh ngay hôm nay!</h2>
                    <p class="lead mb-4">Hoàn toàn miễn phí. Không cần thẻ tín dụng. Đăng ký chỉ trong 30 giây.</p>
                    <a href="register.php" class="btn btn-primary btn-lg px-5">
                        <i class="fas fa-user-plus me-2"></i>Đăng ký miễn phí
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="container py-5">
        <div class="row text-center">
            <div class="col-md-3 mb-4">
                <h3 class="display-4 fw-bold text-primary">500+</h3>
                <p class="text-muted">Người dùng tin tưởng</p>
            </div>
            <div class="col-md-3 mb-4">
                <h3 class="display-4 fw-bold text-success">1M+</h3>
                <p class="text-muted">Giao dịch được ghi nhận</p>
            </div>
            <div class="col-md-3 mb-4">
                <h3 class="display-4 fw-bold text-warning">24/7</h3>
                <p class="text-muted">Hỗ trợ khách hàng</p>
            </div>
            <div class="col-md-3 mb-4">
                <h3 class="display-4 fw-bold text-danger">100%</h3>
                <p class="text-muted">Bảo mật dữ liệu</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>