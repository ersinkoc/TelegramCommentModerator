<?php
$has_pending = $pending_count > 0;
$status_class = $is_configured ? 'active' : 'inactive';
$status_text = $is_configured ? 'Active' : 'Not Configured';
?>

<div class="tcm-card">
    <div class="tcm-status" style="margin-bottom: 15px;">
        <span class="tcm-status-indicator <?php echo esc_attr($status_class); ?>"></span>
        <strong>Status:</strong> <?php echo esc_html($status_text); ?>
    </div>

    <?php if (!$is_configured): ?>
        <p>
            Please visit the <a href="<?php echo esc_url(admin_url('options-general.php?page=tcm-settings')); ?>">settings page</a> to configure the plugin.
        </p>
    <?php else: ?>
        <div class="tcm-stats-grid">
            <div class="tcm-stat-card">
                <div class="tcm-stat-value"><?php echo esc_html($pending_count); ?></div>
                <div class="tcm-stat-label">Pending Notifications</div>
            </div>

            <div class="tcm-stat-card">
                <div class="tcm-stat-value"><?php echo esc_html($sent_today); ?></div>
                <div class="tcm-stat-label">Sent (Today)</div>
            </div>

            <div class="tcm-stat-card">
                <div class="tcm-stat-value"><?php echo esc_html($approved_today); ?></div>
                <div class="tcm-stat-label">Approved (Today)</div>
            </div>

            <div class="tcm-stat-card">
                <div class="tcm-stat-value"><?php echo esc_html($rejected_today); ?></div>
                <div class="tcm-stat-label">Rejected (Today)</div>
            </div>
        </div>

        <?php if ($has_pending): ?>
            <p style="color: #e67e22;">
                ⚠️ <?php echo esc_html($pending_count); ?> notifications waiting to be sent.
            </p>
        <?php else: ?>
            <p style="color: #00a32a;">
                ✅ No pending notifications.
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <div style="margin-top: 15px;">
        <a href="<?php echo esc_url(admin_url('options-general.php?page=tcm-settings')); ?>" class="button">Settings</a>
        <a href="<?php echo esc_url(admin_url('options-general.php?page=tcm-logs')); ?>" class="button">Logs</a>
    </div>
</div>
