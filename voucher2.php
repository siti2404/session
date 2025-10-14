<?php
/*
objective => pasaraya menawarkan diskaun, jika jumlah belian melebihi RM100,
pembeli akan mendapat voucher bernilai RM25

formula => final_price = paid_price - discount_price
E.g. paid RM150, get RM25

handle post request
action: process

handle get request
action: new input, e.g. RM150
*/

// Initialize variables
$paid_price = '';
$final_price = '';
$discount_price = 0;
$eligible = false;

// Handle POST request (form submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process') {
    $paid_price = isset($_POST['paid_price']) ? floatval($_POST['paid_price']) : 0;

    // Check eligibility and calculate discount
    if ($paid_price > 100) {
        $discount_price = 25;
        $eligible = true;
    } else {
        $discount_price = 0;
        $eligible = false;
    }

    // Calculate final price
    $final_price = $paid_price - $discount_price;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pasaraya Discount Calculator</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h2 class="mb-0">Pasaraya Discount Calculator</h2>
                    </div>
                    <div class="card-body">
                        <p class="text-muted text-center">
                            Jika jumlah belian melebihi <strong>RM100</strong>, anda akan mendapat diskaun <strong>RM25</strong>!
                        </p>

                        <form method="post" action="">
                            <input type="hidden" name="action" value="process">

                            <div class="mb-3">
                                <label for="paid_price" class="form-label">Jumlah Belian (RM)</label>
                                <input 
                                    type="number" 
                                    class="form-control" 
                                    id="paid_price" 
                                    name="paid_price" 
                                    step="0.01" 
                                    min="0"
                                    value="<?php echo htmlspecialchars($paid_price !== '' ? number_format($paid_price, 2, '.', '') : ''); ?>" 
                                    required>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">Kira Harga Akhir</button>
                            </div>
                        </form>

                        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                            <hr class="my-4">
                            <h5 class="text-center">Hasil Pengiraan</h5>

                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>Jumlah Asal:</span>
                                    <span>RM<?php echo number_format($paid_price, 2); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>Discount:</span>
                                    <span>RM<?php echo number_format($discount_price, 2); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between bg-light fw-bold">
                                    <span>Harga Akhir:</span>
                                    <span>RM<?php echo number_format($final_price, 2); ?></span>
                                </li>
                            </ul>

                            <?php if ($eligible): ?>
                                <div class="alert alert-success mt-3 mb-0">
                                    ✅ <strong>Tahniah!</strong> Anda layak mendapat diskaun RM25.
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning mt-3 mb-0">
                                    ℹ️ Belanja lebih daripada <strong>RM100</strong> untuk mendapat diskaun RM25!
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS (optional, not needed for this example but included for completeness) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>