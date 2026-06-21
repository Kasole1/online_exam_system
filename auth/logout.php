<?php
session_start();
session_unset();
session_destroy();

// Redirect to login page
header('Location: ../auth/login.php?msg=logged_out');
exit;
?>
