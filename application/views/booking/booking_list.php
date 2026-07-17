<div class="table-responsive">
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th>Booking ID</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Date & Time</th>
                <th>Services</th>
                <th>Total Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $booking): ?>
            <tr>
                <td>#<?php echo $booking->id; ?></td>
                <td>
                    <strong><?php echo escape_output($booking->customer_name); ?></strong>
                    <?php if (!empty($booking->customer_email)): ?>
                    <br><small><?php echo escape_output($booking->customer_email); ?></small>
                    <?php endif; ?>
                </td>
                <td><?php echo escape_output($booking->customer_phone); ?></td>
                <td>
                    <?php echo date('M j, Y', strtotime($booking->start_date)); ?>
                    <br><small><?php echo date('h:i A', strtotime($booking->start_date)); ?></small>
                </td>
                <td>
                    <?php 
                    $items = json_decode($booking->booking_items, true);
                    if (is_array($items)) {
                        foreach ($items as $item) {
                            echo '<div class="service-item">';
                            echo escape_output($item['name']) . ' (' . $item['quantity'] . ' × ₦' . number_format($item['price'], 2) . ')';
                            echo '</div>';
                        }
                    }
                    ?>
                </td>
                <td>₦<?php echo number_format($booking->total_amount, 2); ?></td>
                <td>
                    <span class="badge bg-<?php 
                        switch($booking->status) {
                            case 'Completed': echo 'success'; break;
                            case 'Cancelled': echo 'danger'; break;
                            case 'Waiting': echo 'warning'; break;
                            default: echo 'primary';
                        }
                    ?>">
                        <?php echo $booking->status; ?>
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-info view-booking" data-id="<?php echo $booking->id; ?>">
                        <i class="fa fa-eye"></i> View
                    </button>
                    <button class="btn btn-sm btn-warning edit-booking" data-id="<?php echo $booking->id; ?>">
                        <i class="fa fa-edit"></i> Edit
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>