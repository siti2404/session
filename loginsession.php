<?php
/*
Let SUBJECT=user

objective=>to register, login, show, update and delete SUBJECT in database

Create SUBJECT table if not exists, with columns
id
username
password
email
created_at
updated_at

Function createTable()
Function insertRecord()
Function selectRecord()
Function updateRecord()
Function deleteRecord()
Function authUser()

Handle post request
switch(action)
Case insert: call insertRecord()
Case update: call updateRecord()
Case delete: call deleteRecord()

Handle get request
switch(action)
Case register: on submit send insert request, redirect to login
Case login: on submit  call authUser()
Case home: if not authUser, redirect to login 
Case show: if not authUser redirect to login, else call selectRecord(id)
if id, show record by id
Case edit: on submit send update request(id)
Case delete: on confirmed call deleteRecord(id)
*/

session_start();

// Database connection
$db = new PDO('sqlite:users.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// === FUNCTIONS ===
function createTable($db) {
    $db->exec("CREATE TABLE IF NOT EXISTS user (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        email TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
}

function insertRecord($db, $data) {
    $hash = password_hash($data['password'], PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO user (username, password, email) VALUES (?, ?, ?)");
    $stmt->execute([$data['username'], $hash, $data['email']]);
}

function selectRecord($db, $id = null) {
    if ($id) {
        $stmt = $db->prepare("SELECT id, username, email, created_at, updated_at FROM user WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    return $db->query("SELECT id, username, email, created_at FROM user ORDER BY id")->fetchAll();
}

function updateRecord($db, $data) {
    $fields = [];
    $params = [];
    if (!empty($data['password'])) {
        $fields[] = "password = ?";
        $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    if (!empty($data['username'])) {
        $fields[] = "username = ?";
        $params[] = $data['username'];
    }
    if (!empty($data['email'])) {
        $fields[] = "email = ?";
        $params[] = $data['email'];
    }
    $fields[] = "updated_at = CURRENT_TIMESTAMP";
    $params[] = $data['id'];

    $sql = "UPDATE user SET " . implode(', ', $fields) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
}

function deleteRecord($db, $id) {
    $db->prepare("DELETE FROM user WHERE id = ?")->execute([$id]);
}

function authUser($db, $username, $password) {
    $stmt = $db->prepare("SELECT id, username, password FROM user WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        return true;
    }
    return false;
}

// Create table
createTable($db);

// === HANDLE POST REQUESTS ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    switch ($action) {
        case 'insert':
            insertRecord($db, $_POST);
            header('Location: ?action=login');
            exit;
        case 'update':
            updateRecord($db, $_POST);
            header('Location: ?action=show&id=' . $_POST['id']);
            exit;
        case 'delete':
            deleteRecord($db, $_POST['id']);
            session_destroy();
            header('Location: ?action=login');
            exit;
    }
}

// === AUTH CHECK FOR PROTECTED PAGES ===
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ?action=login');
        exit;
    }
}

// === HANDLE GET REQUESTS ===
$action = $_GET['action'] ?? 'home';
$id = $_GET['id'] ?? null;

switch ($action) {
    case 'register':
        echo '<h2>Daftar Pengguna</h2>
              <form method="post">
                <input type="hidden" name="action" value="insert">
                Username: <input type="text" name="username" required><br><br>
                Email: <input type="email" name="email" required><br><br>
                Password: <input type="password" name="password" required><br><br>
                <button type="submit">Daftar</button>
                <a href="?action=login">Sudah ada akaun?</a>
              </form>';
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (authUser($db, $_POST['username'], $_POST['password'])) {
                //print_r($_SERVER);die;
                header('Location: shopingwithsession.php');
                exit;
            } else {
                echo "<p style='color:red'>Login gagal!</p>";
            }
        }
        echo '<h2>Login</h2>
              <form method="post">
                Username: <input type="text" name="username" required><br><br>
                Password: <input type="password" name="password" required><br><br>
                <button type="submit">Login</button>
                <a href="?action=register">Daftar</a>
              </form>';
        break;

    case 'home':
        requireAuth();
        $user = selectRecord($db, $_SESSION['user_id']);
        echo "<h2>Selamat Datang, " . htmlspecialchars($user['username']) . "!</h2>";
        echo "<p>Email: " . htmlspecialchars($user['email']) . "</p>";
        echo "<p>ID: {$user['id']} | Daftar: {$user['created_at']}</p>";
        echo "<a href='?action=show'>Lihat Profil</a> | ";
        echo "<a href='?action=logout'>Logout</a>";
        break;

    case 'logout':
        session_destroy();
        header('Location: ?action=login');
        exit;

    case 'show':
        requireAuth();
        if ($id) {
            // Show specific user (only allow self-view for simplicity)
            if ($id != $_SESSION['user_id']) {
                die('Akses ditolak.');
            }
            $user = selectRecord($db, $id);
            if ($user) {
                echo "<h2>Profil Saya</h2>";
                echo "<p><strong>Username:</strong> " . htmlspecialchars($user['username']) . "</p>";
                echo "<p><strong>Email:</strong> " . htmlspecialchars($user['email']) . "</p>";
                echo "<p><strong>Daftar:</strong> {$user['created_at']}</p>";
                echo "<p><strong>Kemaskini:</strong> {$user['updated_at']}</p>";
                echo "<a href='?action=edit&id={$user['id']}'>Edit</a> | ";
                echo "<a href='?action=home'>Home</a>";
            }
        } else {
            // Show only current user (not all users for security)
            header('Location: ?action=show&id=' . $_SESSION['user_id']);
            exit;
        }
        break;

    case 'edit':
        requireAuth();
        if ($id != $_SESSION['user_id']) die('Akses ditolak.');
        $user = selectRecord($db, $id);
        echo '<h2>Kemaskini Profil</h2>
              <form method="post">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="' . $user['id'] . '">
                Username: <input type="text" name="username" value="' . htmlspecialchars($user['username']) . '" required><br><br>
                Email: <input type="email" name="email" value="' . htmlspecialchars($user['email']) . '" required><br><br>
                Password (biarkan kosong jika tidak tukar): <input type="password" name="password"><br><br>
                <button type="submit">Simpan</button>
                <a href="?action=show&id=' . $user['id'] . '">Batal</a>
              </form>';
        break;

    case 'delete':
        requireAuth();
        if ($id != $_SESSION['user_id']) die('Akses ditolak.');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            deleteRecord($db, $id);
            session_destroy();
            header('Location: ?action=login');
            exit;
        }
        echo '<h2>Padam Akaun?</h2>
              <p>Anda akan kehilangan semua data!</p>
              <form method="post">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="' . $id . '">
                <button type="submit" style="background:red;color:white;">Ya, Padam Akaun</button>
                <a href="?action=show&id=' . $id . '">Batal</a>
              </form>';
        break;

    default:
        header('Location: ?action=home');
        exit;
}
?>