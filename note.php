<?php
/*
Let SUBJECT=note

objective=>to store, retrieve, show, update and delete SUBJECT in database

Create SUBJECT table if not exists, with columns
id
note
created_at
updated_at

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

// Database setup
$db = new SQLite3('notes.db');
$db->exec("
    CREATE TABLE IF NOT EXISTS note (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        note TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'insert':
            $note = $_POST['note'] ?? '';
            if ($note) {
                $stmt = $db->prepare("INSERT INTO note (note) VALUES (:note)");
                $stmt->bindValue(':note', $note, SQLITE3_TEXT);
                $stmt->execute();
            }
            header('Location: ?action=show');
            exit;

        case 'update':
            $id = intval($_POST['id']);
            $note = $_POST['note'] ?? '';
            if ($id && $note) {
                $stmt = $db->prepare("UPDATE note SET note = :note, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
                $stmt->bindValue(':note', $note, SQLITE3_TEXT);
                $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
                $stmt->execute();
            }
            header('Location: ?action=show');
            exit;
    }
}

// Handle GET requests
$action = $_GET['action'] ?? 'show';
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

switch ($action) {
    case 'new':
        ?>
        <form method="post">
            <input type="hidden" name="action" value="insert">
            Note: <textarea name="note" required></textarea><br>
            <button type="submit">Save</button>
            <a href="?action=show">Cancel</a>
        </form>
        <?php
        break;

    case 'edit':
        if ($id) {
            $stmt = $db->prepare("SELECT * FROM note WHERE id = :id");
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $result = $stmt->execute();
            $row = $result->fetchArray(SQLITE3_ASSOC);
            if ($row) {
                ?>
                <form method="post">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    Note: <textarea name="note" required><?= htmlspecialchars($row['note']) ?></textarea><br>
                    <button type="submit">Update</button>
                    <a href="?action=show">Cancel</a>
                </form>
                <?php
            } else {
                echo "Note not found.";
            }
        }
        break;

    case 'delete':
        if ($id) {
            $stmt = $db->prepare("DELETE FROM note WHERE id = :id");
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $stmt->execute();
        }
        header('Location: ?action=show');
        exit;

    case 'show':
    default:
        if ($id) {
            // Show single note
            $stmt = $db->prepare("SELECT * FROM note WHERE id = :id");
            $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
            $result = $stmt->execute();
            $row = $result->fetchArray(SQLITE3_ASSOC);
            if ($row) {
                echo "<h3>Note #{$row['id']}</h3>";
                echo "<p>" . htmlspecialchars($row['note']) . "</p>";
                echo "<p>Created: {$row['created_at']} | Updated: {$row['updated_at']}</p>";
                echo "<a href='?action=edit&id={$row['id']}'>Edit</a> | ";
                echo "<a href='?action=delete&id={$row['id']}' onclick='return confirm(\"Delete?\")'>Delete</a> | ";
                echo "<a href='?action=show'>Back to list</a>";
            } else {
                echo "Note not found.";
            }
        } else {
            // Show all notes
            $result = $db->query("SELECT * FROM note ORDER BY id DESC");
            echo "<h2>All Notes</h2>";
            echo "<a href='?action=new'>+ New Note</a><hr>";

            while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
                echo "<div style='border:1px solid #ccc; padding:10px; margin:5px 0;'>";
                echo "<strong>#{$row['id']}</strong>: " . htmlspecialchars(substr($row['note'], 0, 50)) . (strlen($row['note']) > 50 ? '...' : '');
                echo " <a href='?action=show&id={$row['id']}'>View</a> | ";
                echo "<a href='?action=edit&id={$row['id']}'>Edit</a> | ";
                echo "<a href='?action=delete&id={$row['id']}' onclick='return confirm(\"Delete?\")'>Delete</a>";
                echo "</div>";
            }
        }
        break;
}
?>
