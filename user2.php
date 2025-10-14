<?php
session_start();

// Database connection
$pdo = new PDO('sqlite:users.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Functions
function createTable($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS user (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        email TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
}

function insertRecord($pdo, $username, $password, $email) {
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO user (username, password, email) VALUES (?, ?, ?)");
    return $stmt->execute([$username, $hashed, $email]);
}

function selectRecord($pdo, $id = null) {
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    $stmt = $pdo->query("SELECT * FROM user");
    return $stmt->fetchAll();
}

function updateRecord($pdo, $id, $username, $email) {
    $stmt = $pdo->prepare("UPDATE user SET username=?, email=?, updated_at=CURRENT_TIMESTAMP WHERE id=?");
    return $stmt->execute([$username, $email, $id]);
}

function deleteRecord($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM user WHERE id = ?");
    return $stmt->execute([$id]);
}

function authUser($pdo, $username, $password) {
    $stmt = $pdo->prepare("SELECT id, password FROM user WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        return true;
    }
    return false;
}

// Create table
createTable($pdo);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'insert':
            insertRecord($pdo, $_POST['username'], $_POST['password'], $_POST['email']);
            header('Location: ?action=login');
            exit;

        case 'update':
            updateRecord($pdo, $_POST['id'], $_POST['username'], $_POST['email']);
            header('Location: ?action=show&id=' . $_POST['id']);
            exit;

        case 'delete':
            deleteRecord($pdo, $_POST['id']);
            header('Location: ?action=home');
            exit;
    }
}

// Authentication check function
function requireAuth() {
    if (empty($_SESSION['user_id'])) {
        header('Location: ?action=login');
        exit;
    }
}

// Handle GET requests
$action = $_GET['action'] ?? 'home';

switch ($action) {
    case 'register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            insertRecord($pdo, $_POST['username'], $_POST['password'], $_POST['email']);
            header('Location: ?action=login');
            exit;
        }
        ?>
        <h2>Register</h2>
        <form method="post">
            <input type="hidden" name="action" value="insert">
            Username: <input type="text" name="username" required><br>
            Password: <input type="password" name="password" required><br>
            Email: <input type="email" name="email" required><br>
            <button type="submit">Register</button>
        </form>
        <a href="?action=login">Login</a>
        <?php
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (authUser($pdo, $_POST['username'], $_POST['password'])) {
                header('Location: ?action=home');
                exit;
            } else {
                echo "Invalid credentials<br>";
            }
        }
        ?>
        <h2>Login</h2>
        <form method="post">
            Username: <input type="text" name="username" required><br>
            Password: <input type="password" name="password" required><br>
            <button type="submit">Login</button>
        </form>
        <a href="?action=register">Register</a>
        <?php
        break;

    case 'home':
        requireAuth();
        $users = selectRecord($pdo);
        ?>
        <h2>Users</h2>
        <a href="?action=register">Register New</a> | 
        <a href="?action=logout">Logout</a>
        <table border="1">
            <tr><th>ID</th><th>Username</th><th>Email</th><th>Actions</th></tr>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?= htmlspecialchars($user['id']) ?></td>
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td>
                    <a href="?action=show&id=<?= $user['id'] ?>">View</a>
                    <a href="?action=edit&id=<?= $user['id'] ?>">Edit</a>
                    <a href="?action=delete&id=<?= $user['id'] ?>" 
                       onclick="return confirm('Delete?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php
        break;

    case 'show':
        requireAuth();
        $id = $_GET['id'] ?? $_SESSION['user_id'];
        $user = selectRecord($pdo, $id);
        if ($user):
            ?>
            <h2>User Profile</h2>
            <p>ID: <?= htmlspecialchars($user['id']) ?></p>
            <p>Username: <?= htmlspecialchars($user['username']) ?></p>
            <p>Email: <?= htmlspecialchars($user['email']) ?></p>
            <p>Created: <?= htmlspecialchars($user['created_at']) ?></p>
            <p>Updated: <?= htmlspecialchars($user['updated_at']) ?></p>
            <a href="?action=home">Back</a>
            <?php
        else:
            echo "User not found";
        endif;
        break;

    case 'edit':
        requireAuth();
        $id = $_GET['id'] ?? $_SESSION['user_id'];
        $user = selectRecord($pdo, $id);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            updateRecord($pdo, $_POST['id'], $_POST['username'], $_POST['email']);
            header('Location: ?action=show&id=' . $_POST['id']);
            exit;
        }
        if ($user):
            ?>
            <h2>Edit User</h2>
            <form method="post">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= $user['id'] ?>">
                Username: <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required><br>
                Email: <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required><br>
                <button type="submit">Update</button>
                <a href="?action=show&id=<?= $user['id'] ?>">Cancel</a>
            </form>
            <?php
        else:
            echo "User not found";
        endif;
        break;

    case 'delete':
        requireAuth();
        $id = $_GET['id'] ?? null;
        if ($id) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                deleteRecord($pdo, $_POST['id']);
                header('Location: ?action=home');
                exit;
            }
            ?>
            <h2>Confirm Delete</h2>
            <p>Are you sure you want to delete this user?</p>
            <form method="post">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
                <button type="submit">Yes, Delete</button>
                <a href="?action=home">Cancel</a>
            </form>
            <?php
        }
        break;

    case 'logout':
        session_destroy();
        header('Location: ?action=login');
        exit;

    default:
        header('Location: ?action=login');
  exit;
}
?>