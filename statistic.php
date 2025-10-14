<?php
/*
objective => mencipta satu statistic calculator bernama statistics.php. 
Pengguna akan memasukkan nombor bersiri var 1 e.g. 43,67,89,23 dan 
memilih salah satu dari operasi mean, median, atau mode. 
Program akan mengira berdasarkan operasi yang dipilih


Handle post request
switch(operation)
Case 1: var1 mean var2
Case 2: var1 median var2
Case 3: var1 mode var2

Handle get request
action: new input var1,var2,operation
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numbers = explode(',', $_POST['var1']);
    $numbers = array_map('trim', $numbers);
    $numbers = array_filter($numbers, 'is_numeric');
    $numbers = array_values($numbers); // reindex

    $operation = $_POST['operation'] ?? '';

    if (empty($numbers)) {
        echo "Please enter valid numbers.";
    } else {
        switch ($operation) {
            case 'mean':
                $result = array_sum($numbers) / count($numbers);
                echo "Mean: " . number_format($result, 2);
                break;

            case 'median':
                sort($numbers);
                $count = count($numbers);
                $middle = floor(($count - 1) / 2);
                if ($count % 2) {
                    $result = $numbers[$middle];
                } else {
                    $result = ($numbers[$middle] + $numbers[$middle + 1]) / 2;
                }
                echo "Median: " . number_format($result, 2);
                break;

            case 'mode':
                $counts = array_count_values($numbers);
                arsort($counts);
                $max_count = reset($counts);
                $modes = array_keys($counts, $max_count);
                if (count($modes) === count($numbers)) {
                    echo "Mode: No mode (all values appear once)";
                } else {
                    echo "Mode: " . implode(', ', $modes);
                }
                break;

            default:
                echo "Invalid operation.";
        }
    }
} else {
    // Handle GET request – show input form
    echo '
    <form method="post">
        <label>Enter numbers (comma-separated):</label><br>
        <input type="text" name="var1" placeholder="e.g. 43,67,89,23" required><br><br>

        <label>Select operation:</label><br>
        <select name="operation" required>
            <option value="mean">Mean</option>
            <option value="median">Median</option>
            <option value="mode">Mode</option>
        </select><br><br>

        <button type="submit">Calculate</button>
    </form>
    ';
}
?>