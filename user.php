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
$db = new SQLite3('users2.db');

// Functions
function createTable($db) {
    $db->exec("
        CREATE TABLE IF NOT EXISTS user (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            email TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
}

function insertRecord($db, $username, $password, $email) {
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO user (username, password, email) VALUES (:username, :password, :email)");
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $stmt->bindValue(':password', $hashed, SQLITE3_TEXT);
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    return $stmt->execute();
}

function selectRecord($db, $id = null) {
    if ($id) {
        $stmt = $db->prepare("SELECT id, username, email, created_at, updated_at FROM user WHERE id = :id");
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        return $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    }
    $stmt = $db->prepare("SELECT id, username, email, created_at FROM user");
    return $stmt->execute();
}

function updateRecord($db, $id, $username, $email) {
    $stmt = $db->prepare("UPDATE user SET username = :username, email = :email, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    return $stmt->execute();
}

function deleteRecord($db, $id) {
    $stmt = $db->prepare("DELETE FROM user WHERE id = :id");
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    return $stmt->execute();
}

function authUser($db, $username, $password) {
    $stmt = $db->prepare("SELECT id, password FROM user WHERE username = :username");
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $result = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    if ($result && password_verify($password, $result['password'])) {
        $_SESSION['user_id'] = $result['id'];
        return true;
    }
    return false;
}

// Initialize database
createTable($db);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'insert':
            insertRecord($db, $_POST['username'], $_POST['password'], $_POST['email']);
            header('Location: ?action=login');
            exit;

        case 'update':
            if (isset($_SESSION['user_id'])) {
                updateRecord($db, $_POST['id'], $_POST['username'], $_POST['email']);
            }
            header('Location: ?action=show&id=' . $_POST['id']);
            exit;

        case 'delete':
            if (isset($_SESSION['user_id'])) {
                deleteRecord($db, $_POST['id']);
            }
            header('Location: ?action=home');
            exit;
    }
}

// Handle GET requests
$action = $_GET['action'] ?? 'home';
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

// Authentication check for protected pages
$protected = ['home', 'show', 'edit', 'delete'];
if (in_array($action, $protected) && !isset($_SESSION['user_id'])) {
    header('Location: ?action=login');
    exit;
}

switch ($action) {
    case 'register':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            ?>
            <form method="post">
                <input type="hidden" name="action" value="insert">
                Username: <input type="text" name="username" required><br>
                Password: <input type="password" name="password" required><br>
                Email: <input type="email" name="email" required><br>
                <button type="submit">Register</button>
            </form>
            <?php
        }
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (authUser($db, $_POST['username'], $_POST['password'])) {
                header('Location: ?action=home');
                exit;
            } else {
                echo "Invalid credentials.<br>";
            }
        }
        ?>
        <form method="post">
            Username: <input type="text" name="username" required><br>
            Password: <input type="password" name="password" required><br>
            <button type="submit">Login</button>
        </form>
        <p><a href="?action=register">Register</a></p>
        <?php
        break;

    case 'home':
        echo "<h2>Dashboard</h2>";
        echo "<p>Welcome! <a href='?action=show'>View Profile</a> | <a href='?action=logout'>Logout</a></p>";
        break;

    case 'show':
        if ($id) {
            $user = selectRecord($db, $id);
            if ($user) {
                echo "<h3>Profile</h3>";
                echo "Username: " . htmlspecialchars($user['username']) . "<br>";
                echo "Email: " . htmlspecialchars($user['email']) . "<br>";
                echo "Created: " . $user['created_at'] . "<br>";
                if (isset($user['updated_at'])) echo "Updated: " . $user['updated_at'] . "<br>";
                echo "<a href='?action=edit&id={$user['id']}'>Edit</a> | ";
                echo "<a href='?action=home'>Back</a>";
            }
        } else {
            // Show current user profile
            $user = selectRecord($db, $_SESSION['user_id']);
            if ($user) {
                echo "<h3>My Profile</h3>";
                echo "Username: " . htmlspecialchars($user['username']) . "<br>";
                echo "Email: " . htmlspecialchars($user['email']) . "<br>";
                echo "Created: " . $user['created_at'] . "<br>";
                if (isset($user['updated_at'])) echo "Updated: " . $user['updated_at'] . "<br>";
                echo "<a href='?action=edit&id={$user['id']}'>Edit</a> | ";
                echo "<a href='?action=home'>Back</a>";
            }
        }
        break;

    case 'edit':
        if ($id) {
            $user = selectRecord($db, $id);
            if ($user) {
                ?>
                <form method="post">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                    Username: <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required><br>
                    Email: <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required><br>
                    <button type="submit">Update</button>
                    <a href="?action=show&id=<?= $user['id'] ?>">Cancel</a>
                </form>
                <?php
            }
        }
        break;

    case 'delete':
        if ($id) {
            ?>
            <p>Are you sure you want to delete this account?</p>
            <form method="post">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $id ?>">
                <button type="submit">Yes, Delete</button>
                <a href="?action=show&id=<?= $id ?>">Cancel</a>
            </form>
            <?php
        }
        break;

    case 'logout':
        session_destroy();
        header('Location: ?action=login');
        exit;

    default:
        header('Location: ?action=home');
        exit;
}
?>