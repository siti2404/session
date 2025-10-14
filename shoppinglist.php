<?php
/*
Let SUBJECT=shopping

objective=>to store, retrieve, show, update and delete SUBJECT in database

Create SUBJECT table if not exists, with columns
id
product
quantity
price
total

Handle post request
switch(action)
Case insert: 
Case update:

Handle get request
switch(action)
Case new
Case show
if no id then show all records, else show record by id
Case edit
Case delete
*/
// Connect to SQLite database
$pdo = new PDO('sqlite:shopping.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create table if not exists
$pdo->exec("CREATE TABLE IF NOT EXISTS shopping (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product TEXT NOT NULL,
    quantity INTEGER NOT NULL,
    price REAL NOT NULL,
    total REAL NOT NULL
)");

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product = $_POST['product'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $total = $quantity * $price;

    switch ($action) {
        case 'insert':
            $stmt = $pdo->prepare("INSERT INTO shopping (product, quantity, price, total) VALUES (?, ?, ?, ?)");
            $stmt->execute([$product, $quantity, $price, $total]);
            header('Location: ?action=show');
            exit;

        case 'update':
            $id = (int)$_POST['id'];
            $stmt = $pdo->prepare("UPDATE shopping SET product = ?, quantity = ?, price = ?, total = ? WHERE id = ?");
            $stmt->execute([$product, $quantity, $price, $total, $id]);
            header('Location: ?action=show&id=' . $id);
            exit;
    }
}

// Handle GET requests
$action = $_GET['action'] ?? 'show';
$id = $_GET['id'] ?? null;

switch ($action) {
    case 'new':
        echo '
        <form method="post">
            <input type="hidden" name="action" value="insert">
            Product: <input type="text" name="product" required><br>
            Quantity: <input type="number" name="quantity" min="1" value="1" required><br>
            Price: <input type="number" step="0.01" name="price" min="0" required><br>
            <button type="submit">Add Item</button>
        </form>';
        break;

    case 'edit':
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM shopping WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch();
            if ($item) {
                echo '
                <form method="post">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="' . $item['id'] . '">
                    Product: <input type="text" name="product" value="' . htmlspecialchars($item['product']) . '" required><br>
                    Quantity: <input type="number" name="quantity" min="1" value="' . $item['quantity'] . '" required><br>
                    Price: <input type="number" step="0.01" name="price" min="0" value="' . $item['price'] . '" required><br>
                    <button type="submit">Update Item</button>
                </form>';
            }
        }
        break;

    case 'delete':
        if ($id) {
            $pdo->prepare("DELETE FROM shopping WHERE id = ?")->execute([$id]);
            header('Location: ?action=show');
            exit;
        }
        break;

    case 'show':
    default:
        if ($id) {
            // Show single item
            $stmt = $pdo->prepare("SELECT * FROM shopping WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch();
            if ($item) {
                echo "<h2>Item #{$item['id']}</h2>";
                echo "<p><strong>Product:</strong> " . htmlspecialchars($item['product']) . "</p>";
                echo "<p><strong>Quantity:</strong> {$item['quantity']}</p>";
                echo "<p><strong>Price:</strong> $" . number_format($item['price'], 2) . "</p>";
                echo "<p><strong>Total:</strong> $" . number_format($item['total'], 2) . "</p>";
                echo "<a href='?action=edit&id={$item['id']}'>Edit</a> | ";
                echo "<a href='?action=delete&id={$item['id']}' onclick='return confirm(\"Delete this item?\")'>Delete</a> | ";
                echo "<a href='?action=show'>Back to list</a>";
            } else {
                echo "Item not found.";
            }
        } else {
            // Show all items
            $items = $pdo->query("SELECT * FROM shopping ORDER BY id DESC")->fetchAll();
            echo "<h2>Shopping List</h2>";
            echo "<a href='?action=new'>+ Add New Item</a><hr>";

            if ($items) {
                echo "<table border='1' cellpadding='8'>";
                echo "<tr><th>ID</th><th>Product</th><th>Qty</th><th>Price</th><th>Total</th><th>Actions</th></tr>";
                $grand_total = 0;
                foreach ($items as $item) {
                    $grand_total += $item['total'];
                    echo "<tr>";
                    echo "<td>{$item['id']}</td>";
                    echo "<td>" . htmlspecialchars($item['product']) . "</td>";
                    echo "<td>{$item['quantity']}</td>";
                    echo "<td>$" . number_format($item['price'], 2) . "</td>";
                    echo "<td>$" . number_format($item['total'], 2) . "</td>";
                    echo "<td>
                            <a href='?action=show&id={$item['id']}'>View</a> |
                            <a href='?action=edit&id={$item['id']}'>Edit</a> |
                            <a href='?action=delete&id={$item['id']}' onclick='return confirm(\"Delete?\")'>Delete</a>
                          </td>";
                    echo "</tr>";
                }
                echo "<tr><td colspan='4'><strong>Grand Total:</strong></td><td><strong>$" . number_format($grand_total, 2) . "</strong></td><td></td></tr>";
                echo "</table>";
            } else {
                echo "<p>No items in shopping list.</p>";
            }
        }
        break;
}
?>

