<?php
session_start();
session_unset();
session_destroy();

// Điều hướng tuyệt đối về trang login để không bao giờ bị 404
header("Location: /views/auth/login.php");
exit();
?>