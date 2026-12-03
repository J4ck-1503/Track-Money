<?php
// =====================================================================
//  logout.php - Đăng xuất: xoá session rồi quay về trang đăng nhập
// =====================================================================
require 'config.php';

$_SESSION = [];
session_destroy();

chuyen_trang('login.php');
