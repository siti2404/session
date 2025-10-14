<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'process') {
    $numbers = explode(',', $_POST['numbers']);
    $numbers = array_map('trim', $numbers);
    $numbers = array_filter($numbers, 'is_numeric');

    if (!empty($numbers)) {
        $mean = array_sum($numbers) / count($numbers);
        echo "Mean value: " . number_format($mean, 2);
    } else {
        echo "Please enter valid numbers separated by commas.";
    }
} else {
    // Handle GET request - show input form
    echo '
    <form method="post">
        <input type="hidden" name="action" value="process">
        <label for="numbers">Enter numbers (comma-separated):</label>
        <input type="text" name="numbers" id="numbers" placeholder="e.g. 43,67,89,23" required>
        <button type="submit">Calculate Mean</button>
    </form>
    ';
}
?>