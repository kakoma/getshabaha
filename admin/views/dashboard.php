<div class="wrap">
    <h1>Shabaha Dashboard</h1>
    
    <div class="sbh-stats" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin: 20px 0;">
        <div class="sbh-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px; color: #666; font-size: 14px;">Total Paid Out</h3>
            <p style="margin: 0; font-size: 32px; font-weight: bold; color: #2271b1;">
                $<?php echo number_format($total_paid ?? 0, 2); ?>
            </p>
        </div>
        
        <div class="sbh-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px; color: #666; font-size: 14px;">Total Transactions</h3>
            <p style="margin: 0; font-size: 32px; font-weight: bold; color: #2271b1;">
                <?php echo number_format($total_transactions ?? 0); ?>
            </p>
        </div>
        
        <div class="sbh-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px; color: #666; font-size: 14px;">Students Paid</h3>
            <p style="margin: 0; font-size: 32px; font-weight: bold; color: #2271b1;">
                <?php echo number_format($total_students ?? 0); ?>
            </p>
        </div>
        
        <div class="sbh-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px; color: #666; font-size: 14px;">Active Pools</h3>
            <p style="margin: 0; font-size: 32px; font-weight: bold; color: #2271b1;">
                <?php echo number_format($active_pools ?? 0); ?>
            </p>
        </div>
    </div>
    
    <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-top: 20px;">
        <h2>Quick Start Guide</h2>
        <ol>
            <li><strong>Add a Funder</strong> - Go to Funders page and add funder details with Interledger wallet</li>
            <li><strong>Create Funding Pool</strong> - Set conversion rates and fund a course</li>
            <li><strong>Students Learn</strong> - They earn Shabaha Points automatically</li>
            <li><strong>Automatic Payouts</strong> - Students get paid when they hit milestones!</li>
        </ol>
    </div>
</div>