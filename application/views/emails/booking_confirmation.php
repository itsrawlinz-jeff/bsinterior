<body style="font-family: Arial, sans-serif; background:#f5f7fa; padding:20px;">
  <table align="center" cellpadding="0" cellspacing="0" width="600" style="background:#ffffff; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.1);">
    <tr>
      <td align="center" style="background:#6c5ce7; color:#ffffff; padding:20px; border-radius:8px 8px 0 0;">
        <h1 style="margin:0; font-size:24px;">Booking Confirmed!</h1>
        <p style="margin:5px 0 0;">Thank you for choosing the best Interior Design Company</p>
      </td>
    </tr>
    <tr>
      <td style="padding:30px;">
        <p style="font-size:16px; color:#444;">Dear <?= $customer_name ?>,</p>
        <p style="margin-bottom:20px;">Your booking has been successfully confirmed.</p>
        
        <table cellpadding="5" cellspacing="0" width="100%" style="background:#f9f9f9; border-left:5px solid #6c5ce7; border-radius:6px;">
          <tr><td><strong>Booking ID:</strong> #<?= $booking_id ?></td></tr>
          <tr><td><strong>Date:</strong> <?= $booking_date ?></td></tr>
          <tr><td><strong>Time:</strong> <?= $booking_time ?></td></tr>
          <tr><td><strong>Total Amount:</strong> <?= $total_amount ?></td></tr>
          <tr><td><strong>Deposit Paid:</strong> <?= $deposit_amount ?></td></tr>
          <tr><td><strong>Payment Status:</strong> <span style="background:#e7f6e9; color:#2e7d32; padding:4px 8px; border-radius:4px;"><?= $payment_status ?></span></td></tr>
        </table>

        <p style="margin-top:20px;">We look forward to providing you with an exceptional experience. Please arrive 10 minutes before your scheduled time.</p>

    

        <p style="margin-top:30px; font-style:italic; color:#6c5ce7; text-align:center;">Best regards,<br>Bs Interior Design</p>
      </td>
    </tr>
  </table>
</body>
