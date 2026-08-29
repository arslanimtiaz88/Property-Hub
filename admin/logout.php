<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$_SESSION = [];
session_destroy();
session_start();
redirect('admin/login.php');
