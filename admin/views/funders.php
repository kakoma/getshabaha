<div class="wrap">
    <h1>Funders</h1>
    
    <div style="background: #fff; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <h2>Add New Funder</h2>
        <form method="post">
            <?php wp_nonce_field('sbh_add_funder'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="funder_name">Funder Name</label></th>
                    <td><input type="text" name="funder_name" id="funder_name" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="wallet_address">Interledger Wallet Address</label></th>
                    <td>
                        <input type="text" name="wallet_address" id="wallet_address" class="regular-text" required 
                               placeholder="$ilp.rafiki.money/funder or https://ilp.rafiki.money/funder">
                        <p class="description">Payment pointer or wallet address for funding payouts</p>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <input type="submit" name="sbh_add_funder" class="button button-primary" value="Add Funder">
            </p>
        </form>
    </div>
    
    <h2>Existing Funders</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Funder Name</th>
                <th>Wallet Address</th>
                <th>Total Funded</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($funders): ?>
                <?php foreach ($funders as $funder): ?>
                    <tr>
                        <td><?php echo $funder->id; ?></td>
                        <td><?php echo esc_html($funder->funder_name); ?></td>
                        <td><code><?php echo esc_html($funder->wallet_address); ?></code></td>
                        <td>$<?php echo number_format($funder->total_funded, 2); ?></td>
                        <td><?php echo date('Y-m-d H:i', strtotime($funder->created_at)); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No funders yet. Add your first funder above!</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>