<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Kiểm tra đăng nhập
if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit();
}

$userid = $_SESSION['userid'];
$message = '';

// Xử lý thêm giao dịch mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_transaction'])) {
    $category_id = $_POST['category_id'];
    $amount = $_POST['amount'];
    $type = $_POST['type'];
    $description = trim($_POST['description']);
    $transaction_date = $_POST['transaction_date'];
    
    $stmt = $conn->prepare("INSERT INTO transactions (userid, category_id, amount, type, description, transaction_date) 
                           VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iidsss", $userid, $category_id, $amount, $type, $description, $transaction_date);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Thêm giao dịch thành công!</div>';
    } else {
        $message = '<div class="alert alert-danger">Có lỗi xảy ra. Vui lòng thử lại!</div>';
    }
}

// Xử lý xóa giao dịch
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    
    // Kiểm tra quyền sở hữu
    $stmt = $conn->prepare("SELECT id FROM transactions WHERE id = ? AND userid = ?");
    $stmt->bind_param("ii", $delete_id, $userid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Xóa giao dịch thành công!</div>';
        }
    }
}

// Lấy danh sách danh mục
$categories_result = $conn->query("SELECT * FROM categories c  WHERE userid = $userid ORDER BY type, name");

// Lấy danh sách giao dịch với phân trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Điều kiện tìm kiếm
$search_conditions = [];
$params = [];
$param_types = '';

if (isset($_GET['type']) && $_GET['type'] != '') {
    $search_conditions[] = "t.type = ?";
    $params[] = $_GET['type'];
    $param_types .= 's';
}

if (isset($_GET['category_id']) && $_GET['category_id'] != '') {
    $search_conditions[] = "t.category_id = ?";
    $params[] = $_GET['category_id'];
    $param_types .= 'i';
}

if (isset($_GET['start_date']) && $_GET['start_date'] != '') {
    $search_conditions[] = "t.transaction_date >= ?";
    $params[] = $_GET['start_date'];
    $param_types .= 's';
}

if (isset($_GET['end_date']) && $_GET['end_date'] != '') {
    $search_conditions[] = "t.transaction_date <= ?";
    $params[] = $_GET['end_date'];
    $param_types .= 's';
}

$where_clause = count($search_conditions) > 0 ? "AND " . implode(" AND ", $search_conditions) : "";

// Đếm tổng số bản ghi
$count_sql = "SELECT COUNT(*) as total FROM transactions t 
              JOIN categories c ON t.category_id = c.id 
              WHERE c.userid = $userid $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

// Lấy dữ liệu giao dịch
$sql = "SELECT t.*, c.name as category_name, c.type, c.type as category_type 
        FROM transactions t 
        JOIN categories c ON t.category_id = c.id 
        WHERE c.userid = $userid $where_clause 
        ORDER BY t.datetime DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$params[] = $limit;
$params[] = $offset;
$param_types .= 'ii';

if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$transactions_result = $stmt->get_result();
?>

<?php 
$page_title = 'Quản lý Giao dịch';
include 'includes/header.php'; 
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="fas fa-exchange-alt me-2"></i>Quản lý Giao dịch</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
        <i class="fas fa-plus me-2"></i>Thêm giao dịch
    </button>
</div>

<?php echo $message; ?>

<!-- Bộ lọc -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Bộ lọc</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Loại giao dịch</label>
                <select name="type" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="Thu" <?php echo (isset($_GET['type']) && $_GET['type'] == 'Thu') ? 'selected' : ''; ?>>Thu nhập</option>
                    <option value="Chi" <?php echo (isset($_GET['type']) && $_GET['type'] == 'Chi') ? 'selected' : ''; ?>>Chi tiêu</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Danh mục</label>
                <select name="category_id" class="form-select">
                    <option value="">Tất cả danh mục</option>
                    <?php while ($cat = $categories_result->fetch_assoc()): ?>
                    <option value="<?php echo $cat['id']; ?>" 
                        <?php echo (isset($_GET['category_id']) && $_GET['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                        <?php echo $cat['name']; ?> (<?php echo $cat['type'] == 'Thu' ? 'Thu' : 'Chi'; ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Từ ngày</label>
                <input type="date" name="start_date" class="form-control" 
                       value="<?php echo $_GET['start_date'] ?? ''; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Đến ngày</label>
                <input type="date" name="end_date" class="form-control" 
                       value="<?php echo $_GET['end_date'] ?? ''; ?>">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i>Tìm kiếm
                </button>
                <a href="transactions.php" class="btn btn-secondary">Xóa bộ lọc</a>
            </div>
        </form>
    </div>
</div>

<!-- Danh sách giao dịch -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Danh sách giao dịch</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Ngày</th>
                        <th>Danh mục</th>
                        <th>Mô tả</th>
                        <th>Loại</th>
                        <th class="text-end">Số tiền</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($transaction = $transactions_result->fetch_assoc()): ?>
                    <tr class="<?php echo $transaction['category_type'] == 'Thu' ? 'table-success' : 'table-danger'; ?>">
                        <td><?php echo date('d/m/Y', strtotime($transaction['transaction_date'])); ?></td>
                        <td>
                            <span class="badge" style="background-color: <?php echo $transaction['color']; ?>">
                                <?php echo $transaction['category_name']; ?>
                            </span>
                        </td>
                        <td><?php echo $transaction['description'] ?: 'Không có mô tả'; ?></td>
                        <td>
                            <span class="badge bg-<?php echo $transaction['category_type'] == 'Thu' ? 'success' : 'danger'; ?>">
                                <?php echo $transaction['category_type'] == 'Thu' ? 'Thu nhập' : 'Chi tiêu'; ?>
                            </span>
                        </td>
                        <td class="text-end fw-bold">
                            <?php echo ($transaction['category_type'] == 'Thu' ? '+' : '-'); ?>
                            <?php echo number_format($transaction['amount'], 0, ',', '.'); ?> ₫
                        </td>
                        <td class="text-center">
                            <a href="?delete=<?php echo $transaction['id']; ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirm('Bạn có chắc chắn muốn xóa giao dịch này?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if ($transactions_result->num_rows == 0): ?>
                    <tr>
                        <td colspan="6" class="text-center">Không có giao dịch nào</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Phân trang -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo isset($_GET['type']) ? '&type=' . $_GET['type'] : ''; ?><?php echo isset($_GET['category_id']) ? '&category_id=' . $_GET['category_id'] : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Modal thêm giao dịch -->
<div class="modal fade" id="addTransactionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm giao dịch mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Loại giao dịch</label>
                        <select name="type" class="form-select" id="transactionType" required onchange="showDanhMuc()">
                            <option value="">Chọn loại</option>
                            <option value="Thu">Thu nhập</option>
                            <option value="Chi">Chi tiêu</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Danh mục</label>
                        <select name="category_id" class="form-select" id="categorySelect" required>
                            <option value="">Chọn danh mục</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Số tiền (VNĐ)</label>
                        <input type="number" name="amount" class="form-control" min="0" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Ngày giao dịch</label>
                        <input type="date" name="transaction_date" class="form-control" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Mô tả (tùy chọn)</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="add_transaction" class="btn btn-primary">Thêm giao dịch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Load categories based on selected type
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('transactionType');
    const categorySelect = document.getElementById('categorySelect');
    
});
function showDanhMuc() {
        const selectedType = typeSelect.value;
        if(!selectedType) {
            categorySelect.innerHTML = '<option value="">Chọn danh mục</option>';
            return;
        }
        <?php
            $sql = "SELECT id, name FROM categories WHERE userid = $userid and type = ? ORDER BY type, name";
            $categories = [];
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $categories[$row['type']][] = ['id' => $row['id'], 'name' => $row['name']];
                
            }
        ?>

        };
        
        if (selectedType && categories[selectedType]) {
            categories[selectedType].forEach(function(cat) {
                const option = document.createElement('option');
                option.value = cat.id;
                option.textContent = cat.name;
                categorySelect.appendChild(option);
            });
        }
</script>

<?php include 'includes/footer.php'; ?>