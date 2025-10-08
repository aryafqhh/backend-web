<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['email']) || !isset($data['password']) || !isset($data['name'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "msg" => "Data tidak lengkap"]);
    exit;
}

$file = __DIR__ . "/users.json";

// Ambil data user lama
if (file_exists($file)) {
    $users = json_decode(file_get_contents($file), true);
} else {
    $users = [];
}

// Cek apakah email sudah terdaftar
foreach ($users as $user) {
    if ($user['email'] === $data['email']) {
        http_response_code(400);
        echo json_encode(["success" => false, "msg" => "Email sudah digunakan"]);
        exit;
    }
}

// Simpan user baru
$newUser = [
    "name" => $data['name'],
    "email" => $data['email'],
    "password" => password_hash($data['password'], PASSWORD_DEFAULT),
    "role" => $data['role'] ?? "mahasiswa"
];
$users[] = $newUser;

file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT));

echo json_encode(["success" => true, "msg" => "Registrasi berhasil", "user" => $newUser]);
