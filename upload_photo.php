<?php
session_start();
include "config/db.php";

$id = $_SESSION['user_id'];

if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $filename = "user_" . $id . "." . $ext;
    $target = "uploads/" . $filename;

    if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
        mysqli_query($conn, "UPDATE users SET photo='$filename' WHERE id=$id");
    }
}

header("Location: profile.php");
?>
