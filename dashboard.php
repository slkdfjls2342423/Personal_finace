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

// Lấy thống kê
$current_month = date('m');
$current_year = date('Y');

// Tổng thu nhập tháng này
$stmt = $conn->prepare("SELECT SUM(amount) as total_Thu FROM transactions t inner join categories c ON t.category_id = c.id
                       WHERE c.userid = ? AND type = 'Thu' 
                       AND MONTH(datetime) = ? AND YEAR(datetime) = ?");
$stmt->bind_param("iii", $userid, $current_month, $current_year);
$stmt->execute();
$Thu_result = $stmt->get_result();
$total_Thu = $Thu_result->fetch_assoc()['total_Thu'] ?? 0;

// Tổng chi tiêu tháng này
$stmt = $conn->prepare("SELECT SUM(amount) as total_Chi FROM transactions t inner join categories c ON t.category_id = c.id
                       WHERE c.userid = ? AND type = 'Chi' 
                       AND MONTH(datetime) = ? AND YEAR(datetime) = ?");
$stmt->bind_param("iii", $userid, $current_month, $current_year);
$stmt->execute();
$Chi_result = $stmt->get_result();
$total_Chi = $Chi_result->fetch_assoc()['total_Chi'] ?? 0;

// Số dư hiện tại
$balance = $total_Thu - $total_Chi;

// Giao dịch gần đây
$stmt = $conn->prepare("SELECT t.*, c.name,c.type as name
                       FROM transactions t 
                       JOIN categories c ON t.category_id = c.id 
                       WHERE c.userid = ? 
                       ORDER BY t.datetime DESC 
                       LIMIT 10");
$stmt->bind_param("i", $userid);
$stmt->execute();
$recent_transactions = $stmt->get_result();

// Thống kê theo danh mục
$stmt = $conn->prepare("SELECT c.name, SUM(t.amount) as total 
                       FROM transactions t 
                       JOIN categories c ON t.category_id = c.id 
                       WHERE c.userid = ? AND c.type = 'Chi' 
                       AND MONTH(t.datetime) = ? AND YEAR(t.datetime) = ?
                       GROUP BY c.id 
                       ORDER BY total DESC 
                       LIMIT 5");
$stmt->bind_param("iii", $userid, $current_month, $current_year);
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
        <div class="card card-Thu">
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
                <p class="card-text text-muted">Tháng <?php echo $current_month; ?>/<?php echo $current_year; ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card card-Chi">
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
                            <tr class="<?php echo $transaction['type'] == 'Thu' ? 'transaction-Thu' : 'transaction-Chi'; ?>">
                                <td><?php echo date('d/m/Y', strtotime($transaction['datetime'])); ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?php echo $transaction['type']=='Thu'?'green':'red'; ?>">
                                        <?php echo $transaction['category_name']; ?>
                                    </span>
                                </td>
                                <td><?php echo $transaction['description'] ?: 'Không có mô tả'; ?></td>
                                <td class="text-end <?php echo $transaction['type'] == 'Thu' ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo ($transaction['type'] == 'Thu' ? '+' : '-'); ?>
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
    <div>
        <!-- Thống kê theo danh mục -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Thống kê chi tiêu theo danh mục</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" width="400" height="400"></canvas>
            </div>
        </div>
    </div>
    
</div>

<script>
// Biểu đồ danh mục
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('categoryChart').getContext('2d');
    var categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: [
                <?php while ($row = $category_stats->fetch_assoc()): ?>
                    '<?php echo $row['name']; ?>',
                <?php endwhile; ?>
            ],
            datasets: [{
                data: [
                    <?php 
                    // Reset pointer to fetch again
                    $category_stats->data_seek(0);
                    while ($row = $category_stats->fetch_assoc()): ?>
                        <?php echo $row['total']; ?>,
                    <?php endwhile; ?>
                ],
                backgroundColor: [
                    '#FF6384',
                    '#36A2EB',
                    '#FFCE56',
                    '#4BC0C0',
                    '#9966FF'
                ]
            }]
        },
        options: {
            responsive: true,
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