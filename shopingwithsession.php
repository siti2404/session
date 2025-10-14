<?php
/*
Shopping Page with Session Control
- Redirects to user.php?action=login if not logged in
- Uses same session and database as user system
*/

session_start();

// Check authentication
//echo '<pre>1';print_r($_SESSION);die;
if (!isset($_SESSION['user_id'])) {
    header('Location: loginsession.php?action=login');
    exit;
}

// Connect to same database as user system
$db = new PDO('sqlite:users.db'); // assumes user.php uses 'users.db'
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create shopping table if not exists
$db->exec("CREATE TABLE IF NOT EXISTS shopping (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    item TEXT NOT NULL,
    quantity INTEGER DEFAULT 1,
    price REAL DEFAULT 0.0,
    user_id INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// === Handle POST ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = $_SESSION['user_id'];

    switch ($action) {
        case 'add':
            $stmt = $db->prepare("INSERT INTO shopping (item, quantity, price, user_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_POST['item'], $_POST['quantity'], $_POST['price'], $user_id]);
            break;
        case 'delete':
            $stmt = $db->prepare("DELETE FROM shopping WHERE id = ? AND user_id = ?");
            $stmt->execute([$_POST['id'], $user_id]);
            break;
    }
    header('Location: shopingwithsession.php');
    exit;
}

// === Show user's shopping list ===
$user_id = $_SESSION['user_id'];
$items = $db->prepare("SELECT * FROM shopping WHERE user_id = ? ORDER BY id DESC");
$items->execute([$user_id]);
$items = $items->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Senarai Beli-Belah Saya</title>
</head>
<body>
    <h2>Senarai Beli-Belah - <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></h2>

    <!-- Add new item form -->
    <form method="post">
        <input type="hidden" name="action" value="add">
        Item: <input type="text" name="item" required>
        Kuantiti: <input type="number" name="quantity" value="1" min="1">
        Harga (RM): <input type="number" step="0.01" name="price" value="0.00">
        <button type="submit">Tambah</button>
    </form>
    <hr>

    <!-- Shopping list -->
    <?php if ($items): ?>
        <table border="1" cellpadding="6">
            <tr><th>Item</th><th>Kuantiti</th><th>Harga (RM)</th><th>Tindakan</th></tr>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['item']); ?></td>
                <td><?php echo $item['quantity']; ?></td>
                <td>RM <?php echo number_format($item['price'], 2); ?></td>
                <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                        <button type="submit" onclick="return confirm('Padam?')">Padam</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>Senarai beli-belah anda kosong.</p>
    <?php endif; ?>

    <br>
    <a href="loginsession.php?action=logout">Logout</a>
</body>
</html>