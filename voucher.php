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
<html>
<head>
    <title>Pasaraya Discount Calculator</title>
</head>
<body>
    <h2>Pasaraya Discount Calculator</h2>
    <p>Jika jumlah belian melebihi RM100, anda akan mendapat diskaun RM25!</p>

    <form method="post" action="">
        <input type="hidden" name="action" value="process">

        <label for="paid_price">Jumlah Belian (RM):</label><br>
        <input type="number" id="paid_price" name="paid_price" step="0.01" 
               value="<?php echo htmlspecialchars($paid_price); ?>" required><br><br>

        <input type="submit" value="Kira Harga Akhir">
    </form>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        <h3>Hasil Pengiraan:</h3>
        <p>Jumlah Asal: RM<?php echo number_format($paid_price, 2); ?></p>
        <p>Discount: RM<?php echo number_format($discount_price, 2); ?></p>
        <p><strong>Harga Akhir: RM<?php echo number_format($final_price, 2); ?></strong></p>

        <?php if ($eligible): ?>
            <p style="color: green;">✅ Tahniah! Anda layak mendapat diskaun RM25.</p>
        <?php else: ?>
            <p style="color: orange;">ℹ️ Belanja lebih daripada RM100 untuk mendapat diskaun RM25!</p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>