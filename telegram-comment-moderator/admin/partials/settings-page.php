<div class="wrap tcm-settings-page">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <form action="options.php" method="post">
        <?php settings_fields('tcm_settings'); ?>
        <?php do_settings_sections('tcm_settings'); ?>
        <?php submit_button('Save Settings'); ?>
    </form>
</div>
