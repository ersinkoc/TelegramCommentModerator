<div class="wrap tcm-settings-page">
    <h1>TCM Logs</h1>

    <div class="tcm-filters">
        <form class="tcm-filter-form">
            <div class="form-group">
                <label for="filter_action">Action:</label>
                <select id="filter_action" name="action">
                    <option value="">All</option>
                    <option value="sent" <?php selected($filters['action'] ?? '', 'sent'); ?>>Sent</option>
                    <option value="queued" <?php selected($filters['action'] ?? '', 'queued'); ?>>Queued</option>
                    <option value="approved" <?php selected($filters['action'] ?? '', 'approved'); ?>>Approved</option>
                    <option value="rejected" <?php selected($filters['action'] ?? '', 'rejected'); ?>>Rejected</option>
                    <option value="spam" <?php selected($filters['action'] ?? '', 'spam'); ?>>Spam</option>
                    <option value="error" <?php selected($filters['action'] ?? '', 'error'); ?>>Error</option>
                </select>
            </div>

            <div class="form-group">
                <label for="filter_comment_id">Comment ID:</label>
                <input type="number" id="filter_comment_id" name="comment_id" value="<?php echo esc_attr($filters['comment_id'] ?? ''); ?>" />
            </div>

            <div class="form-group">
                <label for="filter_date_from">Start Date:</label>
                <input type="date" id="filter_date_from" name="date_from" value="<?php echo esc_attr($filters['date_from'] ?? ''); ?>" />
            </div>

            <div class="form-group">
                <label for="filter_date_to">End Date:</label>
                <input type="date" id="filter_date_to" name="date_to" value="<?php echo esc_attr($filters['date_to'] ?? ''); ?>" />
            </div>

            <button type="submit" class="button">Filter</button>
            <a href="<?php echo esc_url(admin_url('options-general.php?page=tcm-logs')); ?>" class="button">Clear</a>
        </form>
    </div>

    <table class="tcm-logs-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Comment ID</th>
                <th>Type</th>
                <th>Action</th>
                <th>Moderator</th>
                <th>Chat ID</th>
                <th>Error</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($logs['items'])): ?>
                <?php foreach ($logs['items'] as $log): ?>
                    <tr>
                        <td><?php echo esc_html($log->id); ?></td>
                        <td><?php echo esc_html($log->comment_id); ?></td>
                        <td><?php echo esc_html($log->comment_type); ?></td>
                        <td><span class="badge badge-<?php echo esc_attr($log->action); ?>"><?php echo esc_html($log->action); ?></span></td>
                        <td><?php echo $log->moderator_id ? esc_html($log->moderator_id) : '-'; ?></td>
                        <td><?php echo $log->telegram_chat_id ? esc_html($log->telegram_chat_id) : '-'; ?></td>
                        <td><?php echo $log->error_message ? esc_html($log->error_message) : '-'; ?></td>
                        <td><?php echo esc_html($log->created_at); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">No records found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($logs['total_pages'] > 1): ?>
        <div class="tcm-pagination">
            <?php
            echo paginate_links([
                'base' => add_query_arg('paged', '%#%'),
                'format' => '',
                'prev_text' => '&laquo;',
                'next_text' => '&raquo;',
                'total' => $logs['total_pages'],
                'current' => $logs['page']
            ]);
            ?>
        </div>
    <?php endif; ?>

    <div class="tcm-filters" style="margin-top: 20px;">
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <input type="hidden" name="action" value="tcm_export_logs" />
            <?php wp_nonce_field('tcm_export_logs'); ?>

            <h3>Export Logs</h3>
            <div class="form-group">
                <label>Action:</label>
                <select name="action_filter">
                    <option value="">All</option>
                    <option value="sent">Sent</option>
                    <option value="queued">Queued</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="spam">Spam</option>
                    <option value="error">Error</option>
                </select>
            </div>

            <div class="form-group">
                <label>Start Date:</label>
                <input type="date" name="date_from" />
            </div>

            <div class="form-group">
                <label>End Date:</label>
                <input type="date" name="date_to" />
            </div>

            <button type="submit" class="button">Download as CSV</button>
        </form>
    </div>
</div>
