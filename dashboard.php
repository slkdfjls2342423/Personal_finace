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

// Lấy thống kê
$current_month = date('m');
$current_year = date('Y');

// Tổng thu nhập tháng này
$stmt = $conn->prepare("SELECT SUM(amount) as total_income FROM transactions 
                       WHERE user_id = ? AND type = 'income' 
                       AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?");
$stmt->bind_param("iii", $user_id, $current_month, $current_year);
$stmt->execute();
$income_result = $stmt->get_result();
$total_income = $income_result->fetch_assoc()['total_income'] ?? 0;

// Tổng chi tiêu tháng này
$stmt = $conn->prepare("SELECT SUM(amount) as total_expense FROM transactions 
                       WHERE user_id = ? AND type = 'expense' 
                       AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?");
$stmt->bind_param("iii", $user_id, $current_month, $current_year);
$stmt->execute();
$expense_result = $stmt->get_result();
$total_expense = $expense_result->fetch_assoc()['total_expense'] ?? 0;

// Số dư hiện tại
$balance = $total_income - $total_expense;

// Giao dịch gần đây
$stmt = $conn->prepare("SELECT t.*, c.name as category_name, c.color 
                       FROM transactions t 
                       JOIN categories c ON t.category_id = c.id 
                       WHERE t.user_id = ? 
                       ORDER BY t.transaction_date DESC, t.created_at DESC 
                       LIMIT 10");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_transactions = $stmt->get_result();

// Thống kê theo danh mục
$stmt = $conn->prepare("SELECT c.name, c.color, SUM(t.amount) as total 
                       FROM transactions t 
                       JOIN categories c ON t.category_id = c.id 
                       WHERE t.user_id = ? AND t.type = 'expense' 
                       AND MONTH(t.transaction_date) = ? AND YEAR(t.transaction_date) = ?
                       GROUP BY c.id 
                       ORDER BY total DESC 
                       LIMIT 5");
$stmt->bind_param("iii", $user_id, $current_month, $current_year);
$stmt->execute();
$category_stats = $stmt->get_result();
?>

<?php 
$page_title = 'Bảng điều khiển';
include 'includes/header.php'; 
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="fas fa-tachometer-alt me-2"></i>Bảng điều khiển</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <button type="button" class="btn btn-sm btn-outline-primary">Hôm nay</button>
            <button type="button" class="btn btn-sm btn-outline-primary">Tháng này</button>
            <button type="button" class="btn btn-sm btn-outline-primary">Năm nay</button>
        </div>
    </div>
</div>

<!-- Thống kê nhanh -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card card-income">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-2 text-muted">Tổng thu nhập</h6>
                        <h3 class="stat-number text-success"><?php echo number_format($total_income, 0, ',', '.'); ?> ₫</h3>
                    </div>
                    <div class="icon-circle bg-success">
                        <i class="fas fa-arrow-down text-white"></i>
                    </div>
                </div>
                <p class="card-text text-muted">Tháng <?php echo $current_month; ?>/<?php echo $current_year; ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card card-expense">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-2 text-muted">Tổng chi tiêu</h6>
                        <h3 class="stat-number text-danger"><?php echo number_format($total_expense, 0, ',', '.'); ?> ₫</h3>
                    </div>
                    <div class="icon-circle bg-danger">
                        <i class="fas fa-arrow-up text-white"></i>
                    </div>
                </div>
                <p class="card-text text-muted">Tháng <?php echo $current_month; ?>/<?php echo $current_year; ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card card-balance">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-2 text-muted">Số dư hiện tại</h6>
                        <h3 class="stat-number <?php echo $balance >= 0 ? 'text-primary' : 'text-danger'; ?>">
                            <?php echo number_format($balance, 0, ',', '.'); ?> ₫
                        </h3>
                    </div>
                    <div class="icon-circle <?php echo $balance >= 0 ? 'bg-primary' : 'bg-danger'; ?>">
                        <i class="fas fa-wallet text-white"></i>
                    </div>
                </div>
                <p class="card-text text-muted">Cập nhật: <?php echo date('d/m/Y H:i'); ?></p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Giao dịch gần đây -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Giao dịch gần đây</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Ngày</th>
                                <th>Danh mục</th>
                                <th>Mô tả</th>
                                <th class="text-end">Số tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($transaction = $recent_transactions->fetch_assoc()): ?>
                            <tr class="<?php echo $transaction['type'] == 'income' ? 'transaction-income' : 'transaction-expense'; ?>">
                                <td><?php echo date('d/m/Y', strtotime($transaction['transaction_date'])); ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?php echo $transaction['color']; ?>">
                                        <?php echo $transaction['category_name']; ?>
                                    </span>
                                </td>
                                <td><?php echo $transaction['description'] ?: 'Không có mô tả'; ?></td>
                                <td class="text-end <?php echo $transaction['type'] == 'income' ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo ($transaction['type'] == 'income' ? '+' : '-'); ?>
                                    <?php echo number_format($transaction['amount'], 0, ',', '.'); ?> ₫
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if ($recent_transactions->num_rows == 0): ?>
                            <tr>
                                <td colspan="4" class="text-center">Chưa có giao dịch nào</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-end">
                    <a href="transactions.php" class="btn btn-sm btn-primary">Xem tất cả giao dịch</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Thống kê chi tiêu theo danh mục -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Chi tiêu theo danh mục</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="mt-3">
                    <ul class="list-group list-group-flush">
                        <?php while ($cat = $category_stats->fetch_assoc()): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <span class="badge me-2" style="background-color: <?php echo $cat['color']; ?>">&nbsp;</span>
                                <?php echo $cat['name']; ?>
                            </span>
                            <span class="text-danger"><?php echo number_format($cat['total'], 0, ',', '.'); ?> ₫</span>
                        </li>
                        <?php endwhile; ?>
                        
                        <?php if ($category_stats->num_rows == 0): ?>
                        <li class="list-group-item text-center">Chưa có dữ liệu chi tiêu</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Biểu đồ danh mục
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('categoryChart').getContext('2d');
    
    <?php
    // Chuẩn bị dữ liệu cho biểu đồ
    $category_stats->data_seek(0); // Reset pointer
    $labels = [];
    $data = [];
    $colors = [];
    
    while ($cat = $category_stats->fetch_assoc()) {
        $labels[] = $cat['name'];
        $data[] = $cat['total'];
        $colors[] = $cat['color'];
    }
    ?>
    
    const categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($labels); ?>,
            datasets: [{
                data: <?php echo json_encode($data); ?>,
                backgroundColor: <?php echo json_encode($colors); ?>,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        }
    });
});
</script>

<style>
.icon-circle {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}
</style>

<?php include 'includes/footer.php'; ?>