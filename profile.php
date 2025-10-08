<?php
session_start();
include "config/db.php";

if (!isset($_SESSION['user_id'])) {
  header("Location: form_login.php");
  exit;
}

$id = $_SESSION['user_id'];
$result = mysqli_query($conn, "SELECT * FROM users WHERE id=$id");
$data = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Profil</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="wrapper">
    <div class="navbar">
      <i class="fas fa-home"></i>
      <i class="fas fa-user"></i>
      <i class="fas fa-bell"></i>
    </div>

    <div class="container">
      <!-- Form biodata -->
      <div class="form-section">
        <form action="update_profile.php" method="POST">
          <div class="form-group">
            <label>Nama</label>
            <input type="text" name="nama" value="<?= $data['nama'] ?>">
          </div>
          <div class="form-group">
            <label>NIM</label>
            <input type="text" name="nim" value="<?= $data['nim'] ?>">
          </div>
          <div class="form-group">
            <label>Jurusan</label>
            <input type="text" name="jurusan" value="<?= $data['jurusan'] ?>">
          </div>
          <div class="form-group">
            <label>Prodi</label>
            <input type="text" name="prodi" value="<?= $data['prodi'] ?>">
          </div>
          <button type="submit">Simpan</button>
        </form>
      </div>

      <!-- Foto profil -->
      <div class="profile-section">
        <img src="uploads/<?= $data['photo'] ?: 'default.png' ?>" class="profile-img" id="profile-img">

        <div class="profile-menu" id="menu">
          <form action="upload_photo.php" method="POST" enctype="multipart/form-data">
            <button type="button" onclick="document.getElementById('fileInput').click()">Upload Foto</button>
            <input type="file" id="fileInput" name="photo" style="display:none" onchange="this.form.submit()">
          </form>
          <form action="delete_photo.php" method="POST">
            <button type="submit">Hapus Foto</button>
          </form>
          <form action="logout.php" method="POST">
            <button type="submit">Logout</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="js/profile.js"></script>
</body>
</html>
