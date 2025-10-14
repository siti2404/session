<?php
/*
Let SUBJECT=tempah

objective= aplikasi tempahan baju secara online and 
to store, retrieve, show, update and delete SUBJECT in database

Create SUBJECT table if not exists, with columns
id
patern
size
color
created_at
updated_at

function createTable()
function insertRecord()
function selectRecord()
function updateRecord()
function deleteRecord()

Handle post request
switch(action)
Case insert: call insertRecord()
Case update: call updateRecord()
Case delete: call deleteRecord()

Handle get request
switch(action)
Case new : on submit send insert request
Case show : 
if no id then show all records, else show record by id
Case edit : on submit send update request
Case delete : on confirmed and on submit send delete request
*/
// Online Shirt Booking System (Tempahan Baju)
$pdo = new PDO('sqlite:tempah.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// --- Database Functions ---
function createTable($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tempah (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patern TEXT NOT NULL,
        size TEXT NOT NULL,
        color TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
}

function insertRecord($pdo, $patern, $size, $color) {
    $stmt = $pdo->prepare("INSERT INTO tempah (patern, size, color) VALUES (?, ?, ?)");
    $stmt->execute([$patern, $size, $color]);
}

function selectRecord($pdo, $id = null) {
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM tempah WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } else {
        return $pdo->query("SELECT * FROM tempah ORDER BY created_at DESC")->fetchAll();
    }
}

function updateRecord($pdo, $id, $patern, $size, $color) {
    $stmt = $pdo->prepare("UPDATE tempah SET patern = ?, size = ?, color = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$patern, $size, $color, $id]);
}

function deleteRecord($pdo, $id) {
    $pdo->prepare("DELETE FROM tempah WHERE id = ?")->execute([$id]);
}

// Create table
createTable($pdo);

// --- Handle POST Requests ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'insert':
            insertRecord($pdo, $_POST['patern'], $_POST['size'], $_POST['color']);
            header('Location: ?action=show');
            exit;

        case 'update':
            updateRecord($pdo, $_POST['id'], $_POST['patern'], $_POST['size'], $_POST['color']);
            header('Location: ?action=show&id=' . $_POST['id']);
            exit;

        case 'delete':
            deleteRecord($pdo, $_POST['id']);
            header('Location: ?action=show');
            exit;
    }
}

// --- Handle GET Requests ---
$action = $_GET['action'] ?? 'show';
$id = $_GET['id'] ?? null;

switch ($action) {
    case 'new':
        echo '
        <h2>New Shirt Booking</h2>
        <form method="post">
            <input type="hidden" name="action" value="insert">
            Pattern: <input type="text" name="patern" required><br><br>
            Size: 
            <select name="size" required>
                <option value="">-- Select --</option>
                <option value="S">S</option>
                <option value="M">M</option>
                <option value="L">L</option>
                <option value="XL">XL</option>
            </select><br><br>
            Color: <input type="text" name="color" required><br><br>
            <button type="submit">Book Now</button>
        </form>';
        break;

    case 'edit':
        if ($id) {
            $record = selectRecord($pdo, $id);
            if ($record) {
                echo '
                <h2>Edit Booking</h2>
                <form method="post">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="' . $record['id'] . '">
                    Pattern: <input type="text" name="patern" value="' . htmlspecialchars($record['patern']) . '" required><br><br>
                    Size: 
                    <select name="size" required>
                        <option value="S"' . ($record['size'] == 'S' ? ' selected' : '') . '>S</option>
                        <option value="M"' . ($record['size'] == 'M' ? ' selected' : '') . '>M</option>
                        <option value="L"' . ($record['size'] == 'L' ? ' selected' : '') . '>L</option>
                        <option value="XL"' . ($record['size'] == 'XL' ? ' selected' : '') . '>XL</option>
                    </select><br><br>
                    Color: <input type="text" name="color" value="' . htmlspecialchars($record['color']) . '" required><br><br>
                    <button type="submit">Update Booking</button>
                </form>';
            }
        }
        break;

    case 'delete':
        if ($id) {
            $record = selectRecord($pdo, $id);
            if ($record) {
                echo '<h2>Confirm Deletion</h2>
                      <p><strong>Pattern:</strong> ' . htmlspecialchars($record['patern']) . '<br>
                         <strong>Size:</strong> ' . htmlspecialchars($record['size']) . '<br>
                         <strong>Color:</strong> ' . htmlspecialchars($record['color']) . '</p>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="' . $record['id'] . '">
                        <button type="submit" style="background:red;color:white;">Delete Booking</button>
                      </form>
                      <a href="?action=show">Cancel</a>';
            }
        }
        break;

    case 'show':
    default:
        if ($id) {
            // Show single booking
            $record = selectRecord($pdo, $id);
            if ($record) {
                echo "<h2>Booking Details #{$record['id']}</h2>";
                echo "<p><strong>Pattern:</strong> " . htmlspecialchars($record['patern']) . "</p>";
                echo "<p><strong>Size:</strong> " . htmlspecialchars($record['size']) . "</p>";
                echo "<p><strong>Color:</strong> " . htmlspecialchars($record['color']) . "</p>";
                echo "<p><small>Created: {$record['created_at']} | Updated: {$record['updated_at']}</small></p>";
                echo "<a href='?action=edit&id={$record['id']}'>Edit</a> | ";
                echo "<a href='?action=delete&id={$record['id']}'>Delete</a> | ";
                echo "<a href='?action=show'>Back to List</a>";
            } else {
                echo "Booking not found.";
            }
        } else {
            // Show all bookings
            $records = selectRecord($pdo);
            echo "<h2>Shirt Bookings</h2>";
            echo "<a href='?action=new'>+ New Booking</a><hr>";
            if ($records) {
                foreach ($records as $record) {
                    echo "<div style='border:1px solid #ccc; padding:10px; margin:8px 0;'>";
                    echo "<strong>#{$record['id']}</strong> | ";
                    echo "Pattern: " . htmlspecialchars($record['patern']) . " | ";
                    echo "Size: " . htmlspecialchars($record['size']) . " | ";
                    echo "Color: " . htmlspecialchars($record['color']);
                    echo "<br><small>Created: {$record['created_at']}</small><br>";
                    echo "<a href='?action=show&id={$record['id']}'>View</a> | ";
                    echo "<a href='?action=edit&id={$record['id']}'>Edit</a> | ";
                    echo "<a href='?action=delete&id={$record['id']}'>Delete</a>";
                    echo "</div>";
                }
            } else {
                echo "<p>No bookings yet.</p>";
            }
        }
        break;
}
?>