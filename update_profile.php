<?php
session_start();
include "config/db.php";

$id = $_SESSION['user_id'];
$nama = $_POST['nama'];
$nim = $_POST['nim'];
$jurusan = $_POST['jurusan'];
$prodi = $_POST['prodi'];

mysqli_query($conn, "UPDATE users SET nama='$nama', nim='$nim', jurusan='$jurusan', prodi='$prodi' WHERE id=$id");

header("Location: profile.php");
?>
