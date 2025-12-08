    <?php if (isset($_SESSION['user_id'])): ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/app.js"></script>
    
    <footer class="bg-dark text-white py-3 mt-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Quản lý Thu Chi Cá nhân</h5>
                    <p>Giúp bạn quản lý tài chính cá nhân một cách hiệu quả</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p>© <?php echo date('Y'); ?> - Tất cả các quyền được bảo lưu</p>
                    <p>Email: support@personal-finance.com</p>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>