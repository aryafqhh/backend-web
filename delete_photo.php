<?php
session_start();
include "config/db.php";

$id = $_SESSION['user_id'];

// reset ke default
mysqli_query($conn, "UPDATE users SET photo=NULL WHERE id=$id");

header("Location: profile.php");
?>
