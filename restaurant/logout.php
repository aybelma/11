<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::logoutResto();
redirect('/restaurant/login.php');
