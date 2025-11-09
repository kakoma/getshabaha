<div class="wrap">
    <h1>Funding Pools</h1>
    
    <div style="background: #fff; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <h2>Create New Funding Pool</h2>
        <form method="post" id="sbh-pool-form">
            <?php wp_nonce_field('sbh_create_pool'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="funder_id">Funder</label></th>
                    <td>
                        <select name="funder_id" id="funder_id" required>
                            <option value="">Select a funder</option>
                            <?php foreach ($funders as $funder): ?>
                                <option value="<?php echo $funder->id; ?>">
                                    <?php echo esc_html($funder->funder_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="course_id">Course</label></th>
                    <td>
                        <select name="course_id" id="course_id" required>
                            <option value="">Select a course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course->ID; ?>">
                                    <?php echo esc_html($course->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="points_to_currency_rate">Conversion Rate</label></th>
                    <td>
                        <input type="number" step="0.0001" name="points_to_currency_rate" id="points_to_currency_rate" 
                               value="0.01" required style="width: 100px;">
                        <span>USD per point</span>
                        <p class="description">Example: 0.01 means 100 points = $1 USD</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="total_pool_amount">Total Pool Amount</label></th>
                    <td>
                        <span>$</span>
                        <input type="number" step="0.01" name="total_pool_amount" id="total_pool_amount" 
                               required style="width: 150px;" placeholder="1000.00">
                        <p class="description">Total amount available for student payouts</p>
                    </td>
                </tr>
            </table>
            
            <h3>Milestones</h3>
            <p class="description">Define when students can cash out their points</p>
            
            <div id="milestones-container">
                <div class="milestone-row" style="margin-bottom: 15px; padding: 15px; background: #f9f9f9; border-radius: 5px;">
                    <label>Points Required: 
                        <input type="number" name="milestones[0][points]" value="500" required style="width: 100px;">
                    </label>
                    <label style="margin-left: 20px;">Description: 
                        <input type="text" name="milestones[0][description]" value="First Milestone - $5" 
                               required style="width: 300px;">
                    </label>
                </div>
                <div class="milestone-row" style="margin-bottom: 15px; padding: 15px; background: #f9f9f9; border-radius: 5px;">
                    <label>Points Required: 
                        <input type="number" name="milestones[1][points]" value="1500" required style="width: 100px;">
                    </label>
                    <label style="margin-left: 20px;">Description: 
                        <input type="text" name="milestones[1][description]" value="Second Milestone - $15" 
                               required style="width: 300px;">
                    </label>
                </div>
                <div class="milestone-row" style="margin-bottom: 15px; padding: 15px; background: #f9f9f9; border-radius: 5px;">
                    <label>Points Required: 
                        <input type="number" name="milestones[2][points]" value="3000" required style="width: 100px;">
                    </label>
                    <label style="margin-left: 20px;">Description: 
                        <input type="text" name="milestones[2][description]" value="Advanced Milestone - $30" 
                               required style="width: 300px;">
                    </label>
                </div>
            </div>
            
            <p class="submit">
                <input type="submit" name="sbh_create_pool" class="button button-primary" value="Create Funding Pool">
            </p>
        </form>
    </div>
    <h2>Existing Funding Pools</h2>
<table class="wp-list-table widefat fixed striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Funder</th>
            <th>Course</th>
            <th>Conversion Rate</th>
            <th>Total Amount</th>
            <th>Remaining</th>
            <th>Status</th>
            <th>Actions</th>
            <th>Created</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($pools): ?>
            <?php foreach ($pools as $pool): ?>
                <tr>
                    <td><?php echo $pool->id; ?></td>
                    <td><?php echo esc_html($pool->funder_name); ?></td>
                    <td><?php echo esc_html($pool->course_name); ?></td>
                    <td>$<?php echo number_format($pool->points_to_currency_rate, 4); ?> / point</td>
                    <td>$<?php echo number_format($pool->total_pool_amount, 2); ?></td>
                    <td>
                        $<?php echo number_format($pool->remaining_amount, 2); ?>
                        <small>(<?php echo round(($pool->remaining_amount / $pool->total_pool_amount) * 100); ?>%)</small>
                    </td>
                    <td>
                        <?php if ($pool->status === 'pending_auth'): ?>
                            <span style="background: #ffc107; color: #000; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 500;">
                                ⏳ Pending Authorization
                            </span>
                        <?php elseif ($pool->status === 'active'): ?>
                            <span style="background: #28a745; color: #fff; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 500;">
                                ✓ Active
                            </span>
                        <?php else: ?>
                            <span style="background: #6c757d; color: #fff; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 500;">
                                <?php echo ucfirst($pool->status); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($pool->status === 'pending_auth'): ?>
                            <a href="<?php echo admin_url('admin.php?page=shabaha-pools&authorize_pool=' . $pool->id); ?>" 
                               class="button button-primary button-small"
                               style="background: #2271b1;">
                                🔐 Authorize Now
                            </a>
                        <?php elseif ($pool->status === 'active'): ?>
                            <span style="color: #28a745; font-size: 12px;">✓ Authorized</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('Y-m-d', strtotime($pool->created_at)); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="9" style="text-align: center; padding: 40px;">
                    No funding pools yet. Create your first pool above!
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>