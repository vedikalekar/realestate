<?php
require_once 'config.php';

session_destroy();
redirect('user/dashboard.php');
?>