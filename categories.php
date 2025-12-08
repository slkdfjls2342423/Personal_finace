<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Xử lý thêm danh mục
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $color = $_POST['color'];
    $icon = $_POST['icon'];
    
    $stmt = $conn->prepare("INSERT INTO categories (user_id, name, type, color, icon) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $name, $type, $color, $icon);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Thêm danh mục thành công!</div>';
    } else {
        $message = '<div class="alert alert-danger">Có lỗi xảy ra. Vui lòng thử lại!</div>';
    }
}

// Xử lý xóa danh mục
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    
    // Kiểm tra xem danh mục có giao dịch không
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE category_id = ?");
    $check_stmt->bind_param("i", $delete_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $transaction_count = $check_result->fetch_assoc()['count'];
    
    if ($transaction_count > 0) {
        $message = '<div class="alert alert-danger">Không thể xóa danh mục đã có giao dịch!</div>';
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $delete_id, $user_id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Xóa danh mục thành công!</div>';
        }
    }
}

// Lấy danh sách danh mục
$categories_result = $conn->query("SELECT * FROM categories WHERE user_id = $user_id ORDER BY type, name");
?>

<?php 
$page_title = 'Quản lý Danh mục';
include 'includes/header.php'; 
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="fas fa-list me-2"></i>Quản lý Danh mục</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="fas fa-plus me-2"></i>Thêm danh mục
    </button>
</div>

<?php echo $message; ?>

<div class="row">
    <!-- Danh mục thu nhập -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-arrow-down me-2"></i>Danh mục Thu nhập</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php 
                    $categories_result->data_seek(0); // Reset pointer
                    $has_income = false;
                    while ($category = $categories_result->fetch_assoc()): 
                        if ($category['type'] == 'income'): 
                            $has_income = true;
                    ?>
                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge me-2" style="background-color: <?php echo $category['color']; ?>">
                                            <?php if ($category['icon']): ?>
                                            <i class="<?php echo $category['icon']; ?>"></i>
                                            <?php endif; ?>
                                        </span>
                                        <strong><?php echo $category['name']; ?></strong>
                                    </div>
                                    <div>
                                        <a href="?delete=<?php echo $category['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; endwhile; ?>
                    
                    <?php if (!$has_income): ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">Chưa có danh mục thu nhập nào</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Danh mục chi tiêu -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="fas fa-arrow-up me-2"></i>Danh mục Chi tiêu</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php 
                    $categories_result->data_seek(0); // Reset pointer
                    $has_expense = false;
                    while ($category = $categories_result->fetch_assoc()): 
                        if ($category['type'] == 'expense'): 
                            $has_expense = true;
                    ?>
                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge me-2" style="background-color: <?php echo $category['color']; ?>">
                                            <?php if ($category['icon']): ?>
                                            <i class="<?php echo $category['icon']; ?>"></i>
                                            <?php endif; ?>
                                        </span>
                                        <strong><?php echo $category['name']; ?></strong>
                                    </div>
                                    <div>
                                        <a href="?delete=<?php echo $category['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; endwhile; ?>
                    
                    <?php if (!$has_expense): ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">Chưa có danh mục chi tiêu nào</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal thêm danh mục -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm danh mục mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tên danh mục</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Loại</label>
                        <select name="type" class="form-select" required>
                            <option value="income">Thu nhập</option>
                            <option value="expense">Chi tiêu</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Màu sắc</label>
                        <input type="color" name="color" class="form-control form-control-color" value="#007bff" title="Chọn màu">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Icon (Font Awesome)</label>
                        <input type="text" name="icon" class="form-control" placeholder="fas fa-home">
                        <small class="text-muted">Ví dụ: fas fa-home, fas fa-car, fas fa-utensils</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="add_category" class="btn btn-primary">Thêm danh mục</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>