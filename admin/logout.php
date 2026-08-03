<?php
require_once __DIR__ . '/../includes/init.php';
unset($_SESSION['owner_id']);
redirect('admin/login.php');
