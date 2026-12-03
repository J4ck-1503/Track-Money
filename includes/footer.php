<?php
// =====================================================================
//  footer.php - Phần cuối chung + thanh điều hướng dưới đáy (giống app điện thoại)
// =====================================================================
$trang_hien_tai = basename($_SERVER['PHP_SELF']);

// Danh sách mục trên thanh dưới: [tên file, biểu tượng, chữ]
$menu = [
    ['index.php',        'bi-house',          'Tổng quan'],
    ['transactions.php', 'bi-list-ul',        'Giao dịch'],
    ['wallets.php',      'bi-wallet2',        'Ví'],
    ['debts.php',        'bi-people',         'Khoản nợ'],
    ['more.php',         'bi-three-dots',     'Thêm'],
];

// Các trang con thuộc về mục nào trên thanh dưới (để tô sáng đúng mục)
$thuoc_muc = [
    'transaction_form.php' => 'transactions.php',
    'wallet_form.php'      => 'wallets.php',
    'debt_form.php'        => 'debts.php',
    'categories.php'       => 'more.php',
    'recurring.php'        => 'more.php',
    'recurring_form.php'   => 'more.php',
    'account.php'          => 'more.php',
];
$muc_sang = $thuoc_muc[$trang_hien_tai] ?? $trang_hien_tai;
?>
</main>

<?php if (!($an_menu ?? false)): ?>
    <?php if ($trang_hien_tai !== 'transaction_form.php'): ?>
        <!-- Nút tròn "+" để ghi nhanh một giao dịch (ẩn khi đang ở chính trang thêm giao dịch) -->
        <a href="transaction_form.php" class="fab" title="Thêm giao dịch"><i class="bi bi-plus-lg"></i></a>
    <?php endif; ?>

    <!-- Thanh điều hướng dưới đáy -->
    <nav class="bottom-nav">
        <div class="app-container d-flex">
            <?php foreach ($menu as $muc): ?>
                <a href="<?= $muc[0] ?>" class="<?= $muc_sang === $muc[0] ? 'active' : '' ?>">
                    <i class="bi <?= $muc[1] ?>"></i>
                    <span><?= $muc[2] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
<?php endif; ?>

<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>
