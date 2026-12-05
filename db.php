<?php

$conn = mysqli_connect(
    "localhost",
    "root",
    "",
    "digital_notice_board"
);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

?>