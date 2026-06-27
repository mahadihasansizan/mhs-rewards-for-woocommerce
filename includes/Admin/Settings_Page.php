<?php
namespace MHS\Rewards\Admin;

use MHS\Rewards\Rewards\Calculator;
use MHS\Rewards\Rewards\Points_Manager;
use MHS\Rewards\Rewards\Tier_Manager;
use MHS\Rewards\Settings;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Settings_Page {
    /**
     * Settings instance.
     *
     * @var Settings
     */
    protected $settings;

    /**
     * Calculator.
     *
     * @var Calculator
     */
    protected $calculator;

    /**
     * Points manager.
     *
     * @var Points_Manager
     */
    protected $points_manager;

    /**
     * Tier manager.
     *
     * @var Tier_Manager
     */
    protected $tier_manager;

    /**
     * Menu slug.
     *
     * @var string
     */
    protected $menu_slug = 'mhs-rewards';

    /**
     * Constructor.
     *
     * @param Settings       $settings Settings object.
     * @param Calculator     $calculator Calculator.
     * @param Points_Manager $points_manager Points manager.
     * @param Tier_Manager   $tier_manager Tier manager.
     */
    public function __construct( Settings $settings, Calculator $calculator, Points_Manager $points_manager, Tier_Manager $tier_manager ) {
        $this->settings       = $settings;
        $this->calculator     = $calculator;
        $this->points_manager = $points_manager;
        $this->tier_manager   = $tier_manager;
    }

    /**
     * Register hooks.
     *
     * @return void
     */
    public function hooks() {
        add_action( 'admin_menu', array( $this, 'register_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_init', array( $this, 'handle_customer_update' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'show_user_profile', array( $this, 'render_user_profile_fields' ) );
        add_action( 'edit_user_profile', array( $this, 'render_user_profile_fields' ) );
        add_action( 'personal_options_update', array( $this, 'save_user_profile_fields' ) );
        add_action( 'edit_user_profile_update', array( $this, 'save_user_profile_fields' ) );
    }

    /**
     * Register admin menu.
     *
     * @return void
     */
    public function register_menu() {
        add_menu_page(
            __( 'MHS Rewards', 'mhs-rewards-for-woocommerce' ),
            __( 'MHS Rewards', 'mhs-rewards-for-woocommerce' ),
            'manage_woocommerce',
            $this->menu_slug,
            array( $this, 'render_page' ),
            'dashicons-awards',
            56
        );

        add_submenu_page(
            $this->menu_slug,
            __( 'Rewards Settings', 'mhs-rewards-for-woocommerce' ),
            __( 'Settings', 'mhs-rewards-for-woocommerce' ),
            'manage_woocommerce',
            $this->menu_slug,
            array( $this, 'render_page' )
        );

        add_submenu_page(
            $this->menu_slug,
            __( 'Reward Customers', 'mhs-rewards-for-woocommerce' ),
            __( 'Customers', 'mhs-rewards-for-woocommerce' ),
            'manage_woocommerce',
            'mhs-rewards-customers',
            array( $this, 'render_page' )
        );

        add_submenu_page(
            $this->menu_slug,
            __( 'Rewards Guide', 'mhs-rewards-for-woocommerce' ),
            __( 'Guide', 'mhs-rewards-for-woocommerce' ),
            'manage_woocommerce',
            'mhs-rewards-guide',
            array( $this, 'render_page' )
        );
    }

    /**
     * Register the plugin option.
     *
     * @return void
     */
    public function register_settings() {
        register_setting(
            'mhs_rewards_settings_group',
            Settings::OPTION_KEY,
            array(
                'type'              => 'array',
                'sanitize_callback' => array( Settings::class, 'normalize' ),
                'default'           => Settings::defaults(),
            )
        );
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook_suffix Current admin hook.
     * @return void
     */
    public function enqueue_assets( $hook_suffix ) {
        if ( false === strpos( $hook_suffix, 'mhs-rewards' ) ) {
            return;
        }

        wp_enqueue_style(
            'mhs-rewards-admin',
            MHS_REWARDS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            MHS_REWARDS_VERSION
        );

        wp_enqueue_script(
            'mhs-rewards-admin',
            MHS_REWARDS_PLUGIN_URL . 'assets/js/admin.js',
            array(),
            MHS_REWARDS_VERSION,
            true
        );
    }

    /**
     * Handle customer balance/profile updates.
     *
     * @return void
     */
    public function handle_customer_update() {
        if ( empty( $_POST['mhs_rewards_customer_action'] ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to manage rewards.', 'mhs-rewards-for-woocommerce' ) );
        }

        check_admin_referer( 'mhs_rewards_update_customer' );

        $user_id = isset( $_POST['mhs_rewards_customer_user_id'] ) ? absint( wp_unslash( $_POST['mhs_rewards_customer_user_id'] ) ) : 0;
        if ( $user_id <= 0 || ! get_user_by( 'id', $user_id ) ) {
            wp_die( esc_html__( 'Invalid customer.', 'mhs-rewards-for-woocommerce' ) );
        }

        if ( isset( $_POST['mhs_rewards_customer_balance'] ) ) {
            $this->points_manager->set_balance(
                $user_id,
                absint( wp_unslash( $_POST['mhs_rewards_customer_balance'] ) ),
                __( 'Admin customer control update', 'mhs-rewards-for-woocommerce' )
            );
        }

        if ( isset( $_POST['mhs_rewards_customer_birthday'] ) ) {
            $this->tier_manager->set_birthday( $user_id, sanitize_text_field( wp_unslash( $_POST['mhs_rewards_customer_birthday'] ) ) );
        }

        if ( isset( $_POST['mhs_rewards_customer_manual_tier'] ) ) {
            $this->tier_manager->set_manual_tier( $user_id, sanitize_key( wp_unslash( $_POST['mhs_rewards_customer_manual_tier'] ) ) );
        }

        $redirect = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=mhs-rewards-customers' );
        wp_safe_redirect( add_query_arg( 'mhs_rewards_updated', 'customer', $redirect ) );
        exit;
    }

    /**
     * Render admin page.
     *
     * @return void
     */
    public function render_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $tab = $this->get_current_tab();
        ?>
        <div class="wrap mhs-rewards-admin">
            <div class="mhs-rewards-admin-hero">
                <div>
                    <p class="mhs-rewards-admin-hero__eyebrow"><?php esc_html_e( 'WooCommerce loyalty programme', 'mhs-rewards-for-woocommerce' ); ?></p>
                    <h1><?php esc_html_e( 'MHS Rewards', 'mhs-rewards-for-woocommerce' ); ?></h1>
                    <p><?php esc_html_e( 'Manage points, reward vouchers, membership tiers, birthday perks, programme copy, customer balances and documentation from one simple app.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </div>
                <div class="mhs-rewards-admin-hero__badge"><?php echo esc_html( 'v' . MHS_REWARDS_VERSION ); ?></div>
            </div>

            <?php if ( isset( $_GET['settings-updated'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rewards settings saved.', 'mhs-rewards-for-woocommerce' ); ?></p></div>
            <?php endif; ?>
            <?php if ( isset( $_GET['mhs_rewards_updated'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Customer rewards updated.', 'mhs-rewards-for-woocommerce' ); ?></p></div>
            <?php endif; ?>

            <?php $this->render_tabs( $tab ); ?>

            <?php
            if ( 'customers' === $tab ) {
                $this->render_customers_page();
            } elseif ( 'guide' === $tab ) {
                $this->render_guide_page();
            } else {
                $this->render_settings_page();
            }
            ?>
        </div>
        <?php
    }

    /**
     * Get current tab.
     *
     * @return string
     */
    protected function get_current_tab() {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : $this->menu_slug;
        if ( 'mhs-rewards-customers' === $page ) {
            return 'customers';
        }
        if ( 'mhs-rewards-guide' === $page ) {
            return 'guide';
        }

        $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
        return in_array( $tab, array( 'settings', 'customers', 'guide' ), true ) ? $tab : 'settings';
    }

    /**
     * Render admin tabs.
     *
     * @param string $active Active tab.
     * @return void
     */
    protected function render_tabs( $active ) {
        $tabs = array(
            'settings'  => array( 'label' => __( 'Settings', 'mhs-rewards-for-woocommerce' ), 'url' => admin_url( 'admin.php?page=mhs-rewards' ) ),
            'customers' => array( 'label' => __( 'Customers', 'mhs-rewards-for-woocommerce' ), 'url' => admin_url( 'admin.php?page=mhs-rewards-customers' ) ),
            'guide'     => array( 'label' => __( 'Guide', 'mhs-rewards-for-woocommerce' ), 'url' => admin_url( 'admin.php?page=mhs-rewards-guide' ) ),
        );
        echo '<nav class="nav-tab-wrapper mhs-rewards-tabs">';
        foreach ( $tabs as $key => $tab ) {
            printf(
                '<a class="nav-tab %1$s" href="%2$s">%3$s</a>',
                esc_attr( $active === $key ? 'nav-tab-active' : '' ),
                esc_url( $tab['url'] ),
                esc_html( $tab['label'] )
            );
        }
        echo '</nav>';
    }

    /**
     * Render settings form.
     *
     * @return void
     */
    protected function render_settings_page() {
        $settings         = $this->settings->all();
        $order_statuses   = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
        $redemption_tiers = $this->calculator->get_redemption_tiers( false );
        $membership_tiers = $this->tier_manager->get_all_tiers();
        $faq_items        = $settings['faq_items'];
        ?>
        <form method="post" action="options.php" class="mhs-rewards-settings-form">
            <?php settings_fields( 'mhs_rewards_settings_group' ); ?>

            <div class="mhs-rewards-admin__grid">
                <section class="mhs-rewards-panel mhs-rewards-panel--wide">
                    <h2><?php esc_html_e( 'Programme basics', 'mhs-rewards-for-woocommerce' ); ?></h2>
                    <p class="description"><?php esc_html_e( 'These are the core earning, expiry and one-code-per-order rules for your rewards programme.', 'mhs-rewards-for-woocommerce' ); ?></p>
                    <div class="mhs-rewards-fields-grid">
                        <?php $this->checkbox_field( 'enabled', __( 'Enable rewards programme', 'mhs-rewards-for-woocommerce' ), $settings['enabled'] ); ?>
                        <?php $this->text_field( 'points_label', __( 'Plural points label', 'mhs-rewards-for-woocommerce' ), $settings['points_label'] ); ?>
                        <?php $this->text_field( 'point_label_singular', __( 'Singular points label', 'mhs-rewards-for-woocommerce' ), $settings['point_label_singular'] ); ?>
                        <?php $this->text_field( 'voucher_label', __( 'Voucher label', 'mhs-rewards-for-woocommerce' ), $settings['voucher_label'] ); ?>
                        <?php $this->number_field( 'points_per_dollar', __( 'Points per $1 spent', 'mhs-rewards-for-woocommerce' ), $settings['points_per_dollar'], '0.01' ); ?>
                        <?php $this->number_field( 'minimum_spend', __( 'Minimum spend to earn points', 'mhs-rewards-for-woocommerce' ), $settings['minimum_spend'], '0.01' ); ?>
                        <?php $this->number_field( 'points_expiry_months', __( 'Points expiry in months', 'mhs-rewards-for-woocommerce' ), $settings['points_expiry_months'], '1' ); ?>
                        <?php $this->select_field( 'rounding_mode', __( 'Point rounding', 'mhs-rewards-for-woocommerce' ), $settings['rounding_mode'], array( 'floor' => __( 'Round down', 'mhs-rewards-for-woocommerce' ), 'round' => __( 'Round nearest', 'mhs-rewards-for-woocommerce' ), 'ceil' => __( 'Round up', 'mhs-rewards-for-woocommerce' ) ) ); ?>
                        <?php $this->checkbox_field( 'exclude_sale_items', __( 'Exclude sale items from earning and tier spend', 'mhs-rewards-for-woocommerce' ), $settings['exclude_sale_items'] ); ?>
                        <?php $this->checkbox_field( 'subtract_negative_fees', __( 'Subtract reward/discount fees from eligible paid product amount', 'mhs-rewards-for-woocommerce' ), $settings['subtract_negative_fees'] ); ?>
                        <?php $this->checkbox_field( 'non_stacking_enabled', __( 'Enable one reward/discount/coupon per order', 'mhs-rewards-for-woocommerce' ), $settings['non_stacking_enabled'] ); ?>
                        <?php $this->checkbox_field( 'block_coupons_when_reward_active', __( 'Block coupons when reward or birthday discount is active', 'mhs-rewards-for-woocommerce' ), $settings['block_coupons_when_reward_active'] ); ?>
                    </div>
                    <?php $this->status_checkboxes( 'earn_order_statuses', __( 'Award points when order status becomes', 'mhs-rewards-for-woocommerce' ), $settings['earn_order_statuses'], $order_statuses ); ?>
                </section>

                <section class="mhs-rewards-panel mhs-rewards-panel--wide">
                    <h2><?php esc_html_e( 'Reward voucher tiers', 'mhs-rewards-for-woocommerce' ); ?></h2>
                    <p class="description"><?php esc_html_e( 'Add, edit, disable or delete the fixed point-to-discount rewards shown on the programme page and checkout.', 'mhs-rewards-for-woocommerce' ); ?></p>
                    <?php $this->render_redemption_repeater( $redemption_tiers ); ?>
                </section>

                <section class="mhs-rewards-panel mhs-rewards-panel--wide">
                    <h2><?php esc_html_e( 'Membership tiers and birthday perks', 'mhs-rewards-for-woocommerce' ); ?></h2>
                    <div class="mhs-rewards-fields-grid">
                        <?php $this->number_field( 'tier_window_months', __( 'Tier spend window in months', 'mhs-rewards-for-woocommerce' ), $settings['tier_window_months'], '1' ); ?>
                        <?php $this->checkbox_field( 'birthday_enabled', __( 'Enable birthday discounts', 'mhs-rewards-for-woocommerce' ), $settings['birthday_enabled'] ); ?>
                        <?php $this->number_field( 'birthday_minimum_spend', __( 'Birthday minimum eligible spend', 'mhs-rewards-for-woocommerce' ), $settings['birthday_minimum_spend'], '0.01' ); ?>
                        <?php $this->checkbox_field( 'birthday_block_sale_items', __( 'Block birthday discounts on carts containing sale items', 'mhs-rewards-for-woocommerce' ), $settings['birthday_block_sale_items'] ); ?>
                        <?php $this->checkbox_field( 'birthday_auto_apply', __( 'Auto-apply birthday discount when eligible', 'mhs-rewards-for-woocommerce' ), $settings['birthday_auto_apply'] ); ?>
                        <?php $this->text_field( 'birthday_label', __( 'Birthday discount label', 'mhs-rewards-for-woocommerce' ), $settings['birthday_label'] ); ?>
                    </div>
                    <?php $this->status_checkboxes( 'tier_order_statuses', __( 'Order statuses counted for tier spend', 'mhs-rewards-for-woocommerce' ), $settings['tier_order_statuses'], $order_statuses ); ?>
                    <?php $this->render_membership_repeater( $membership_tiers ); ?>
                </section>

                <section class="mhs-rewards-panel mhs-rewards-panel--wide">
                    <h2><?php esc_html_e( 'Programme page content', 'mhs-rewards-for-woocommerce' ); ?></h2>
                    <p class="description"><?php esc_html_e( 'Everything visible on the public rewards programme design is editable here.', 'mhs-rewards-for-woocommerce' ); ?></p>
                    <div class="mhs-rewards-fields-grid">
                        <?php $this->text_field( 'program_brand_text', __( 'Top brand text', 'mhs-rewards-for-woocommerce' ), $settings['program_brand_text'] ); ?>
                        <?php $this->text_field( 'program_overline', __( 'Overline', 'mhs-rewards-for-woocommerce' ), $settings['program_overline'] ); ?>
                        <?php $this->text_field( 'program_title', __( 'Programme title', 'mhs-rewards-for-woocommerce' ), $settings['program_title'] ); ?>
                        <?php $this->text_field( 'program_tagline', __( 'Tagline', 'mhs-rewards-for-woocommerce' ), $settings['program_tagline'] ); ?>
                        <?php $this->text_field( 'program_earning_message', __( 'Earning banner text', 'mhs-rewards-for-woocommerce' ), $settings['program_earning_message'] ); ?>
                        <?php $this->text_field( 'rewards_section_title', __( 'Rewards section title', 'mhs-rewards-for-woocommerce' ), $settings['rewards_section_title'] ); ?>
                        <?php $this->text_field( 'rewards_section_subtitle', __( 'Rewards section subtitle', 'mhs-rewards-for-woocommerce' ), $settings['rewards_section_subtitle'] ); ?>
                        <?php $this->text_field( 'tiers_section_title', __( 'Tiers section title', 'mhs-rewards-for-woocommerce' ), $settings['tiers_section_title'] ); ?>
                        <?php $this->text_field( 'tiers_section_subtitle', __( 'Tiers section subtitle', 'mhs-rewards-for-woocommerce' ), $settings['tiers_section_subtitle'] ); ?>
                        <?php $this->text_field( 'faq_section_title', __( 'FAQ section title', 'mhs-rewards-for-woocommerce' ), $settings['faq_section_title'] ); ?>
                    </div>
                    <?php $this->textarea_field( 'birthday_terms', __( 'Birthday terms note', 'mhs-rewards-for-woocommerce' ), $settings['birthday_terms'] ); ?>
                    <?php $this->textarea_field( 'terms_note', __( 'Programme terms note', 'mhs-rewards-for-woocommerce' ), $settings['terms_note'] ); ?>
                    <?php $this->render_faq_repeater( $faq_items ); ?>
                </section>

                <section class="mhs-rewards-panel">
                    <h2><?php esc_html_e( 'Visibility and design', 'mhs-rewards-for-woocommerce' ); ?></h2>
                    <?php $this->checkbox_field( 'show_catalog_hint', __( 'Show product/catalog earning hints', 'mhs-rewards-for-woocommerce' ), $settings['show_catalog_hint'] ); ?>
                    <?php $this->checkbox_field( 'show_account_summary', __( 'Show My Account rewards summary card', 'mhs-rewards-for-woocommerce' ), $settings['show_account_summary'] ); ?>
                    <?php $this->checkbox_field( 'show_my_account_endpoint', __( 'Show Rewards tab inside My Account', 'mhs-rewards-for-woocommerce' ), $settings['show_my_account_endpoint'] ); ?>
                    <?php $this->checkbox_field( 'show_email_summary', __( 'Show rewards summary in customer emails', 'mhs-rewards-for-woocommerce' ), $settings['show_email_summary'] ); ?>
                    <?php $this->checkbox_field( 'show_program_shortcode', __( 'Enable public programme shortcode', 'mhs-rewards-for-woocommerce' ), $settings['show_program_shortcode'] ); ?>
                    <hr>
                    <?php $this->color_field( 'frontend_accent', __( 'Accent color', 'mhs-rewards-for-woocommerce' ), $settings['frontend_accent'] ); ?>
                    <?php $this->color_field( 'frontend_background', __( 'Main background', 'mhs-rewards-for-woocommerce' ), $settings['frontend_background'] ); ?>
                    <?php $this->color_field( 'frontend_surface', __( 'Soft surface', 'mhs-rewards-for-woocommerce' ), $settings['frontend_surface'] ); ?>
                    <?php $this->color_field( 'frontend_border', __( 'Border color', 'mhs-rewards-for-woocommerce' ), $settings['frontend_border'] ); ?>
                    <?php $this->color_field( 'frontend_text', __( 'Text color', 'mhs-rewards-for-woocommerce' ), $settings['frontend_text'] ); ?>
                    <?php $this->color_field( 'frontend_muted', __( 'Muted text color', 'mhs-rewards-for-woocommerce' ), $settings['frontend_muted'] ); ?>
                    <?php $this->number_field( 'frontend_border_radius', __( 'Border radius', 'mhs-rewards-for-woocommerce' ), $settings['frontend_border_radius'], '1' ); ?>
                    <?php $this->number_field( 'frontend_max_width', __( 'Programme max width', 'mhs-rewards-for-woocommerce' ), $settings['frontend_max_width'], '1' ); ?>
                </section>

                <section class="mhs-rewards-panel">
                    <h2><?php esc_html_e( 'Advanced and shortcodes', 'mhs-rewards-for-woocommerce' ); ?></h2>
                    <?php $this->checkbox_field( 'debug_log', __( 'Enable WooCommerce logger events', 'mhs-rewards-for-woocommerce' ), $settings['debug_log'] ); ?>
                    <div class="mhs-rewards-preview">
                        <h3><?php esc_html_e( 'Use these with Elementor', 'mhs-rewards-for-woocommerce' ); ?></h3>
                        <code>[mhs_rewards_program]</code>
                        <code>[mhs_rewards_dashboard]</code>
                        <code>[mhs_rewards_balance]</code>
                        <code>[mhs_rewards_checkout_controls]</code>
                        <p><?php esc_html_e( 'Elementor can use the shortcode widget, and this plugin also registers a native MHS Rewards widget when Elementor is active.', 'mhs-rewards-for-woocommerce' ); ?></p>
                    </div>
                </section>
            </div>

            <?php submit_button( __( 'Save Rewards Settings', 'mhs-rewards-for-woocommerce' ) ); ?>
        </form>
        <?php
    }

    /**
     * Render customers page.
     *
     * @return void
     */
    protected function render_customers_page() {
        $search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $args   = array(
            'number'  => 20,
            'orderby' => 'registered',
            'order'   => 'DESC',
        );

        if ( '' !== $search ) {
            $args['search'] = '*' . $search . '*';
            $args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
        }

        $query = new \WP_User_Query( $args );
        $users = $query->get_results();
        ?>
        <section class="mhs-rewards-panel mhs-rewards-panel--wide">
            <h2><?php esc_html_e( 'Customer reward control', 'mhs-rewards-for-woocommerce' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Search customers, set exact point balances, edit birthdays, and force a tier override. Leaving tier as Automatic uses the 12-month spend rule.', 'mhs-rewards-for-woocommerce' ); ?></p>
            <form method="get" class="mhs-rewards-customer-search">
                <input type="hidden" name="page" value="mhs-rewards-customers">
                <label class="screen-reader-text" for="mhs-rewards-customer-search-input"><?php esc_html_e( 'Search customers', 'mhs-rewards-for-woocommerce' ); ?></label>
                <input id="mhs-rewards-customer-search-input" type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by name or email', 'mhs-rewards-for-woocommerce' ); ?>">
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Search', 'mhs-rewards-for-woocommerce' ); ?></button>
            </form>

            <div class="mhs-rewards-customer-list">
                <?php if ( empty( $users ) ) : ?>
                    <p><?php esc_html_e( 'No customers found.', 'mhs-rewards-for-woocommerce' ); ?></p>
                <?php endif; ?>
                <?php foreach ( $users as $user ) : ?>
                    <?php
                    $user_id   = (int) $user->ID;
                    $balance   = $this->points_manager->get_balance( $user_id );
                    $tier      = $this->tier_manager->get_customer_tier( $user_id );
                    $spend     = $this->tier_manager->get_customer_eligible_spend( $user_id );
                    $birthday  = $this->tier_manager->get_birthday( $user_id );
                    $manual    = $this->tier_manager->get_manual_tier( $user_id );
                    $log       = $this->points_manager->get_log( $user_id, 8 );
                    ?>
                    <div class="mhs-rewards-customer-card">
                        <div class="mhs-rewards-customer-card__main">
                            <div>
                                <h3><?php echo esc_html( $user->display_name ? $user->display_name : $user->user_login ); ?></h3>
                                <p><?php echo esc_html( $user->user_email ); ?> · <?php echo esc_html( sprintf( __( 'User ID: %d', 'mhs-rewards-for-woocommerce' ), $user_id ) ); ?></p>
                            </div>
                            <div class="mhs-rewards-customer-card__stats">
                                <span><strong><?php echo esc_html( number_format_i18n( $balance ) ); ?></strong><?php esc_html_e( 'Points', 'mhs-rewards-for-woocommerce' ); ?></span>
                                <span><strong><?php echo esc_html( $tier['name'] ); ?></strong><?php esc_html_e( 'Tier', 'mhs-rewards-for-woocommerce' ); ?></span>
                                <span><strong><?php echo esc_html( wp_strip_all_tags( wc_price( $spend ) ) ); ?></strong><?php esc_html_e( '12-month spend', 'mhs-rewards-for-woocommerce' ); ?></span>
                            </div>
                        </div>
                        <form method="post" class="mhs-rewards-customer-card__form">
                            <?php wp_nonce_field( 'mhs_rewards_update_customer' ); ?>
                            <input type="hidden" name="mhs_rewards_customer_action" value="update">
                            <input type="hidden" name="mhs_rewards_customer_user_id" value="<?php echo esc_attr( $user_id ); ?>">
                            <label><?php esc_html_e( 'Exact point balance', 'mhs-rewards-for-woocommerce' ); ?><input type="number" min="0" step="1" name="mhs_rewards_customer_balance" value="<?php echo esc_attr( $balance ); ?>"></label>
                            <label><?php esc_html_e( 'Birthday', 'mhs-rewards-for-woocommerce' ); ?><input type="date" name="mhs_rewards_customer_birthday" value="<?php echo esc_attr( $birthday ); ?>"></label>
                            <label><?php esc_html_e( 'Manual tier', 'mhs-rewards-for-woocommerce' ); ?>
                                <select name="mhs_rewards_customer_manual_tier">
                                    <?php foreach ( $this->tier_manager->get_tier_options( true ) as $value => $label ) : ?>
                                        <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $manual, $value ); ?>><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit" class="button button-primary"><?php esc_html_e( 'Save customer rewards', 'mhs-rewards-for-woocommerce' ); ?></button>
                        </form>
                        <details class="mhs-rewards-customer-card__history">
                            <summary><?php esc_html_e( 'Recent point history', 'mhs-rewards-for-woocommerce' ); ?></summary>
                            <?php if ( empty( $log ) ) : ?>
                                <p><?php esc_html_e( 'No reward activity yet.', 'mhs-rewards-for-woocommerce' ); ?></p>
                            <?php else : ?>
                                <table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Date', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Type', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Points', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Note', 'mhs-rewards-for-woocommerce' ); ?></th></tr></thead><tbody>
                                <?php foreach ( $log as $entry ) : ?>
                                    <tr><td><?php echo esc_html( isset( $entry['date'] ) ? $entry['date'] : '' ); ?></td><td><?php echo esc_html( isset( $entry['type'] ) ? $entry['type'] : '' ); ?></td><td><?php echo esc_html( isset( $entry['points'] ) ? (int) $entry['points'] : 0 ); ?></td><td><?php echo esc_html( isset( $entry['note'] ) ? $entry['note'] : '' ); ?></td></tr>
                                <?php endforeach; ?>
                                </tbody></table>
                            <?php endif; ?>
                        </details>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    /**
     * Render Guide app.
     *
     * @return void
     */
    protected function render_guide_page() {
        ?>
        <section class="mhs-rewards-panel mhs-rewards-panel--wide mhs-rewards-guide">
            <h2><?php esc_html_e( 'Guide', 'mhs-rewards-for-woocommerce' ); ?></h2>
            <p><?php esc_html_e( 'This documentation ships inside the plugin so admins and developers can understand how every feature works without leaving WordPress.', 'mhs-rewards-for-woocommerce' ); ?></p>

            <div class="mhs-rewards-guide-grid">
                <article>
                    <h3><?php esc_html_e( '1. Public programme page', 'mhs-rewards-for-woocommerce' ); ?></h3>
                    <p><?php esc_html_e( 'The public programme page is available with [mhs_rewards_program]. It includes the branded header, earning banner, reward tiers, membership tiers, birthday-perk note, FAQs and terms note. Edit every label and row from Settings.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </article>
                <article>
                    <h3><?php esc_html_e( '2. Points earning', 'mhs-rewards-for-woocommerce' ); ?></h3>
                    <p><?php esc_html_e( 'Points are awarded when an order reaches the selected earning statuses. The eligible amount uses paid product line totals after product discounts and excludes shipping. Negative reward/discount fees can also be subtracted.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </article>
                <article>
                    <h3><?php esc_html_e( '3. Point expiry', 'mhs-rewards-for-woocommerce' ); ?></h3>
                    <p><?php esc_html_e( 'Every earn creates a point lot with its own expiry date. Redemptions consume the oldest active lots first. The customer dashboard shows remaining lots and expiry dates.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </article>
                <article>
                    <h3><?php esc_html_e( '4. Reward redemption', 'mhs-rewards-for-woocommerce' ); ?></h3>
                    <p><?php esc_html_e( 'Customers can apply one available fixed voucher at cart or checkout. Redeemed points are deducted when checkout creates the order and restored if the order is cancelled, failed or refunded.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </article>
                <article>
                    <h3><?php esc_html_e( '5. Membership tiers', 'mhs-rewards-for-woocommerce' ); ?></h3>
                    <p><?php esc_html_e( 'Tier qualification uses eligible customer spend during the configured rolling month window. Admins can add, edit, disable or remove tiers and can force a manual customer tier override.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </article>
                <article>
                    <h3><?php esc_html_e( '6. Birthday discounts', 'mhs-rewards-for-woocommerce' ); ?></h3>
                    <p><?php esc_html_e( 'Customers save a birthday in My Account. During the birthday month, the current tier controls the percentage discount. The discount is limited to one eligible order and can require a minimum spend.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </article>
                <article>
                    <h3><?php esc_html_e( '7. Non-stacking rule', 'mhs-rewards-for-woocommerce' ); ?></h3>
                    <p><?php esc_html_e( 'When enabled, the plugin prevents combining reward vouchers, birthday discounts and coupon/promo codes on the same order.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </article>
                <article>
                    <h3><?php esc_html_e( '8. My Account and Elementor', 'mhs-rewards-for-woocommerce' ); ?></h3>
                    <p><?php esc_html_e( 'Customers get a Rewards tab in My Account with balance, tier progress, birthday perk, vouchers, expiry lots and history. Elementor works through shortcodes and the native MHS Rewards widget when Elementor is active.', 'mhs-rewards-for-woocommerce' ); ?></p>
                </article>
            </div>

            <h3><?php esc_html_e( 'Shortcodes', 'mhs-rewards-for-woocommerce' ); ?></h3>
            <ul>
                <li><code>[mhs_rewards_program]</code> — <?php esc_html_e( 'public rewards programme page', 'mhs-rewards-for-woocommerce' ); ?></li>
                <li><code>[mhs_rewards_dashboard]</code> — <?php esc_html_e( 'logged-in customer reward dashboard', 'mhs-rewards-for-woocommerce' ); ?></li>
                <li><code>[mhs_rewards_balance]</code> — <?php esc_html_e( 'simple current balance text', 'mhs-rewards-for-woocommerce' ); ?></li>
                <li><code>[mhs_rewards_checkout_controls]</code> — <?php esc_html_e( 'reward and birthday controls for custom/Elementor checkout layouts', 'mhs-rewards-for-woocommerce' ); ?></li>
            </ul>

            <h3><?php esc_html_e( 'Developer hooks', 'mhs-rewards-for-woocommerce' ); ?></h3>
            <p><code>mhs_rewards_calculated_points</code>, <code>mhs_rewards_available_redemptions</code>, <code>mhs_rewards_eligible_subtotal</code>, <code>mhs_rewards_customer_tier_spend</code>, <code>mhs_rewards_cart_eligible_product_total</code></p>
        </section>
        <?php
    }

    /**
     * Render user profile reward controls.
     *
     * @param \WP_User $user User object.
     * @return void
     */
    public function render_user_profile_fields( $user ) {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $balance  = $this->points_manager->get_balance( $user->ID );
        $birthday = $this->tier_manager->get_birthday( $user->ID );
        $manual   = $this->tier_manager->get_manual_tier( $user->ID );
        ?>
        <h2><?php esc_html_e( 'MHS Rewards', 'mhs-rewards-for-woocommerce' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr><th><label for="mhs_rewards_profile_balance"><?php esc_html_e( 'Point balance', 'mhs-rewards-for-woocommerce' ); ?></label></th><td><input type="number" min="0" step="1" name="mhs_rewards_profile_balance" id="mhs_rewards_profile_balance" value="<?php echo esc_attr( $balance ); ?>" class="regular-text"></td></tr>
            <tr><th><label for="mhs_rewards_profile_birthday"><?php esc_html_e( 'Birthday', 'mhs-rewards-for-woocommerce' ); ?></label></th><td><input type="date" name="mhs_rewards_profile_birthday" id="mhs_rewards_profile_birthday" value="<?php echo esc_attr( $birthday ); ?>" class="regular-text"></td></tr>
            <tr><th><label for="mhs_rewards_profile_manual_tier"><?php esc_html_e( 'Manual tier', 'mhs-rewards-for-woocommerce' ); ?></label></th><td><select name="mhs_rewards_profile_manual_tier" id="mhs_rewards_profile_manual_tier">
                <?php foreach ( $this->tier_manager->get_tier_options( true ) as $value => $label ) : ?>
                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $manual, $value ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select></td></tr>
        </table>
        <?php
    }

    /**
     * Save user profile fields.
     *
     * @param int $user_id User ID.
     * @return void
     */
    public function save_user_profile_fields( $user_id ) {
        if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user_id ) ) {
            return;
        }

        if ( isset( $_POST['mhs_rewards_profile_balance'] ) ) {
            $this->points_manager->set_balance( $user_id, absint( wp_unslash( $_POST['mhs_rewards_profile_balance'] ) ), __( 'Admin user profile update', 'mhs-rewards-for-woocommerce' ) );
        }
        if ( isset( $_POST['mhs_rewards_profile_birthday'] ) ) {
            $this->tier_manager->set_birthday( $user_id, sanitize_text_field( wp_unslash( $_POST['mhs_rewards_profile_birthday'] ) ) );
        }
        if ( isset( $_POST['mhs_rewards_profile_manual_tier'] ) ) {
            $this->tier_manager->set_manual_tier( $user_id, sanitize_key( wp_unslash( $_POST['mhs_rewards_profile_manual_tier'] ) ) );
        }
    }

    /**
     * Render a text input field.
     *
     * @param string $key Setting key.
     * @param string $label Field label.
     * @param string $value Current value.
     * @return void
     */
    protected function text_field( $key, $label, $value ) {
        ?>
        <div class="mhs-rewards-field"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><input id="<?php echo esc_attr( $key ); ?>" type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="regular-text"></div>
        <?php
    }

    /**
     * Render a textarea field.
     *
     * @param string $key Setting key.
     * @param string $label Field label.
     * @param string $value Current value.
     * @return void
     */
    protected function textarea_field( $key, $label, $value ) {
        ?>
        <div class="mhs-rewards-field"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><textarea id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" rows="3" class="large-text"><?php echo esc_textarea( $value ); ?></textarea></div>
        <?php
    }

    /**
     * Render a yes/no checkbox field.
     *
     * @param string $key Setting key.
     * @param string $label Field label.
     * @param string $value Current 'yes'/'no' value.
     * @return void
     */
    protected function checkbox_field( $key, $label, $value ) {
        ?>
        <div class="mhs-rewards-field mhs-rewards-field--checkbox"><label><input type="hidden" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="no"><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="yes" <?php checked( 'yes', $value ); ?>><?php echo esc_html( $label ); ?></label></div>
        <?php
    }

    /**
     * Render a number input field.
     *
     * @param string     $key Setting key.
     * @param string     $label Field label.
     * @param int|float  $value Current value.
     * @param string     $step HTML step attribute.
     * @return void
     */
    protected function number_field( $key, $label, $value, $step ) {
        ?>
        <div class="mhs-rewards-field"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><input id="<?php echo esc_attr( $key ); ?>" type="number" min="0" step="<?php echo esc_attr( $step ); ?>" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="small-text"></div>
        <?php
    }

    /**
     * Render a select dropdown field.
     *
     * @param string                $key Setting key.
     * @param string                $label Field label.
     * @param string                $value Current value.
     * @param array<string,string>  $options Option value => label map.
     * @return void
     */
    protected function select_field( $key, $label, $value, $options ) {
        ?>
        <div class="mhs-rewards-field"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><select id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" class="regular-text"><?php foreach ( $options as $option_value => $option_label ) : ?><option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>><?php echo esc_html( $option_label ); ?></option><?php endforeach; ?></select></div>
        <?php
    }

    /**
     * Render a color picker text field.
     *
     * @param string $key Setting key.
     * @param string $label Field label.
     * @param string $value Current hex color value.
     * @return void
     */
    protected function color_field( $key, $label, $value ) {
        ?>
        <div class="mhs-rewards-field"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><input id="<?php echo esc_attr( $key ); ?>" type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" placeholder="#111827"></div>
        <?php
    }

    /**
     * Render a list of order-status checkboxes.
     *
     * @param string                $key Setting key.
     * @param string                $label Field label.
     * @param array<int,string>     $values Currently selected status slugs.
     * @param array<string,string>  $order_statuses All available WooCommerce order statuses.
     * @return void
     */
    protected function status_checkboxes( $key, $label, $values, $order_statuses ) {
        ?>
        <div class="mhs-rewards-field"><label><?php echo esc_html( $label ); ?></label><div class="mhs-rewards-checkbox-list">
            <?php foreach ( $order_statuses as $status_key => $status_label ) : ?>
                <?php $slug = str_replace( 'wc-', '', $status_key ); ?>
                <label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $values, true ) ); ?>><?php echo esc_html( $status_label ); ?></label>
            <?php endforeach; ?>
        </div></div>
        <?php
    }


    /**
     * Render the redemption tiers repeater table.
     *
     * @param array<int,array<string,mixed>> $tiers Redemption tiers.
     * @return void
     */
    protected function render_redemption_repeater( $tiers ) {
        ?>
        <div class="mhs-repeater" data-repeater data-next-index="<?php echo esc_attr( count( $tiers ) ); ?>"><table class="widefat striped mhs-repeater__table"><thead><tr><th><?php esc_html_e( 'Enabled', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Required points', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Voucher discount', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Display label', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Action', 'mhs-rewards-for-woocommerce' ); ?></th></tr></thead><tbody data-repeater-body><?php foreach ( $tiers as $index => $tier ) : $this->render_redemption_row( $index, $tier ); endforeach; ?></tbody></table><p><button type="button" class="button button-secondary" data-repeater-add="redemption"><?php esc_html_e( 'Add reward tier', 'mhs-rewards-for-woocommerce' ); ?></button></p><template data-repeater-template="redemption"><?php $this->render_redemption_row( '__index__', array( 'enabled' => 'yes', 'points' => '', 'voucher' => '', 'label' => '' ) ); ?></template></div>
        <?php
    }

    /**
     * Render a single redemption tier row.
     *
     * @param int|string           $index Row index.
     * @param array<string,mixed> $tier Tier data.
     * @return void
     */
    protected function render_redemption_row( $index, $tier ) {
        ?>
        <tr data-repeater-row><td><input type="hidden" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[redemption_tiers][<?php echo esc_attr( $index ); ?>][enabled]" value="no"><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[redemption_tiers][<?php echo esc_attr( $index ); ?>][enabled]" value="yes" <?php checked( 'yes', isset( $tier['enabled'] ) ? $tier['enabled'] : 'yes' ); ?>></td><td><input type="number" min="0" step="1" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[redemption_tiers][<?php echo esc_attr( $index ); ?>][points]" value="<?php echo esc_attr( $tier['points'] ); ?>" class="small-text"></td><td><input type="number" min="0" step="0.01" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[redemption_tiers][<?php echo esc_attr( $index ); ?>][voucher]" value="<?php echo esc_attr( $tier['voucher'] ); ?>" class="small-text"></td><td><input type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[redemption_tiers][<?php echo esc_attr( $index ); ?>][label]" value="<?php echo esc_attr( isset( $tier['label'] ) ? $tier['label'] : '' ); ?>"></td><td><button type="button" class="button-link-delete" data-repeater-remove><?php esc_html_e( 'Remove', 'mhs-rewards-for-woocommerce' ); ?></button></td></tr>
        <?php
    }

    /**
     * Render the membership tiers repeater table.
     *
     * @param array<int,array<string,mixed>> $tiers Membership tiers.
     * @return void
     */
    protected function render_membership_repeater( $tiers ) {
        ?>
        <div class="mhs-repeater" data-repeater data-next-index="<?php echo esc_attr( count( $tiers ) ); ?>"><table class="widefat striped mhs-repeater__table"><thead><tr><th><?php esc_html_e( 'Enabled', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Key', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Tier name', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Qualification text', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Spend threshold', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Birthday %', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Action', 'mhs-rewards-for-woocommerce' ); ?></th></tr></thead><tbody data-repeater-body><?php foreach ( $tiers as $index => $tier ) : $this->render_membership_row( $index, $tier ); endforeach; ?></tbody></table><p><button type="button" class="button button-secondary" data-repeater-add="membership"><?php esc_html_e( 'Add membership tier', 'mhs-rewards-for-woocommerce' ); ?></button></p><template data-repeater-template="membership"><?php $this->render_membership_row( '__index__', array( 'enabled' => 'yes', 'key' => '', 'name' => '', 'qualification' => '', 'spend_threshold' => '', 'birthday_discount' => '' ) ); ?></template></div>
        <?php
    }

    /**
     * Render a single membership tier row.
     *
     * @param int|string           $index Row index.
     * @param array<string,mixed> $tier Tier data.
     * @return void
     */
    protected function render_membership_row( $index, $tier ) {
        ?>
        <tr data-repeater-row><td><input type="hidden" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[membership_tiers][<?php echo esc_attr( $index ); ?>][enabled]" value="no"><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[membership_tiers][<?php echo esc_attr( $index ); ?>][enabled]" value="yes" <?php checked( 'yes', isset( $tier['enabled'] ) ? $tier['enabled'] : 'yes' ); ?>></td><td><input type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[membership_tiers][<?php echo esc_attr( $index ); ?>][key]" value="<?php echo esc_attr( $tier['key'] ); ?>"></td><td><input type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[membership_tiers][<?php echo esc_attr( $index ); ?>][name]" value="<?php echo esc_attr( $tier['name'] ); ?>"></td><td><input type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[membership_tiers][<?php echo esc_attr( $index ); ?>][qualification]" value="<?php echo esc_attr( $tier['qualification'] ); ?>"></td><td><input type="number" min="0" step="0.01" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[membership_tiers][<?php echo esc_attr( $index ); ?>][spend_threshold]" value="<?php echo esc_attr( $tier['spend_threshold'] ); ?>" class="small-text"></td><td><input type="number" min="0" max="100" step="0.01" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[membership_tiers][<?php echo esc_attr( $index ); ?>][birthday_discount]" value="<?php echo esc_attr( $tier['birthday_discount'] ); ?>" class="small-text"></td><td><button type="button" class="button-link-delete" data-repeater-remove><?php esc_html_e( 'Remove', 'mhs-rewards-for-woocommerce' ); ?></button></td></tr>
        <?php
    }

    /**
     * Render the FAQ items repeater table.
     *
     * @param array<int,array<string,string>> $items FAQ question/answer pairs.
     * @return void
     */
    protected function render_faq_repeater( $items ) {
        ?>
        <h3><?php esc_html_e( 'FAQ items', 'mhs-rewards-for-woocommerce' ); ?></h3><div class="mhs-repeater" data-repeater data-next-index="<?php echo esc_attr( count( $items ) ); ?>"><table class="widefat striped mhs-repeater__table"><thead><tr><th><?php esc_html_e( 'Question', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Answer', 'mhs-rewards-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Action', 'mhs-rewards-for-woocommerce' ); ?></th></tr></thead><tbody data-repeater-body><?php foreach ( $items as $index => $item ) : $this->render_faq_row( $index, $item ); endforeach; ?></tbody></table><p><button type="button" class="button button-secondary" data-repeater-add="faq"><?php esc_html_e( 'Add FAQ', 'mhs-rewards-for-woocommerce' ); ?></button></p><template data-repeater-template="faq"><?php $this->render_faq_row( '__index__', array( 'question' => '', 'answer' => '' ) ); ?></template></div>
        <?php
    }

    /**
     * Render a single FAQ row.
     *
     * @param int|string           $index Row index.
     * @param array<string,string> $item Question/answer pair.
     * @return void
     */
    protected function render_faq_row( $index, $item ) {
        ?>
        <tr data-repeater-row><td><input type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[faq_items][<?php echo esc_attr( $index ); ?>][question]" value="<?php echo esc_attr( $item['question'] ); ?>"></td><td><textarea rows="2" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[faq_items][<?php echo esc_attr( $index ); ?>][answer]"><?php echo esc_textarea( $item['answer'] ); ?></textarea></td><td><button type="button" class="button-link-delete" data-repeater-remove><?php esc_html_e( 'Remove', 'mhs-rewards-for-woocommerce' ); ?></button></td></tr>
        <?php
    }
}
