<?php
/**
 * Plugin Name:       Limit Daily Comments
 * Plugin URI:        https://JetBuilder.com/plugins/limit-daily-comments/
 * Description:       [JetBuilder Presents] A sleek and powerful anti-spam and brute-force protection plugin. Configure site-wide or per-IP daily comment limits to safeguard your server and database security.
 * Version:           1.1.1
 * Author:            JetBuilder Team
 * Author URI:        https://JetBuilder.com
 * License:           GPL v2 or later
 * Text Domain:       limit-daily-comments
 */

// safe check
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class JetBuilder_Comment_Defender {

    private $option_key = 'jetbuilder_cd_settings';
    private $stats_key  = 'jetbuilder_cd_stats';
    private $version    = '1.1.1';

    private $default_settings = array(
        'max_per_ip' => 5,    
        'max_total'  => 100,  
    );

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_settings_menu' ) );
        add_action( 'admin_init', array( $this, 'register_plugin_settings' ) );
        
        // loading CSS
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
        add_filter( 'preprocess_comment', array( $this, 'intercept_comment_submission' ), 10, 1 );
    }

    /* ------------------------------------------------------------------------
     *  Enqueue 
     * ------------------------------------------------------------------------ */
    public function enqueue_admin_assets( $hook_suffix ) {
        // only loading in index（index.php）or plugin configuration
        $is_settings_page = ( $hook_suffix === 'settings_page_limit-daily-comments' );
        $is_dashboard     = ( $hook_suffix === 'index.php' );

        if ( $is_settings_page || $is_dashboard ) {
            wp_enqueue_style(
                'jetbuilder-cd-admin-style',
                plugins_url( 'assets/admin-style.css', __FILE__ ),
                array(),
                $this->version
            );
        }
    }

    public function add_settings_menu() {
        add_options_page(
            'Limit Daily Comments - JetBuilder',       
            'Limit Daily Comments',               
            'manage_options',              
            'limit-daily-comments', 
            array( $this, 'render_settings_page' ) 
        );
    }

    public function register_plugin_settings() {
        register_setting( 'jetbuilder_cd_settings_group', $this->option_key, array( $this, 'sanitize_settings' ) );
    }

    public function sanitize_settings( $input ) {
        $output = array();
        $output['max_per_ip'] = isset( $input['max_per_ip'] ) ? absint( $input['max_per_ip'] ) : $this->default_settings['max_per_ip'];
        $output['max_total']  = isset( $input['max_total'] )  ? absint( $input['max_total'] )  : $this->default_settings['max_total'];
        return $output;
    }

    /* ------------------------------------------------------------------------
     * settings
     * ------------------------------------------------------------------------ */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        $settings = wp_parse_args( get_option( $this->option_key ), $this->default_settings );

        if ( isset( $_GET['settings-updated'] ) ) {
            add_settings_error( 'jetbuilder_messages', 'jetbuilder_message', 'JetBuilder Shield configuration has been successfully saved and updated!', 'updated' );
        }
        ?>
        <div class="wrap jetbuilder-wrap">
            <div class="jb-header">
                <h1>Safety Configuration Shield</h1>
                <span class="jb-badge">JetBuilder Defender</span>
            </div>

            <?php settings_errors( 'jetbuilder_messages' ); ?>

            <div class="jb-card">
                <p>Properly configuring your daily comment threshold will significantly reduce automated form-spamming attacks launched by black-market crawler bots. The blocking logic returns a lightweight HTTP 429 error, protecting server bandwidth and avoiding database loads.</p>
                
                <form action="options.php" method="post">
                    <?php settings_fields( 'jetbuilder_cd_settings_group' ); ?>
                    
                    <div class="jb-form-group">
                        <label class="jb-label" for="max_per_ip">🎯 Daily Limit per IP Address (Recommended)</label>
                        <div class="jb-input-wrapper">
                            <input class="jb-input" type="number" id="max_per_ip" name="<?php echo $this->option_key; ?>[max_per_ip]" value="<?php echo esc_attr( $settings['max_per_ip'] ); ?>" min="0">
                            <span class="jb-hint">How many comments can be posted from the same device (IP) within a 24-hour period.<br>Setting this to <strong>0</strong> disables this rule. General recommendation: 5.</span>
                        </div>
                    </div>

                    <div class="jb-form-group">
                        <label class="jb-label" for="max_total">🛡️ Site-wide Daily Anti-Bombing Limit (Safety Switch)</label>
                        <div class="jb-input-wrapper">
                            <input class="jb-input" type="number" id="max_total" name="<?php echo $this->option_key; ?>[max_total]" value="<?php echo esc_attr( $settings['max_total'] ); ?>" min="0">
                            <span class="jb-hint">When comments exceed this limit within a single day, comment submissions are temporarily locked out.<br>Prevents massive botnet attacks. General recommendation: 100–300, or <strong>0</strong> for no restriction.</span>
                        </div>
                    </div>

                    <div style="margin-top: 30px;">
                        <button type="submit" class="jb-button">Save & Enable Rules</button>
                    </div>
                </form>
            </div>
            
            <div class="jb-footer">Designed & Developed lovingly by <strong>JetBuilder</strong></div>
        </div>
        <?php
    }

    public function register_dashboard_widget() {
        if ( current_user_can('manage_options') ) {
            wp_add_dashboard_widget(
                'jetbuilder_cd_dashboard_widget',
                '🛡️ Limit Daily Comments', 
                array( $this, 'render_dashboard_widget' ) 
            );
        }
    }

    public function render_dashboard_widget() {
        $stats = get_option( $this->stats_key, array(
            'total' => 0,
            'today' => 0,
            'date'  => current_time( 'Y-m-d' ) 
        ));

        $current_date = current_time( 'Y-m-d' );
        if ( $stats['date'] !== $current_date ) {
            $stats['today'] = 0; 
        }
        ?>
        <div class="jb-dash-stats-wrap">
            <p class="jb-dash-intro">JetBuilder Comment Defender is running actively to keep your comment sections free from massive robot spams.</p>
            <div class="jb-dash-boxes">
                <div class="jb-dash-box jb-dash-box-today">
                    <div class="jb-dash-num jb-dash-today-color"><?php echo number_format_i18n( absint( $stats['today'] ) ); ?></div>
                    <div class="jb-dash-label">Blocked Today</div>
                </div>
                <div class="jb-dash-box jb-dash-box-total">
                    <div class="jb-dash-num jb-dash-total-color"><?php echo number_format_i18n( absint( $stats['total'] ) ); ?></div>
                    <div class="jb-dash-label">Total Blocked</div>
                </div>
            </div>
            <div style="font-size:12px;color:#a7aaad;text-align:right;">Powered by JetBuilder.</div>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------------
     * data
     * ------------------------------------------------------------------------ */
    public function intercept_comment_submission( $commentdata ) {
        global $wpdb;
        if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) return $commentdata;

        $settings     = wp_parse_args( get_option( $this->option_key ), $this->default_settings );
        $limit_per_ip = absint( $settings['max_per_ip'] );
        $limit_total  = absint( $settings['max_total'] );
        $client_ip    = $this->get_real_ip();

        if ( $limit_total > 0 ) {
            $total_count = $wpdb->get_var( 
                "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)" 
            );
            if ( $total_count >= $limit_total ) {
                $this->deny_request_and_count( "🛑 Site-wide load has reached its safety threshold ({$limit_total} / Day). Protective shutdown active, please try your comment tomorrow." );
            }
        }

        if ( $limit_per_ip > 0 && ! empty( $client_ip ) ) {
            $ip_count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_author_IP = %s AND comment_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)",
                $client_ip
            ) );
            if ( $ip_count >= $limit_per_ip ) {
                $this->deny_request_and_count( "🚨 HTTP 429 - Too Many Requests: Your IP [{$client_ip}] has exhausted the daily allowed commenting limit. Please rest and try again tomorrow." );
            }
        }

        return $commentdata;
    }

    private function deny_request_and_count( $message ) {
        $stats = get_option( $this->stats_key, array(
            'total' => 0, 'today' => 0, 'date'  => current_time( 'Y-m-d' ) 
        ));
        $current_date = current_time( 'Y-m-d' ); 

        if ( $stats['date'] !== $current_date ) {
            $stats['today'] = 1;
            $stats['date']  = $current_date; 
        } else {
            $stats['today'] += 1;
        }
        $stats['total'] += 1;

        update_option( $this->stats_key, $stats );
        
        wp_die( esc_html( $message ), 'JetBuilder: Too Many Requests (429)', array( 'response' => 429 ) );
    }

    private function get_real_ip() {
        $ip = '';
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) { $ip = $_SERVER['HTTP_CLIENT_IP']; } 
        elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip_list = explode( ',', $_SERVER['HTTP_X_FORWARDED_FOR'] );
            $ip = trim( $ip_list[0] );
        } else {
            $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
        }

        if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) { return $ip; }
        return 'Unknown';
    }
}
new JetBuilder_Comment_Defender();