<?php
// Test session without any output
session_start();
echo "Session started successfully!";
echo "<br>Session ID: " . session_id();
?>
