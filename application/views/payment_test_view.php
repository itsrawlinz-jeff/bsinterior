<!DOCTYPE html>
<html>
<head>
    <title>Payment Info Test</title>
</head>
<body>
    <h2>Payment Details Test</h2>

    <?php if(!empty($payment_info)): ?>
        <pre><?php print_r($payment_info); ?></pre>
    <?php else: ?>
        <p>No payment info found!</p>
    <?php endif; ?>
</body>
</html>
