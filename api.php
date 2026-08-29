<?php
// LAN Pulse Chat - Backend API (XAMPP / PHP)
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Database initialization
$dbDir = __DIR__ . '/data';
if (!file_exists($dbDir)) {
    mkdir($dbDir, 0777, true);
}
$dbPath = $dbDir . '/chat.db';

try {
    $db = new PDO("sqlite:" . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("PRAGMA journal_mode = WAL;");

    // Create tables if not exists
    $db->exec("CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        room TEXT NOT NULL,
        sender TEXT NOT NULL,
        session_id TEXT NOT NULL,
        avatar_color TEXT NOT NULL,
        message_type TEXT NOT NULL,
        text TEXT,
        file_url TEXT,
        file_name TEXT,
        file_size INTEGER,
        is_image INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );");

    $db->exec("CREATE TABLE IF NOT EXISTS active_users (
        session_id TEXT PRIMARY KEY,
        room TEXT NOT NULL,
        username TEXT NOT NULL,
        avatar_color TEXT NOT NULL,
        last_seen INTEGER NOT NULL
    );");

    $db->exec("CREATE TABLE IF NOT EXISTS typing_users (
        session_id TEXT PRIMARY KEY,
        room TEXT NOT NULL,
        username TEXT NOT NULL,
        updated_at INTEGER NOT NULL
    );");
} catch (Exception $e) {
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$now = time();

// Clean up stale users (inactive > 8s) & typing indicators (> 3s)
$db->exec("DELETE FROM active_users WHERE last_seen < " . ($now - 10));
$db->exec("DELETE FROM typing_users WHERE updated_at < " . ($now - 4));

// 1. JOIN ROOM
if ($action === 'join') {
    $username = trim($_POST['username'] ?? 'Anonymous');
    $room = trim($_POST['room'] ?? '');
    $avatarColor = $_POST['avatarColor'] ?? '#6366f1';
    $sessionId = $_POST['sessionId'] ?? bin2hex(random_bytes(16));

    if (empty($room)) {
        echo json_encode(["error" => "Room passcode required"]);
        exit;
    }

    // Register active user
    $stmt = $db->prepare("INSERT OR REPLACE INTO active_users (session_id, room, username, avatar_color, last_seen) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$sessionId, $room, $username, $avatarColor, $now]);

    // Insert system join message
    $stmt = $db->prepare("INSERT INTO messages (room, sender, session_id, avatar_color, message_type, text) VALUES (?, ?, ?, ?, 'system_join', ?)");
    $stmt->execute([$room, $username, $sessionId, $avatarColor, "$username joined the chat"]);

    // Fetch last 50 messages of this room
    $stmt = $db->prepare("SELECT * FROM messages WHERE room = ? ORDER BY id ASC LIMIT 50");
    $stmt->execute([$room]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch active users in room
    $stmt = $db->prepare("SELECT session_id, username, avatar_color FROM active_users WHERE room = ?");
    $stmt->execute([$room]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "sessionId" => $sessionId,
        "history" => $history,
        "users" => $users
    ]);
    exit;
}

// 2. SEND MESSAGE
if ($action === 'send_message') {
    $room = trim($_POST['room'] ?? '');
    $username = trim($_POST['username'] ?? 'Anonymous');
    $sessionId = $_POST['sessionId'] ?? '';
    $avatarColor = $_POST['avatarColor'] ?? '#6366f1';
    $text = trim($_POST['text'] ?? '');

    if (empty($room) || empty($text) || empty($sessionId)) {
        echo json_encode(["error" => "Missing fields"]);
        exit;
    }

    $stmt = $db->prepare("INSERT INTO messages (room, sender, session_id, avatar_color, message_type, text) VALUES (?, ?, ?, ?, 'chat', ?)");
    $stmt->execute([$room, $username, $sessionId, $avatarColor, $text]);

    // Heartbeat user
    $stmt = $db->prepare("UPDATE active_users SET last_seen = ? WHERE session_id = ?");
    $stmt->execute([$now, $sessionId]);

    echo json_encode(["status" => "sent", "id" => $db->lastInsertId()]);
    exit;
}

// 3. FILE UPLOAD & SHARE
if ($action === 'upload_file') {
    $room = trim($_POST['room'] ?? '');
    $username = trim($_POST['username'] ?? 'Anonymous');
    $sessionId = $_POST['sessionId'] ?? '';
    $avatarColor = $_POST['avatarColor'] ?? '#6366f1';

    if (empty($_FILES['file']) || empty($room)) {
        echo json_encode(["error" => "No file uploaded"]);
        exit;
    }

    $uploadDir = __DIR__ . '/uploads/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $file = $_FILES['file'];
    $fileName = basename($file['name']);
    $safeName = bin2hex(random_bytes(6)) . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $fileName);
    $targetPath = $uploadDir . $safeName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $fileUrl = 'uploads/' . $safeName;
        $fileSize = $file['size'];
        $isImage = @getimagesize($targetPath) ? 1 : 0;

        $stmt = $db->prepare("INSERT INTO messages (room, sender, session_id, avatar_color, message_type, file_url, file_name, file_size, is_image) VALUES (?, ?, ?, ?, 'file', ?, ?, ?, ?)");
        $stmt->execute([$room, $username, $sessionId, $avatarColor, $fileUrl, $fileName, $fileSize, $isImage]);

        echo json_encode(["status" => "uploaded", "fileUrl" => $fileUrl]);
    } else {
        echo json_encode(["error" => "Failed to save file"]);
    }
    exit;
}

// 4. SET TYPING STATUS
if ($action === 'set_typing') {
    $room = trim($_POST['room'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $sessionId = $_POST['sessionId'] ?? '';
    $isTyping = filter_var($_POST['isTyping'] ?? false, FILTER_VALIDATE_BOOLEAN);

    if ($isTyping) {
        $stmt = $db->prepare("INSERT OR REPLACE INTO typing_users (session_id, room, username, updated_at) VALUES (?, ?, ?, ?)");
        $stmt->execute([$sessionId, $room, $username, $now]);
    } else {
        $stmt = $db->prepare("DELETE FROM typing_users WHERE session_id = ?");
        $stmt->execute([$sessionId]);
    }

    echo json_encode(["status" => "ok"]);
    exit;
}

// 5. LONG-POLL (Real-time update stream)
if ($action === 'poll') {
    $room = trim($_GET['room'] ?? '');
    $sessionId = $_GET['sessionId'] ?? '';
    $lastId = intval($_GET['lastId'] ?? 0);

    if (empty($room)) {
        echo json_encode(["error" => "Room required"]);
        exit;
    }

    // Heartbeat user
    if (!empty($sessionId)) {
        $stmt = $db->prepare("UPDATE active_users SET last_seen = ? WHERE session_id = ?");
        $stmt->execute([$now, $sessionId]);
    }

    // Check for changes up to 10 seconds (wait cycle)
    $startTime = time();
    while (time() - $startTime < 10) {
        // Check new messages
        $stmt = $db->prepare("SELECT * FROM messages WHERE room = ? AND id > ? ORDER BY id ASC");
        $stmt->execute([$room, $lastId]);
        $newMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Check active users in room
        $stmt = $db->prepare("SELECT session_id, username, avatar_color FROM active_users WHERE room = ?");
        $stmt->execute([$room]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Check who is typing (excluding current user)
        $stmt = $db->prepare("SELECT username FROM typing_users WHERE room = ? AND session_id != ?");
        $stmt->execute([$room, $sessionId]);
        $typingUsers = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($newMessages) || time() - $startTime >= 9) {
            echo json_encode([
                "newMessages" => $newMessages,
                "users" => $users,
                "typingUsers" => $typingUsers
            ]);
            exit;
        }

        usleep(300000); // sleep 300ms before checking again
    }

    echo json_encode(["newMessages" => [], "users" => $users, "typingUsers" => []]);
    exit;
}

// 6. LEAVE ROOM
if ($action === 'leave') {
    $room = trim($_POST['room'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $sessionId = $_POST['sessionId'] ?? '';

    if (!empty($sessionId)) {
        $db->prepare("DELETE FROM active_users WHERE session_id = ?")->execute([$sessionId]);
        $db->prepare("DELETE FROM typing_users WHERE session_id = ?")->execute([$sessionId]);

        if (!empty($room) && !empty($username)) {
            $stmt = $db->prepare("INSERT INTO messages (room, sender, session_id, avatar_color, message_type, text) VALUES (?, ?, ?, '#94a3b8', 'system_leave', ?)");
            $stmt->execute([$room, $username, $sessionId, "$username left the chat"]);
        }
    }

    echo json_encode(["status" => "left"]);
    exit;
}

echo json_encode(["error" => "Invalid action"]);
