<?php
require_once __DIR__ . '/functions.php';
if (!is_post()) redirect('index.php');
csrf_check();
$_SESSION = [];
session_destroy();
redirect('index.php');
