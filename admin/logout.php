<?php
session_start();       // Start the session
session_destroy();     // Destroy all session data
header("Location: ../patients/index.php"); // Redirect to patients home page
exit();
?>
