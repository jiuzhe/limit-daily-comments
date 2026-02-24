<?php
/**
 * Plugin Name:       Limit Daily Comments
 * Plugin URI:        https://JetBuilder.com
 * Description:       [JetBuilder Presents] A sleek and powerful anti-spam and brute-force protection plugin. Configure site-wide or per-IP daily comment limits to safeguard your server and database security.
 * Version:           1.1.0
 * Author:            JetBuilder Team
 * Author URI:        https://JetBuilder.com
 * License:           GPL v2 or later
 * Text Domain:       limit-daily-comments
 */

// 安全锁：防止非法直接访问
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 核心功能类
 * 开发团队: JetBuilder
 */
class JetBuilder_Comment_Defender {

    // 存储用户设置项
    private $option_key = 'jetbuilder_cd_settings';
    
    // 新增：专门存储统计拦截数据的 Option 键值
    private $stats_key  = 'jetbuilder_cd_stats';

    // 默认配置项
    private $default_settings = array(
        'max_per_ip' => 5,     // 单 IP 每日最高允许数
        'max_total'  => 100,   // 全站每日最高允许数
    );

    public function __construct() {
        // 后台配置页设置钩子
        add_action( 'admin_menu', array( $this, 'add_settings_menu' ) );
        add_action( 'admin_init', array( $this, 'register_plugin_settings' ) );

        // 新增：注册 WordPress 仪表盘 (后台首页) 数据卡片挂件钩子
        add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );

        // 前台：挂载评论提交前的拦截判断钩子
        add_filter( 'preprocess_comment', array( $this, 'intercept_comment_submission' ), 10, 1 );
    }

    /* =========================================================
     * 第一部分：后台注册设置菜单和仪表盘小挂件
     * ========================================================= */

    public function add_settings_menu() {
        add_options_page(
            'Limit Daily Comments - JetBuilder',       
            'Limit Daily Comments',               
            'manage_options',              
            'limit-daily-comments', 
            array( $this, 'render_settings_page' ) 
        );
    }

    public function register_dashboard_widget() {
        // 只允许管理员在仪表盘看到此数据块
        if ( current_user_can('manage_options') ) {
            wp_add_dashboard_widget(
                'jetbuilder_cd_dashboard_widget',        // 挂件的内部唯一 ID
                '🛡️ Limit Daily Comments',         // 挂件面板顶部标题
                array( $this, 'render_dashboard_widget' ) // 输出界面用的渲染方法
            );
        }
    }

    /* =========================================================
     * 第二部分：数据清洗与 UI 渲染输出
     * ========================================================= */

    public function register_plugin_settings() {
        register_setting(
            'jetbuilder_cd_settings_group', 
            $this->option_key,
            array( $this, 'sanitize_settings' )
        );
    }

    public function sanitize_settings( $input ) {
        $output = array();
        $output['max_per_ip'] = isset( $input['max_per_ip'] ) ? absint( $input['max_per_ip'] ) : $this->default_settings['max_per_ip'];
        $output['max_total']  = isset( $input['max_total'] )  ? absint( $input['max_total'] )  : $this->default_settings['max_total'];
        return $output;
    }

    // 后台主要设置页面渲染
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $settings = wp_parse_args( get_option( $this->option_key ), $this->default_settings );

        if ( isset( $_GET['settings-updated'] ) ) {
            add_settings_error( 'jetbuilder_messages', 'jetbuilder_message', 'JetBuilder Shield configuration has been successfully saved and updated!', 'updated' );
        }
        ?>
        <div class="wrap jetbuilder-wrap">
            <style>
                .jetbuilder-wrap { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; max-width: 760px; margin-top: 20px;}
                .jb-header { display: flex; align-items: center; margin-bottom: 24px; }
                .jb-header h1 { font-size: 1.8rem; font-weight: 600; color: #1d2327; line-height: 1.2; margin:0;}
                .jb-badge { background: #007cba; color: white; padding: 4px 10px; border-radius: 6px; font-size: 12px; margin-left: 12px; font-weight: 500; }
                .jb-card { background: #ffffff; border: 1px solid #c3c4c7; box-shadow: 0 4px 12px rgba(0,0,0,0.04); border-radius: 10px; padding: 30px; margin-bottom: 25px;}
                .jb-card p { font-size: 14px; color: #50575e; margin-bottom: 25px; line-height: 1.6;}
                .jb-form-group { margin-bottom: 24px; padding-bottom: 20px; border-bottom: 1px solid #f0f0f1; }
                .jb-form-group:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0;}
                .jb-label { display: block; font-weight: 600; margin-bottom: 10px; font-size: 15px; color: #2c3338;}
                .jb-input-wrapper { display: flex; align-items: center; }
                .jb-input { padding: 8px 12px; border-radius: 6px; border: 1px solid #8c8f94; width: 140px; font-size: 16px; margin-right: 15px;}
                .jb-input:focus { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; outline: none; }
                .jb-hint { color: #8c8f94; font-size: 13px; font-style: normal; }
                .jb-button { background: #1d2327; color: #fff; border: none; padding: 10px 24px; border-radius: 6px; font-size: 15px; cursor: pointer; transition: 0.2s; }
                .jb-button:hover { background: #2c3338; color: #fff; transform: translateY(-1px); }
                .jb-footer { margin-top: 30px; text-align: center; color: #8c8f94; font-size: 13px; }
            </style>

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
            
            <div class="jb-footer">
                Designed & Developed lovingly by <strong>JetBuilder</strong>
            </div>
        </div>
        <?php
    }

    // 后台仪表盘：渲染拦截统计概览小挂件
    public function render_dashboard_widget() {
        // 读取存储的数据。如果是首次运行则给它初始化数据结构
        $stats = get_option( $this->stats_key, array(
            'total' => 0,
            'today' => 0,
            'date'  => current_time( 'Y-m-d' ) // 用以判断今日日期是否已变化
        ));

        // 自动清洗与防穿透展示校验：如果当天系统时区变动，显示给用户前也应先处理今日为 0 的归还。
        $current_date = current_time( 'Y-m-d' );
        if ( $stats['date'] !== $current_date ) {
            $stats['today'] = 0; // 由于还在同一天，面板重设今天为0，这里并不做数据库重设耗能
        }
        ?>
        <div class="jb-dash-stats-wrap" style="padding: 10px 0;">
            <style>
                .jb-dash-boxes { display: flex; gap: 15px; margin-bottom: 12px; }
                .jb-dash-box { flex: 1; text-align: center; border: 1px solid #dcdde1; border-radius: 8px; padding: 20px 10px; background: #fafafa; }
                .jb-dash-box-today { border-left: 4px solid #d63638; background: #fffcfc; }
                .jb-dash-box-total { border-left: 4px solid #007cba; background: #f6fbfe;}
                .jb-dash-num { font-size: 30px; font-weight: 600; margin-bottom: 5px; line-height: 1.1; }
                .jb-dash-today-color { color: #d63638; }
                .jb-dash-total-color { color: #007cba; }
                .jb-dash-label { font-size: 13px; color: #646970; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px;}
                .jb-dash-intro { font-size: 13px; color: #8c8f94; text-align: left;}
            </style>
            
            <p class="jb-dash-intro">JetBuilder Comment Defender is running actively to keep your comment sections free from massive robot spams.</p>
            
            <div class="jb-dash-boxes">
                <!-- 今日拦截次数展示模块 -->
                <div class="jb-dash-box jb-dash-box-today">
                    <div class="jb-dash-num jb-dash-today-color"><?php echo number_format_i18n( absint( $stats['today'] ) ); ?></div>
                    <div class="jb-dash-label">Blocked Today</div>
                </div>
                
                <!-- 历史全部拦截总数模块 -->
                <div class="jb-dash-box jb-dash-box-total">
                    <div class="jb-dash-num jb-dash-total-color"><?php echo number_format_i18n( absint( $stats['total'] ) ); ?></div>
                    <div class="jb-dash-label">Total Blocked</div>
                </div>
            </div>
            
            <div style="font-size:12px;color:#a7aaad;text-align:right;">Powered by JetBuilder.</div>
        </div>
        <?php
    }


    /* =========================================================
     * 第三部分：安全检查、防护系统执行及阻拦追踪模块
     * ========================================================= */

    public function intercept_comment_submission( $commentdata ) {
        global $wpdb;

        if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
            return $commentdata;
        }

        $settings     = wp_parse_args( get_option( $this->option_key ), $this->default_settings );
        $limit_per_ip = absint( $settings['max_per_ip'] );
        $limit_total  = absint( $settings['max_total'] );
        $client_ip    = $this->get_real_ip();

        /**
         * 全站卡口防御判断
         */
        if ( $limit_total > 0 ) {
            $total_count = $wpdb->get_var( 
                "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)" 
            );

            if ( $total_count >= $limit_total ) {
                $this->deny_request_and_count( "🛑 Site-wide load has reached its safety threshold ({$limit_total} / Day). Protective shutdown active, please try your comment tomorrow." );
            }
        }

        /**
         * 独立机器 IP 请求次数防御判断
         */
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


    /* =========================================================
     * 第四部分：后端支撑核心基础构架方法 (数据写库处理与执行拒绝)
     * ========================================================= */

    // 带计数触发器的终端请求拉黑动作方法 (只有在这里才会被统计)
    private function deny_request_and_count( $message ) {
        
        // --- 开始登记入册拦截数据表 ---
        // 从底层拉出数据状态记录，假如过去没记录那就构造一个标准的出厂模型
        $stats = get_option( $this->stats_key, array(
            'total' => 0,
            'today' => 0,
            'date'  => current_time( 'Y-m-d' ) 
        ));

        $current_date = current_time( 'Y-m-d' ); // 用作当日本地时间识别符

        // 当服务器跳转进了一个新日子，旧日期将不再等于当前记录时... 今天计分为起步第一分
        if ( $stats['date'] !== $current_date ) {
            $stats['today'] = 1;
            $stats['date']  = $current_date; 
        } else {
            // 是同一个24小时内同一天的继续累计递增
            $stats['today'] += 1;
        }

        // 所有日期的“历史防御大军总额”进行单纯加 1
        $stats['total'] += 1;

        // 执行写入到 WP 设置记录保存更新
        update_option( $this->stats_key, $stats );
        
        // --- 登记结束，发送冷酷判刑 ---
        wp_die( 
            esc_html( $message ), 
            'JetBuilder: Too Many Requests (429)', 
            array( 'response' => 429 ) 
        );
    }


    private function get_real_ip() {
        $ip = '';
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip_list = explode( ',', $_SERVER['HTTP_X_FORWARDED_FOR'] );
            $ip = trim( $ip_list[0] );
        } else {
            $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
        }

        if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            return $ip;
        }
        return 'Unknown';
    }
}

// 实例化运行
new JetBuilder_Comment_Defender();