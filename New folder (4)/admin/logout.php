<?php
require_once 'config.php';

// تخریب سشن
session_destroy();

// هدایت به صفحه ورود
header('Location: login.php');
exit;
?>