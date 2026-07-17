<!DOCTYPE html>
<html>
<head>
    <title>Payment Test</title>
</head>
<body>
    <h3>Payment Methods Test</h3>

    <?php if(!empty($payment_methods)): ?>
        <ul>
            <?php foreach($payment_methods as $method): ?>
                <li>
                    <strong><?php echo escape_output($method->name); ?></strong>
                    <?php if(!empty($method->account_number)): ?>
                        - Account Number: <?php echo escape_output($method->account_number); ?>
                    <?php endif; ?>
                    <?php if(!empty($method->mpesa_paybill)): ?>
                        - Mpesa Paybill: <?php echo escape_output($method->mpesa_paybill); ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No payment methods found.</p>
    <?php endif; ?>
</body>
</html>
