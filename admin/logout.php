<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::logoutAdmin();
redirect('/admin/login.php');
