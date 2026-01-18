<?php

if (!defined('ABSPATH')) {
    exit;
}

class TCM_Integrations {
    public function detect_comment_type(WP_Comment $comment): string {
        $post = get_post($comment->comment_post_ID);

        if (!$post) {
            return 'comment';
        }

        if ($post->post_type === 'product' && class_exists('WooCommerce')) {
            return 'woocommerce_review';
        }

        if (function_exists('bp_is_active') && $post->post_type === 'bp_activity') {
            return 'buddypress_activity';
        }

        if (function_exists('buddypress') && $post->post_type === 'forum') {
            return 'buddyboss_forum';
        }

        return 'comment';
    }

    public function get_message_extras(WP_Comment $comment, string $comment_type): string {
        $extras = '';

        if (class_exists('Akismet')) {
            $akismet_result = get_comment_meta($comment->comment_ID, 'akismet_result', true);
            if ($akismet_result) {
                $is_spam = $akismet_result === 'true';
                $extras .= $is_spam
                    ? "⚠️ <b>Akismet:</b> Potential SPAM\n"
                    : "✅ <b>Akismet:</b> Clean\n";
            }

            $akismet_pro_tip = get_comment_meta($comment->comment_ID, 'akismet_pro_tip', true);
            if ($akismet_pro_tip) {
                $extras .= "📊 <b>Spam Score:</b> {$akismet_pro_tip}\n";
            }
        }

        if ($comment_type === 'woocommerce_review') {
            $product = wc_get_product($comment->comment_post_ID);
            if ($product) {
                $rating = get_comment_meta($comment->comment_ID, 'rating', true);
                $stars = str_repeat('⭐', (int) $rating);
                $price = $product->get_price_html();

                $extras .= "🛒 <b>Product:</b> {$product->get_name()}\n";
                $extras .= "💰 <b>Price:</b> " . wp_strip_all_tags($price) . "\n";
                if ($rating) {
                    $extras .= "⭐ <b>Rating:</b> {$stars} ({$rating}/5)\n";
                }
            }
        }

        if ($comment_type === 'buddypress_activity' && function_exists('bp_activity_get')) {
            $activity = bp_activity_get(['in' => $comment->comment_post_ID]);
            if (!empty($activity['activities'])) {
                $act = $activity['activities'][0];
                $extras .= "👥 <b>BuddyPress Activity:</b> {$act->type}\n";
            }
        }

        return apply_filters('tcm_message_extras', $extras, $comment, $comment_type);
    }
}
