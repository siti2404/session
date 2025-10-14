<?php
// Online Shirt Booking System (Tempahan Baju) with Bootstrap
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tempahan Baju Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
        <h1 class="mb-4">Tempahan Baju Online</h1>

        <?php
        switch ($action) {
            case 'new':
                ?>
                <div class="card">
                    <div class="card-header">
                        <h2>New Shirt Booking</h2>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="action" value="insert">
                            <div class="mb-3">
                                <label for="patern" class="form-label">Pattern</label>
                                <input type="text" class="form-control" id="patern" name="patern" required>
                            </div>
                            <div class="mb-3">
                                <label for="size" class="form-label">Size</label>
                                <select class="form-select" id="size" name="size" required>
                                    <option value="">-- Select Size --</option>
                                    <option value="S">S</option>
                                    <option value="M">M</option>
                                    <option value="L">L</option>
                                    <option value="XL">XL</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="color" class="form-label">Color</label>
                                <input type="text" class="form-control" id="color" name="color" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Book Now</button>
                            <a href="?action=show" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
                <?php
                break;

            case 'edit':
                if ($id) {
                    $record = selectRecord($pdo, $id);
                    if ($record) {
                        ?>
                        <div class="card">
                            <div class="card-header">
                                <h2>Edit Booking #<?= $record['id'] ?></h2>
                            </div>
                            <div class="card-body">
                                <form method="post">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= $record['id'] ?>">
                                    <div class="mb-3">
                                        <label for="patern" class="form-label">Pattern</label>
                                        <input type="text" class="form-control" id="patern" name="patern" value="<?= htmlspecialchars($record['patern']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="size" class="form-label">Size</label>
                                        <select class="form-select" id="size" name="size" required>
                                            <option value="S"<?= $record['size'] == 'S' ? ' selected' : '' ?>>S</option>
                                            <option value="M"<?= $record['size'] == 'M' ? ' selected' : '' ?>>M</option>
                                            <option value="L"<?= $record['size'] == 'L' ? ' selected' : '' ?>>L</option>
                                            <option value="XL"<?= $record['size'] == 'XL' ? ' selected' : '' ?>>XL</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="color" class="form-label">Color</label>
                                        <input type="text" class="form-control" id="color" name="color" value="<?= htmlspecialchars($record['color']) ?>" required>
                                    </div>
                                    <button type="submit" class="btn btn-success">Update Booking</button>
                                    <a href="?action=show&id=<?= $record['id'] ?>" class="btn btn-secondary">Cancel</a>
                                </form>
                            </div>
                        </div>
                        <?php
                    }
                }
                break;

            case 'delete':
                if ($id) {
                    $record = selectRecord($pdo, $id);
                    if ($record) {
                        ?>
                        <div class="card">
                            <div class="card-header bg-danger text-white">
                                <h2>Confirm Deletion</h2>
                            </div>
                            <div class="card-body">
                                <p><strong>Are you sure you want to delete this booking?</strong></p>
                                <div class="alert alert-warning">
                                    <p><strong>Pattern:</strong> <?= htmlspecialchars($record['patern']) ?></p>
                                    <p><strong>Size:</strong> <?= htmlspecialchars($record['size']) ?></p>
                                    <p><strong>Color:</strong> <?= htmlspecialchars($record['color']) ?></p>
                                </div>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $record['id'] ?>">
                                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                </form>
                                <a href="?action=show" class="btn btn-secondary">Cancel</a>
                            </div>
                        </div>
                        <?php
                    }
                }
                break;

            case 'show':
            default:
                if ($id) {
                    // Show single booking
                    $record = selectRecord($pdo, $id);
                    if ($record) {
                        ?>
                        <div class="card">
                            <div class="card-header">
                                <h2>Booking Details #<?= $record['id'] ?></h2>
                            </div>
                            <div class="card-body">
                                <p><strong>Pattern:</strong> <?= htmlspecialchars($record['patern']) ?></p>
                                <p><strong>Size:</strong> <?= htmlspecialchars($record['size']) ?></p>
                                <p><strong>Color:</strong> <?= htmlspecialchars($record['color']) ?></p>
                                <p class="text-muted small">
                                    Created: <?= $record['created_at'] ?><br>
                                    Updated: <?= $record['updated_at'] ?>
                                </p>
                                <a href="?action=edit&id=<?= $record['id'] ?>" class="btn btn-warning">Edit</a>
                                <a href="?action=delete&id=<?= $record['id'] ?>" class="btn btn-danger">Delete</a>
                                <a href="?action=show" class="btn btn-secondary">Back to List</a>
                            </div>
                        </div>
                        <?php
                    } else {
                        echo '<div class="alert alert-warning">Booking not found.</div>';
                    }
                } else {
                    // Show all bookings
                    $records = selectRecord($pdo);
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2>Shirt Bookings</h2>
                        <a href="?action=new" class="btn btn-primary">+ New Booking</a>
                    </div>

                    <?php if ($records): ?>
                        <div class="row">
                            <?php foreach ($records as $record): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title">Booking #<?= $record['id'] ?></h5>
                                            <p class="card-text">
                                                <strong>Pattern:</strong> <?= htmlspecialchars($record['patern']) ?><br>
                                                <strong>Size:</strong> <?= htmlspecialchars($record['size']) ?><br>
                                                <strong>Color:</strong> <?= htmlspecialchars($record['color']) ?>
                                            </p>
                                            <small class="text-muted">Created: <?= $record['created_at'] ?></small>
                                        </div>
                                        <div class="card-footer">
                                            <a href="?action=show&id=<?= $record['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                                            <a href="?action=edit&id=<?= $record['id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
                                            <a href="?action=delete&id=<?= $record['id'] ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <p>No bookings yet.</p>
                            <a href="?action=new" class="btn btn-primary">Create your first booking</a>
                        </div>
                    <?php endif; ?>
                    <?php
                }
                break;
        }
        ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>