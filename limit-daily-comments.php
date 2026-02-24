<?php
/**
 * Plugin Name:       Limit Daily Comments
 * Plugin URI:        https://JetBuilder.com
 * Description:       [JetBuilder Presents] A sleek and powerful anti-spam and brute-force protection plugin. Configure site-wide or per-IP daily comment limits to safeguard your server and database security.
 * Version:           1.0.0
 * Author:            JetBuilder Team
 * Author URI:        https://JetBuilder.com
 * License:           GPL v2 or later
 * Text Domain:       jetbuilder-comment-defender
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

    // 数据库中存储配置的字段名 (我们将所有配置打包进这一个 Array 里，减少数据库查询次数)
    private $option_key = 'jetbuilder_cd_settings';

    // 默认配置项
    private $default_settings = array(
        'max_per_ip' => 5,     // 单个 IP 每日允许最大评论数 (0 为不限制)
        'max_total'  => 100,   // 全站每日允许最大总评论数 (0 为不限制)
    );

    public function __construct() {
        // 后台：添加设置菜单和注册选项
        add_action( 'admin_menu', array( $this, 'add_settings_menu' ) );
        add_action( 'admin_init', array( $this, 'register_plugin_settings' ) );

        // 前台：挂载评论提交前的拦截钩子
        add_filter( 'preprocess_comment', array( $this, 'intercept_comment_submission' ), 10, 1 );
    }

    /**
     * 第一部分：后台注册菜单项
     */
    public function add_settings_menu() {
        add_options_page(
            'Limit Daily Comments - JetBuilder',       // 页面 Title
            'Limit Daily Comments',                // 菜单名称
            'manage_options',              // 需要的权限（管理员）
            'limit-daily-comments', // 菜单 Slug (别名)
            array( $this, 'render_settings_page' ) // 回调渲染函数的渲染
        );
    }

    /**
     * 第二部分：注册数据库设置（合规与净化数据）
     */
    public function register_plugin_settings() {
        register_setting(
            'jetbuilder_cd_settings_group', 
            $this->option_key,
            array( $this, 'sanitize_settings' )
        );
    }

    // 过滤与安全清洗提交的表单数据
    public function sanitize_settings( $input ) {
        $output = array();
        $output['max_per_ip'] = isset( $input['max_per_ip'] ) ? absint( $input['max_per_ip'] ) : $this->default_settings['max_per_ip'];
        $output['max_total']  = isset( $input['max_total'] )  ? absint( $input['max_total'] )  : $this->default_settings['max_total'];
        return $output;
    }

    /**
     * 第三部分：渲染极其美观大气的 UI 界面
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // 获取现有的数据库配置
        $settings = wp_parse_args( get_option( $this->option_key ), $this->default_settings );

        // 显示设置保存成功的通知
        if ( isset( $_GET['settings-updated'] ) ) {
            add_settings_error( 'jetbuilder_messages', 'jetbuilder_message', 'JetBuilder Shield configuration has been successfully saved and updated.！', 'updated' );
        }
        ?>
        <div class="wrap jetbuilder-wrap">
            <!-- 插入专门优化的精美 CSS -->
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
                <p>Properly configuring your daily comment threshold will significantly reduce automated form-spamming attacks launched by black-market crawler bots. The blocking logic will return an HTTP 429 error, achieving “zero-operation” protection.</p>
                
                <form action="options.php" method="post">
                    <?php settings_fields( 'jetbuilder_cd_settings_group' ); ?>
                    
                    <div class="jb-form-group">
                        <label class="jb-label" for="max_per_ip">🎯 Daily Limit per IP Address (Recommended)</label>
                        <div class="jb-input-wrapper">
                            <input class="jb-input" type="number" id="max_per_ip" name="<?php echo $this->option_key; ?>[max_per_ip]" value="<?php echo esc_attr( $settings['max_per_ip'] ); ?>" min="0">
                            <span class="jb-hint">How many comments can be posted from the same device (IP) within a 24-hour period?。<br>Setting this to  <strong>0</strong> indicates that this rule is disabled. General recommendation: 5 rules.</span>
                        </div>
                    </div>

                    <div class="jb-form-group">
                        <label class="jb-label" for="max_total">🛡️ Site-wide Daily Maximum Anti-Bombing Limit (Safety Switch)</label>
                        <div class="jb-input-wrapper">
                            <input class="jb-input" type="number" id="max_total" name="<?php echo $this->option_key; ?>[max_total]" value="<?php echo esc_attr( $settings['max_total'] ); ?>" min="0">
                            <span class="jb-hint">When the number of comments exceeds this limit within a single day, the comment section will be temporarily locked and submissions disabled.<br>Prevent distributed botnet attacks. General recommendation: 100–300 comments (depending on your blog's traffic)，<strong>0</strong> for no restriction.</span>
                        </div>
                    </div>

                    <div style="margin-top: 30px;">
                        <button type="submit" class="jb-button">Save and enable shield rules</button>
                    </div>
                </form>
            </div>
            
            <div class="jb-footer">
                Designed & Developed lovingly by <strong>JetBuilder</strong>
            </div>
        </div>
        <?php
    }

    /**
     * 第四部分：核心逻辑 —— 截获表单请求并按规则核验
     */
    public function intercept_comment_submission( $commentdata ) {
        global $wpdb;

        // 如果用户有管理员等最高权限，或者是后台回复，全部白名单放行，直接通过。
        if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
            return $commentdata;
        }

        // 读取由管理员刚刚配好的配置参数
        $settings = wp_parse_args( get_option( $this->option_key ), $this->default_settings );
        $limit_per_ip = absint( $settings['max_per_ip'] );
        $limit_total  = absint( $settings['max_total'] );

        // 获取安全、准确的用户访问 IP
        $client_ip = $this->get_real_ip();

        /**
         * 规则验证一：全站单日上限容量卡口
         */
        if ( $limit_total > 0 ) {
            // 查询整个 wp_comments 表过去 24小时产生的数目
            $total_count = $wpdb->get_var( 
                "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)" 
            );

            if ( $total_count >= $limit_total ) {
                $this->deny_request( "😭 全站单日系统压力负载已达到警戒阈值 ($limit_total 条)。评论功能自动防刷已激活，请明天再来讨论哦。" );
            }
        }

        /**
         * 规则验证二：单 IP 地址限制判定
         */
        if ( $limit_per_ip > 0 && ! empty( $client_ip ) ) {
            // 利用 Prepare 方法强防 SQL 注入漏洞
            $ip_count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_author_IP = %s AND comment_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)",
                $client_ip
            ) );

            if ( $ip_count >= $limit_per_ip ) {
                $this->deny_request( "🚨 操作过于频繁：您的 IP [{$client_ip}] 今天已经用光了留言额度，请休息一下，明天再来哦。" );
            }
        }

        return $commentdata;
    }

    /**
     * 工具方法：多层级代理下获取最原始准确 IP 的防绕过方法
     */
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

        // 最后一道安全消毒：验证是否属于合法的 IPv4 或 IPv6 格式，防止脏字符投毒
        if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            return $ip;
        }
        return 'Unknown';
    }

    /**
     * 工具方法：使用 HTTP 429 代码阻断，并在前台报错。
     */
    private function deny_request( $message ) {
        wp_die( 
            esc_html( $message ), 
            'JetBuilder: Too Many Requests (429)', 
            array( 'response' => 429 ) 
        );
    }
}

// 实例化运行类：起飞 🚀
new JetBuilder_Comment_Defender();