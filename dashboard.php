<?php
session_start();
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Kiểm tra đăng nhập
if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit();
}

$userid = $_SESSION['userid'];

// Xác định khoảng thời gian (mặc định là tháng này)
$period = isset($_GET['period']) ? $_GET['period'] : 'month';
$current_date = date('Y-m-d');

// Khởi tạo biến cho điều kiện SQL và tiêu đề hiển thị
$sql_conditions = "";
$title_period = "";
$start_date = "";
$end_date = "";

switch ($period) {
    case 'today':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        $sql_conditions = "AND DATE(t.datetime) = CURDATE()";
        $title_period = "Hôm nay (" . date('d/m/Y') . ")";
        break;
    
    case 'year':
        $start_date = date('Y-01-01');
        $end_date = date('Y-12-31');
        $sql_conditions = "AND YEAR(t.datetime) = YEAR(CURDATE())";
        $title_period = "Năm " . date('Y');
        break;
    
    case 'month':
    default:
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        $sql_conditions = "AND MONTH(t.datetime) = MONTH(CURDATE()) AND YEAR(t.datetime) = YEAR(CURDATE())";
        $title_period = "Tháng " . date('m') . "/" . date('Y');
        break;
}

// Tổng thu nhập
$stmt = $conn->prepare("SELECT SUM(amount) as total_Thu FROM transactions t 
                       INNER JOIN categories c ON t.category_id = c.id
                       WHERE t.userid = ? AND c.type = 'Thu' 
                       $sql_conditions");
$stmt->bind_param("i", $userid);
$stmt->execute();
$Thu_result = $stmt->get_result();
$total_Thu = $Thu_result->fetch_assoc()['total_Thu'] ?? 0;
$stmt->close();

// Tổng chi tiêu
$stmt = $conn->prepare("SELECT SUM(amount) as total_Chi FROM transactions t 
                       INNER JOIN categories c ON t.category_id = c.id
                       WHERE t.userid = ? AND c.type = 'Chi' 
                       $sql_conditions");
$stmt->bind_param("i", $userid);
$stmt->execute();
$Chi_result = $stmt->get_result();
$total_Chi = $Chi_result->fetch_assoc()['total_Chi'] ?? 0;
$stmt->close();

// Số dư hiện tại
$balance = $total_Thu - $total_Chi;

// Giao dịch gần đây (luôn lấy 10 giao dịch mới nhất bất kể khoảng thời gian)
$stmt = $conn->prepare("SELECT t.*, c.name as category_name, c.type as category_type
                       FROM transactions t 
                       JOIN categories c ON t.category_id = c.id 
                       WHERE t.userid = ? 
                       ORDER BY t.datetime DESC 
                       LIMIT 10");
$stmt->bind_param("i", $userid);
$stmt->execute();
$recent_transactions_result = $stmt->get_result();
$recent_transactions = [];
while ($row = $recent_transactions_result->fetch_assoc()) {
    $recent_transactions[] = $row;
}
$stmt->close();

// Thống kê theo danh mục (chi tiêu) với khoảng thời gian đã chọn
$stmt = $conn->prepare("SELECT c.name, SUM(t.amount) as total 
                       FROM transactions t 
                       JOIN categories c ON t.category_id = c.id 
                       WHERE t.userid = ? AND c.type = 'Chi' 
                       $sql_conditions
                       GROUP BY c.id, c.name
                       ORDER BY total DESC 
                       LIMIT 5");
$stmt->bind_param("i", $userid);
$stmt->execute();
$category_stats_result = $stmt->get_result();
$category_stats = [];
$category_labels = [];
$category_data = [];
$category_colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF'];

while ($row = $category_stats_result->fetch_assoc()) {
    $category_stats[] = $row;
    $category_labels[] = $row['name'];
    $category_data[] = (float)$row['total'];
}
$stmt->close();
?>

<?php 
$page_title = 'Bảng điều khiển';
include 'includes/header.php'; 
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="fas fa-tachometer-alt me-2"></i>Bảng điều khiển <small class="text-muted fs-6">(<?php echo $title_period; ?>)</small></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="?period=today" class="btn btn-sm btn-outline-primary <?php echo ($period == 'today') ? 'active' : ''; ?>">Hôm nay</a>
            <a href="?period=month" class="btn btn-sm btn-outline-primary <?php echo ($period == 'month' || !isset($_GET['period'])) ? 'active' : ''; ?>">Tháng này</a>
            <a href="?period=year" class="btn btn-sm btn-outline-primary <?php echo ($period == 'year') ? 'active' : ''; ?>">Năm nay</a>
        </div>
    </div>
</div>

<!-- Thống kê nhanh -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-2 text-muted">Tổng thu nhập</h6>
                        <h3 class="stat-number text-success"><?php echo number_format($total_Thu, 0, ',', '.'); ?> ₫</h3>
                    </div>
                    <div class="icon-circle bg-success">
                        <i class="fas fa-arrow-down text-white"></i>
                    </div>
                </div>
                <p class="card-text text-muted"><?php echo $title_period; ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-danger">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-subtitle mb-2 text-muted">Tổng chi tiêu</h6>
                        <h3 class="stat-number text-danger"><?php echo number_format($total_Chi, 0, ',', '.'); ?> ₫</h3>
                    </div>
                    <div class="icon-circle bg-danger">
                        <i class="fas fa-arrow-up text-white"></i>
                    </div>
                </div>
                <p class="card-text text-muted"><?php echo $title_period; ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-primary">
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
                <p class="card-text text-muted"><?php echo $title_period; ?></p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-7 mb-4">
        <!-- Giao dịch gần đây -->
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Giao dịch gần đây</h5>
                <?php if ($period != 'today'): ?>
                <span class="badge bg-info">Tất cả thời gian</span>
                <?php endif; ?>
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
                            <?php if (count($recent_transactions) > 0): ?>
                            <?php foreach ($recent_transactions as $transaction): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($transaction['datetime'])); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $transaction['category_type'] == 'Thu' ? 'success' : 'danger'; ?>">
                                        <?php echo htmlspecialchars($transaction['category_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo !empty($transaction['descripttion']) ? htmlspecialchars(substr($transaction['descripttion'], 0, 50)) . (strlen($transaction['descripttion']) > 50 ? '...' : '') : 'Không có mô tả'; ?></td>
                                <td class="text-end <?php echo $transaction['category_type'] == 'Thu' ? 'text-success' : 'text-danger'; ?> fw-bold">
                                    <?php echo ($transaction['category_type'] == 'Thu' ? '+' : '-'); ?>
                                    <?php echo number_format($transaction['amount'], 0, ',', '.'); ?> ₫
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">Chưa có giao dịch nào</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-end mt-3">
                    <a href="transactions.php" class="btn btn-sm btn-primary">Xem tất cả giao dịch</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-5 mb-4">
        <!-- Thống kê theo danh mục -->
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Chi tiêu theo danh mục</h5>
                <span class="badge bg-info"><?php echo $title_period; ?></span>
            </div>
            <div class="card-body d-flex flex-column">
                <?php if (count($category_stats) > 0): ?>
                <div class="chart-container" style="position: relative; height:250px; width:100%">
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="mt-3">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Danh mục</th>
                                <th class="text-end">Số tiền</th>
                                <th class="text-end">Tỷ lệ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_chi_for_percent = $total_Chi > 0 ? $total_Chi : 1;
                            foreach ($category_stats as $index => $stat): 
                                $percentage = ($stat['total'] / $total_chi_for_percent) * 100;
                            ?>
                            <tr>
                                <td>
                                    <span class="badge" style="background-color: <?php echo $category_colors[$index] ?? '#999'; ?>">
                                        <?php echo htmlspecialchars($stat['name']); ?>
                                    </span>
                                </td>
                                <td class="text-end"><?php echo number_format($stat['total'], 0, ',', '.'); ?> ₫</td>
                                <td class="text-end"><?php echo number_format($percentage, 1); ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center my-auto">
                    <p class="text-muted">Chưa có chi tiêu nào trong <?php echo strtolower($title_period); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (count($category_stats) > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('categoryChart').getContext('2d');
    var categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($category_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($category_data); ?>,
                backgroundColor: <?php echo json_encode(array_slice($category_colors, 0, count($category_data))); ?>,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.raw || 0;
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                            return label + ': ' + new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(value) + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
});
</script>
<?php endif; ?>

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

.card {
    transition: transform 0.2s;
}

.card:hover {
    transform: translateY(-2px);
}

.stat-number {
    font-size: 1.8rem;
    font-weight: bold;
}

.table tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

.btn-outline-primary.active {
    background-color: #0d6efd;
    color: white;
}
</style>

<?php include 'includes/footer.php'; ?>