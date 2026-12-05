<?php
// =====================================================================
//  index.php - Trang mặc định khi mở http://localhost/Track-Money/
//  Chuyển thẳng sang trang Giao dịch (chưa đăng nhập thì trang đó
//  sẽ tự đưa về trang đăng nhập).
// =====================================================================
require 'config.php';
chuyen_trang('transactions.php');
