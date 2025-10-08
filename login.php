<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['email']) || !isset($data['password'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "msg" => "Email dan password wajib diisi"]);
    exit;
}

$file = __DIR__ . "/users.json";

// Jika belum ada user sama sekali
if (!file_exists($file)) {
    http_response_code(401);
    echo json_encode(["success" => false, "msg" => "Belum ada user terdaftar"]);
    exit;
}

$users = json_decode(file_get_contents($file), true);
$found = null;

foreach ($users as $user) {
    if ($user['email'] === $data['email'] && password_verify($data['password'], $user['password'])) {
        $found = $user;
        break;
    }
}

if ($found) {
    echo json_encode([
        "success" => true,
        "user" => [
            "name" => $found['name'],
            "email" => $found['email'],
            "role" => $found['role']
        ]
    ]);
} else {
    http_response_code(401);
    echo json_encode(["success" => false, "msg" => "Email atau password salah"]);
}
