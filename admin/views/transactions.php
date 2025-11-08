<div class="wrap">
    <h1>Transactions</h1>
    
    <div style="background: #fff; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Points Converted</th>
                    <th>Amount Paid</th>
                    <th>Status</th>
                    <th>Interledger TX</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactions): ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td><?php echo $tx->id; ?></td>
                            <td>
                                <strong><?php echo esc_html($tx->display_name); ?></strong><br>
                                <small><?php echo esc_html($tx->user_email); ?></small>
                            </td>
                            <td><?php echo esc_html($tx->course_name ?? 'N/A'); ?></td>
                            <td><?php echo number_format($tx->points_converted); ?> points</td>
                            <td>
                                <strong>$<?php echo number_format($tx->amount_paid, 2); ?></strong>
                                <small><?php echo $tx->currency; ?></small>
                            </td>
                            <td>
                                <?php
                                $status_colors = [
                                    'completed' => '#28a745',
                                    'pending' => '#ffc107',
                                    'pending_auth' => '#17a2b8',
                                    'failed' => '#dc3545'
                                ];
                                $color = $status_colors[$tx->status] ?? '#6c757d';
                                ?>
                                <span style="display: inline-block; padding: 4px 8px; background: <?php echo $color; ?>; color: white; border-radius: 3px; font-size: 11px;">
                                    <?php echo ucwords(str_replace('_', ' ', $tx->status)); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($tx->interledger_tx_id): ?>
                                    <code style="font-size: 10px;"><?php echo substr($tx->interledger_tx_id, 0, 20); ?>...</code>
                                <?php else: ?>
                                    <span style="color: #999;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo date('Y-m-d H:i', strtotime($tx->created_at)); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px;">
                            No transactions yet. Students will appear here once they start converting points!
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <?php if ($transactions): ?>
            <div style="margin-top: 20px; padding: 15px; background: #f0f0f1; border-radius: 5px;">
                <h3 style="margin-top: 0;">Transaction Summary</h3>
                <?php
                $total = 0;
                $completed = 0;
                foreach ($transactions as $tx) {
                    $total += $tx->amount_paid;
                    if ($tx->status === 'completed') {
                        $completed += $tx->amount_paid;
                    }
                }
                ?>
                <p><strong>Total Transaction Value:</strong> $<?php echo number_format($total, 2); ?></p>
                <p><strong>Completed Payments:</strong> $<?php echo number_format($completed, 2); ?></p>
                <p><strong>Success Rate:</strong> <?php echo $total > 0 ? round(($completed / $total) * 100, 1) : 0; ?>%</p>
            </div>
        <?php endif; ?>
    </div>
</div>