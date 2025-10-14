<?php
/*
objective => this program calculate final price for petrol
formula => final_price = paid_price * conversion_factor
E.g. paid RM50, get RM65

handle post request
action: process

handle get request
action: new input, e.g. RM50
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'process') {
    $paid = floatval($_POST['paid']);
    $factor = floatval($_POST['factor']);
    $final = $paid * $factor;
    echo "Paid RM" . number_format($paid, 2) . ", get RM" . number_format($final, 2);
} else {
    echo '
    <form method="post">
        Paid (RM): <input type="number" name="paid" step="0.01" value="50" required><br>
        Conversion factor: <input type="number" name="factor" step="0.01" value="1.3" required><br>
        <input type="hidden" name="action" value="process">
        <button type="submit">Calculate</button>
    </form>';
}
?>