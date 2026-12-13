<?php
// logout.php - Destroy the current user session and redirect to the login page
session_start();
session_unset();
session_destroy();
header("Location: index.php");
exit();
?>