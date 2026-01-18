<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Logger {
    private static $table_name;

    public static function log(
        int $comment_id,
        string $action,
        ?string $telegram_msg_id = null,
        ?string $telegram_chat_id = null,
        string $comment_type = 'comment',
        ?string $error_message = null,
        ?string $moderator_id = null
    ): bool {
        global $wpdb;
        self::$table_name = $wpdb->prefix . 'tcm_logs';

        $data = [
            'comment_id'       => $comment_id,
            'comment_type'     => $comment_type,
            'telegram_msg_id'  => $telegram_msg_id,
            'telegram_chat_id' => $telegram_chat_id,
            'moderator_id'     => $moderator_id,
            'action'           => $action,
            'error_message'    => $error_message,
            'created_at'       => current_time('mysql')
        ];

        $result = $wpdb->insert(self::$table_name, $data);

        if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            $log_message = sprintf(
                '[TCM] Action: %s | Comment: %d | Type: %s | Error: %s',
                $action,
                $comment_id,
                $comment_type,
                $error_message ?? 'none'
            );
            error_log($log_message);
        }

        return $result !== false;
    }

    public static function error(string $message, array $context = []): void {
        if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            error_log('[TCM Error] ' . $message . ' | Context: ' . json_encode($context));
        }
    }

    public static function get_logs(int $page = 1, int $per_page = 20, array $filters = []): array {
        global $wpdb;
        self::$table_name = $wpdb->prefix . 'tcm_logs';

        $where = ['1=1'];
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = 'action = %s';
            $params[] = $filters['action'];
        }

        if (!empty($filters['comment_id'])) {
            $where[] = 'comment_id = %d';
            $params[] = $filters['comment_id'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'created_at >= %s';
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'created_at <= %s';
            $params[] = $filters['date_to'];
        }

        $where_sql = implode(' AND ', $where);
        $offset = ($page - 1) * $per_page;

        $total = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM " . self::$table_name . " WHERE {$where_sql}",
                ...$params
            )
        );

        $items = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM " . self::$table_name . " WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d",
                ...array_merge($params, [$per_page, $offset])
            )
        );

        return [
            'items'      => $items,
            'total'      => (int) $total,
            'page'       => $page,
            'per_page'   => $per_page,
            'total_pages'=> ceil($total / $per_page)
        ];
    }

    public static function cleanup(): void {
        global $wpdb;
        self::$table_name = $wpdb->prefix . 'tcm_logs';

        $retention_days = (int) get_option('tcm_log_retention_days', 30);

        if ($retention_days <= 0) {
            return;
        }

        $wpdb->query($wpdb->prepare(
            "DELETE FROM " . self::$table_name . " WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $retention_days
        ));
    }

    public static function export_csv(array $filters = []): string {
        $logs = self::get_logs(1, 10000, $filters);

        $csv = "ID,Comment ID,Type,Telegram MSG ID,Chat ID,Moderator,Action,Error,Created At\n";

        foreach ($logs['items'] as $log) {
            $csv .= sprintf(
                "%d,%d,%s,%s,%s,%s,%s,%s,%s\n",
                $log->id,
                $log->comment_id,
                $log->comment_type,
                $log->telegram_msg_id ?? '',
                $log->telegram_chat_id ?? '',
                $log->moderator_id ?? '',
                $log->action,
                str_replace(',', ';', $log->error_message ?? ''),
                $log->created_at
            );
        }

        return $csv;
    }
}
