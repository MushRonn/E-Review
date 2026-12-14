<?php
require 'db_connect.php';
echo $conn->connect_error ? "Database connection failed" : "Database connected successfully";
?>
