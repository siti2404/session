<?php
/*
objective => to calculate 2 input values (var1,var2) based on 4 operations (add, deduct, multiply, divide), 
if operation=divide, process only if var2>0

Handle post request
switch(operation)
Case 1: var1 add var2
Case 2: var1 deduct var2
Case 3: var1 multiply var2
Case 4: var1 divide var2 only if var2>0

Handle get request
action: new input var1,var2,operation
*/

if ($_POST['action'] ?? '' === 'process') {
    $var1 = (float)($_POST['var1'] ?? 0);
    $var2 = (float)($_POST['var2'] ?? 0);
    $op = (int)($_POST['operation'] ?? 0);
    $result = null;
    $error = '';

    switch ($op) {
        case 1:
            $result = $var1 + $var2;
            break;
        case 2:
            $result = $var1 - $var2;
            break;
        case 3:
            $result = $var1 * $var2;
            break;
        case 4:
            if ($var2 > 0) {
                $result = $var1 / $var2;
            } else {
                $error = 'Error: Cannot divide by zero or negative number.';
            }
            break;
        default:
            $error = 'Invalid operation.';
    }

    if ($error) {
        echo $error;
    } else {
        echo "Result: " . number_format($result, 2);
    }
} else {
    echo '
    <form method="post">
        Var1: <input type="number" name="var1" step="any" required><br><br>
        Var2: <input type="number" name="var2" step="any" required><br><br>
        Operation:
        <select name="operation" required>
            <option value="1">Add (+)</option>
            <option value="2">Deduct (-)</option>
            <option value="3">Multiply (×)</option>
            <option value="4">Divide (÷)</option>
        </select><br><br>
        <input type="hidden" name="action" value="process">
        <button type="submit">Calculate</button>
    </form>';
}
?>