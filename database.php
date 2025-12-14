<?php

$servername = "sql105.infinityfree.com";
$dbuser = "if0_40677103";
$dbpass = "uVfzYCKrtIVG8";
$dbname = "if0_40677103_ferry_reservation";

$conn = new mysqli($servername, $dbuser, $dbpass, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>