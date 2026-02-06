<?php
session_start();
require "../tools/db.php";

header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    echo json_encode(["response" => "Not authenticated."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$title   = trim($data["title"] ?? "");
$message = trim($data["message"] ?? "");
$user_id = $_SESSION["user_id"];

if (!$title || !$message) {
    echo json_encode(["response" => "All fields are required."]);
    exit;
}

/* ---------- Save to DB ---------- */
$conn = getDBConnection();
$stmt = $conn->prepare(
    "INSERT INTO submissions (user_id, title, message) VALUES (?, ?, ?)"
);
$stmt->bind_param("iss", $user_id, $title, $message);
$stmt->execute();
$stmt->close();
$conn->close();

/* ---------- Claude API ---------- */

$envPath = __DIR__ . '/../priv/.env';

if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$key, $value] = explode('=', $line, 2);
        putenv(trim($key) . '=' . trim($value));
    }
}

$apiKey = getenv("CLAUDE_APIKEY");
$model  = getenv("CLAUDE_MODEL") ?: "claude-3-haiku-20240307";

if (!$apiKey) {
    echo json_encode([
        "response" => "Server configuration error: API key not loaded."
    ]);
    exit;
}

$payload = [
    "model" => $model,
    "max_tokens" => 300,
    "messages" => [
        [
            "role" => "user",
            "content" => "You are Mei, very understanding and therapeutic, but realistic.\n\nUser: $message"
        ]
    ]
];

$ch = curl_init("https://api.anthropic.com/v1/messages");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "x-api-key: $apiKey",
        "anthropic-version: 2023-06-01",
        "content-type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 15
]);

$result = curl_exec($ch);
$error  = curl_error($ch);
curl_close($ch);

if ($error) {
    echo json_encode(["response" => "AI_ERROR: $error"]);
    exit;
}

$response = json_decode($result, true);
$aiText = $response["content"][0]["text"] ?? "Mei is thinking quietly.";

echo json_encode(["response" => $aiText]);
