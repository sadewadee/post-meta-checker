<?php
/**
 * Plugin Name: Post Meta Checker
 * Description: Viewer meta modern (AJAX + jQuery) dengan pencarian, read-only untuk meta protected/hidden, edit terbatas, ekspor/impor, admin-only, dan fallback bila REST dibatasi.
 * Version: 1.0.2
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * License: GPL-3.0-or-later
 * Text Domain: morden-post-meta-viewer
 * Domain Path: /languages
 * Author: WordPress Developer
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'MMV_VERSION', '1.0.2' );
define( 'MMV_PLUGIN_FILE', __FILE__ );
define( 'MMV_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MMV_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class
 */
class Modern_Meta_Viewer {

    /**
     * Initialize the plugin
     */
    public static function init() {
        add_action( 'plugins_loaded', array( __CLASS__, 'load_textdomain' ) );
        add_action( 'add_meta_boxes', array( __CLASS__, 'add_metabox' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
        
        // Add meta viewer to comment and user pages
        add_action( 'add_meta_boxes_comment', array( __CLASS__, 'add_comment_metabox' ) );
        add_action( 'show_user_profile', array( __CLASS__, 'render_user_meta_section' ) );
        add_action( 'edit_user_profile', array( __CLASS__, 'render_user_meta_section' ) );
        
        // AJAX endpoints
        add_action( 'wp_ajax_mmv_get_all_post_meta', array( __CLASS__, 'ajax_get_post_meta' ) );
        add_action( 'wp_ajax_mmv_get_all_user_meta', array( __CLASS__, 'ajax_get_user_meta' ) );
        add_action( 'wp_ajax_mmv_get_all_comment_meta', array( __CLASS__, 'ajax_get_comment_meta' ) );
        add_action( 'wp_ajax_mmv_get_all_term_meta', array( __CLASS__, 'ajax_get_term_meta' ) );
        add_action( 'wp_ajax_mmv_update_meta', array( __CLASS__, 'ajax_update_meta' ) );
        add_action( 'wp_ajax_mmv_export_meta', array( __CLASS__, 'ajax_export_meta' ) );
        add_action( 'wp_ajax_mmv_import_meta', array( __CLASS__, 'ajax_import_meta' ) );
        
        // Settings page
        add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
    }

    /**
     * Load plugin textdomain for i18n
     */
    public static function load_textdomain() {
        load_plugin_textdomain( 'morden-post-meta-viewer', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    }

    /**
     * Add meta box to post edit screens
     */
    public static function add_metabox() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        add_meta_box(
            'mmv_viewer',
            __( 'Post Meta Checker', 'morden-post-meta-viewer' ),
            array( __CLASS__, 'render_metabox' ),
            null,
            'normal',
            'high'
        );
    }

    /**
     * Render meta box content
     *
     * @param WP_Post $post Current post object
     */
    public static function render_metabox( $post ) {
        echo '<div id="mmv-root" data-post-id="' . esc_attr( $post->ID ) . '" data-meta-type="post"></div>';
    }

    /**
     * Add meta box to comment edit screens
     */
    public static function add_comment_metabox() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        add_meta_box(
            'mmv_comment_viewer',
            __( 'Comment Meta Checker', 'morden-post-meta-viewer' ),
            array( __CLASS__, 'render_comment_metabox' ),
            'comment',
            'normal',
            'high'
        );
    }

    /**
     * Render comment meta box content
     *
     * @param WP_Comment $comment Current comment object
     */
    public static function render_comment_metabox( $comment ) {
        echo '<div id="mmv-root" data-comment-id="' . esc_attr( $comment->comment_ID ) . '" data-meta-type="comment"></div>';
    }

    /**
     * Render user meta section
     *
     * @param WP_User $user Current user object
     */
    public static function render_user_meta_section( $user ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <h3><?php _e( 'User Meta Checker', 'morden-post-meta-viewer' ); ?></h3>
        <table class="form-table">
            <tr>
                <th scope="row"><?php _e( 'Meta Data', 'morden-post-meta-viewer' ); ?></th>
                <td>
                    <div id="mmv-root" data-user-id="<?php echo esc_attr( $user->ID ); ?>" data-meta-type="user"></div>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Enqueue admin scripts and styles
     *
     * @param string $hook Current admin page hook
     */
    public static function enqueue_scripts( $hook ) {
        $allowed_hooks = array( 'post.php', 'post-new.php', 'comment.php', 'user-edit.php', 'profile.php' );
        if ( ! in_array( $hook, $allowed_hooks, true ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        wp_enqueue_style( 
            'mmv-admin', 
            MMV_PLUGIN_URL . 'assets/admin.css', 
            array(), 
            MMV_VERSION 
        );
        
        wp_enqueue_script( 
            'mmv-admin', 
            MMV_PLUGIN_URL . 'assets/admin.js', 
            array( 'jquery' ), 
            MMV_VERSION, 
            true 
        );
        
        wp_localize_script( 'mmv-admin', 'MMV', array(
            'root'      => esc_url_raw( rest_url() ),
            'nonce'     => wp_create_nonce( 'wp_rest' ),
            'ajax'      => admin_url( 'admin-ajax.php' ),
            'ajaxNonce' => wp_create_nonce( 'mmv_ajax' ),
            'strings'   => array(
                'loading'       => __( 'Loading...', 'morden-post-meta-viewer' ),
                'search'        => __( 'Cari meta key atau value...', 'morden-post-meta-viewer' ),
                'hideProtected' => __( 'Sembunyikan meta _', 'morden-post-meta-viewer' ),
                'onlyEditable'  => __( 'Hanya yang editable', 'morden-post-meta-viewer' ),
                'metaKey'       => __( 'Meta Key', 'morden-post-meta-viewer' ),
                'value'         => __( 'Value', 'morden-post-meta-viewer' ),
                'export'        => __( 'Export', 'morden-post-meta-viewer' ),
                'import'        => __( 'Import', 'morden-post-meta-viewer' ),
                'saved'         => __( 'Saved', 'morden-post-meta-viewer' ),
                'error'         => __( 'Error', 'morden-post-meta-viewer' ),
            )
        ) );
    }

    /**
     * AJAX handler for getting post meta
     */
    public static function ajax_get_post_meta() {
        check_ajax_referer( 'mmv_ajax' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
        }

        $post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
        $raw = get_post_meta( $post_id );
        $meta = array();
        
        foreach ( $raw as $k => $vals ) {
            // Detailed meta information
            $meta[ $k ] = array(
                'key' => $k,
                'raw_values' => $vals,
                'single_value' => isset( $vals[0] ) ? maybe_unserialize( $vals[0] ) : null,
                'multiple_values' => array_map( 'maybe_unserialize', $vals ),
                'count' => count( $vals ),
                'is_single' => count( $vals ) === 1,
                'processed_value' => count( $vals ) === 1 ? maybe_unserialize( $vals[0] ) : array_map( 'maybe_unserialize', $vals )
            );
        }
        
        wp_send_json_success( array( 'meta' => $meta ) );
    }

    /**
     * AJAX handler for getting user meta
     */
    public static function ajax_get_user_meta() {
        check_ajax_referer( 'mmv_ajax' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
        }

        $user_id = isset( $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0;
        
        if ( $user_id <= 0 ) {
            wp_send_json_error( array( 'message' => 'invalid_user_id' ), 400 );
        }
        
        $raw = get_user_meta( $user_id );
        $meta = array();
        
        foreach ( $raw as $k => $vals ) {
            // Detailed meta information
            $meta[ $k ] = array(
                'key' => $k,
                'raw_values' => $vals,
                'single_value' => isset( $vals[0] ) ? maybe_unserialize( $vals[0] ) : null,
                'multiple_values' => array_map( 'maybe_unserialize', $vals ),
                'count' => count( $vals ),
                'is_single' => count( $vals ) === 1,
                'processed_value' => count( $vals ) === 1 ? maybe_unserialize( $vals[0] ) : array_map( 'maybe_unserialize', $vals )
            );
        }
        
        wp_send_json_success( array( 'meta' => $meta ) );
    }

    /**
     * AJAX handler for getting comment meta
     */
    public static function ajax_get_comment_meta() {
        check_ajax_referer( 'mmv_ajax' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
        }

        $comment_id = isset( $_POST['comment_id'] ) ? (int) $_POST['comment_id'] : 0;
        
        if ( $comment_id <= 0 ) {
            wp_send_json_error( array( 'message' => 'invalid_comment_id' ), 400 );
        }
        
        $raw = get_comment_meta( $comment_id );
        $meta = array();
        
        foreach ( $raw as $k => $vals ) {
            // Detailed meta information
            $meta[ $k ] = array(
                'key' => $k,
                'raw_values' => $vals,
                'single_value' => isset( $vals[0] ) ? maybe_unserialize( $vals[0] ) : null,
                'multiple_values' => array_map( 'maybe_unserialize', $vals ),
                'count' => count( $vals ),
                'is_single' => count( $vals ) === 1,
                'processed_value' => count( $vals ) === 1 ? maybe_unserialize( $vals[0] ) : array_map( 'maybe_unserialize', $vals )
            );
        }
        
        wp_send_json_success( array( 'meta' => $meta ) );
    }

    /**
     * AJAX handler for getting term meta
     */
    public static function ajax_get_term_meta() {
        check_ajax_referer( 'mmv_ajax' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
        }

        $term_id = isset( $_POST['term_id'] ) ? (int) $_POST['term_id'] : 0;
        
        if ( $term_id <= 0 ) {
            wp_send_json_error( array( 'message' => 'invalid_term_id' ), 400 );
        }
        
        $raw = get_term_meta( $term_id );
        $meta = array();
        
        foreach ( $raw as $k => $vals ) {
            // Detailed meta information
            $meta[ $k ] = array(
                'key' => $k,
                'raw_values' => $vals,
                'single_value' => isset( $vals[0] ) ? maybe_unserialize( $vals[0] ) : null,
                'multiple_values' => array_map( 'maybe_unserialize', $vals ),
                'count' => count( $vals ),
                'is_single' => count( $vals ) === 1,
                'processed_value' => count( $vals ) === 1 ? maybe_unserialize( $vals[0] ) : array_map( 'maybe_unserialize', $vals )
            );
        }
        
        wp_send_json_success( array( 'meta' => $meta ) );
    }

    /**
     * AJAX handler for updating meta
     */
    public static function ajax_update_meta() {
        check_ajax_referer( 'mmv_ajax' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
        }

        $type = isset( $_POST['object_type'] ) ? sanitize_key( $_POST['object_type'] ) : '';
        $id   = isset( $_POST['object_id'] ) ? (int) $_POST['object_id'] : 0;
        $key  = isset( $_POST['key'] ) ? sanitize_key( $_POST['key'] ) : '';
        $val  = isset( $_POST['value'] ) ? json_decode( wp_unslash( $_POST['value'] ), true ) : null;

        // Tolak meta protected/hidden (awalan _)
        if ( is_protected_meta( $key, $type ) ) {
            wp_send_json_error( array( 'message' => 'protected' ), 403 );
        }

        // Hanya update jika meta sudah ada agar tidak menambah key baru
        if ( ! metadata_exists( $type, $id, $key ) ) {
            wp_send_json_error( array( 'message' => 'no-create' ), 409 );
        }

        // Sanitasi via API meta (hormati filter/registrasi meta)
        $clean = sanitize_meta( $key, $val, $type );

        $ok = false;
        if ( 'post' === $type ) {
            $ok = ( false !== update_post_meta( $id, $key, $clean ) );
        } elseif ( 'user' === $type ) {
            $ok = ( false !== update_user_meta( $id, $key, $clean ) );
        } elseif ( 'comment' === $type ) {
            $ok = ( false !== update_comment_meta( $id, $key, $clean ) );
        } elseif ( 'term' === $type ) {
            $ok = ( false !== update_term_meta( $id, $key, $clean ) );
        }

        if ( ! $ok ) {
            wp_send_json_error( array( 'message' => 'update-failed' ), 500 );
        }
        
        wp_send_json_success( array( 'updated' => true ) );
    }

    /**
     * AJAX handler for exporting meta
     */
    public static function ajax_export_meta() {
        check_ajax_referer( 'mmv_ajax' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
        }
        
        $type = isset( $_POST['object_type'] ) ? sanitize_key( $_POST['object_type'] ) : '';
        $id = isset( $_POST['object_id'] ) ? (int) $_POST['object_id'] : 0;
        
        $get = function( $t, $i ) {
            return 'post' === $t ? get_post_meta( $i ) : ( 'user' === $t ? get_user_meta( $i ) : ( 'comment' === $t ? get_comment_meta( $i ) : get_term_meta( $i ) ) );
        };
        
        $raw = $get( $type, $id );
        $meta = array();
        
        foreach ( $raw as $k => $vals ) {
            $meta[ $k ] = count( $vals ) === 1 ? maybe_unserialize( $vals[0] ) : array_map( 'maybe_unserialize', $vals );
        }
        
        wp_send_json_success( array( 'type' => $type, 'id' => $id, 'meta' => $meta ) );
    }

    /**
     * AJAX handler for importing meta
     */
    public static function ajax_import_meta() {
        check_ajax_referer( 'mmv_ajax' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
        }
        
        $type = isset( $_POST['object_type'] ) ? sanitize_key( $_POST['object_type'] ) : '';
        $id = isset( $_POST['object_id'] ) ? (int) $_POST['object_id'] : 0;
        $data = isset( $_POST['payload'] ) ? json_decode( wp_unslash( $_POST['payload'] ), true ) : array();
        
        if ( ! is_array( $data ) ) {
            wp_send_json_error( array( 'message' => 'bad-payload' ), 400 );
        }

        $updated = array();
        foreach ( $data as $key => $value ) {
            $key = sanitize_key( $key );
            if ( is_protected_meta( $key, $type ) ) {
                continue;
            }
            if ( ! metadata_exists( $type, $id, $key ) ) {
                continue;
            }
            $clean = sanitize_meta( $key, $value, $type );
            $ok = false;
            if ( 'post' === $type ) {
                $ok = ( false !== update_post_meta( $id, $key, $clean ) );
            }
            if ( 'user' === $type ) {
                $ok = ( false !== update_user_meta( $id, $key, $clean ) );
            }
            if ( 'comment' === $type ) {
                $ok = ( false !== update_comment_meta( $id, $key, $clean ) );
            }
            if ( 'term' === $type ) {
                $ok = ( false !== update_term_meta( $id, $key, $clean ) );
            }
            if ( $ok ) {
                $updated[] = $key;
            }
        }
        
        wp_send_json_success( array( 'updated' => $updated ) );
    }

    /**
     * Add settings page
     */
    public static function add_settings_page() {
        add_options_page(
            __( 'Meta Viewer', 'morden-post-meta-viewer' ),
            __( 'Meta Viewer', 'morden-post-meta-viewer' ),
            'manage_options',
            'mmv',
            array( __CLASS__, 'render_settings_page' )
        );
    }

    /**
     * Register settings
     */
    public static function register_settings() {
        register_setting( 'mmv_group', 'mmv_force_ajax', array(
            'type' => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean'
        ) );
        
        register_setting( 'mmv_group', 'mmv_enabled_meta_types', array(
            'type' => 'array',
            'sanitize_callback' => array( __CLASS__, 'sanitize_meta_types' ),
            'default' => array( 'post' )
        ) );
        
        add_settings_section(
            'mmv_main',
            __( 'General', 'morden-post-meta-viewer' ),
            '__return_null',
            'mmv'
        );
        
        add_settings_field(
            'mmv_force_ajax',
            __( 'Force AJAX-only', 'morden-post-meta-viewer' ),
            array( __CLASS__, 'render_force_ajax_field' ),
            'mmv',
            'mmv_main'
        );
        
        add_settings_field(
            'mmv_enabled_meta_types',
            __( 'Enabled Meta Types', 'morden-post-meta-viewer' ),
            array( __CLASS__, 'render_meta_types_field' ),
            'mmv',
            'mmv_main'
        );
    }

    /**
     * Render force AJAX field
     */
    public static function render_force_ajax_field() {
        $value = (bool) get_option( 'mmv_force_ajax', false );
        echo '<label><input type="checkbox" name="mmv_force_ajax" value="1" ' . checked( $value, true, false ) . ' /> ' . esc_html__( 'Always use admin-ajax', 'morden-post-meta-viewer' ) . '</label>';
    }

    /**
     * Sanitize meta types array
     */
    public static function sanitize_meta_types( $input ) {
        if ( ! is_array( $input ) ) {
            return array( 'post' );
        }
        
        $allowed = array( 'post', 'user', 'comment', 'term' );
        $sanitized = array();
        
        foreach ( $input as $type ) {
            if ( in_array( $type, $allowed, true ) ) {
                $sanitized[] = $type;
            }
        }
        
        return empty( $sanitized ) ? array( 'post' ) : $sanitized;
    }

    /**
     * Render meta types field
     */
    public static function render_meta_types_field() {
        $enabled_types = get_option( 'mmv_enabled_meta_types', array( 'post' ) );
        $types = array(
            'post' => __( 'Post Meta', 'morden-post-meta-viewer' ),
            'user' => __( 'User Meta', 'morden-post-meta-viewer' ),
            'comment' => __( 'Comment Meta', 'morden-post-meta-viewer' ),
            'term' => __( 'Term Meta', 'morden-post-meta-viewer' )
        );
        
        echo '<fieldset>';
        foreach ( $types as $type => $label ) {
            $checked = in_array( $type, $enabled_types, true ) ? 'checked' : '';
            echo '<label style="display: block; margin-bottom: 5px;">';
            echo '<input type="checkbox" name="mmv_enabled_meta_types[]" value="' . esc_attr( $type ) . '" ' . $checked . ' /> ';
            echo esc_html( $label );
            echo '</label>';
        }
        echo '</fieldset>';
        echo '<p class="description">' . esc_html__( 'Select which meta types should be available in the meta viewer.', 'morden-post-meta-viewer' ) . '</p>';
    }

    /**
     * Render settings page
     */
    public static function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'mmv_group' );
                do_settings_sections( 'mmv' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}

// Initialize plugin
Modern_Meta_Viewer::init();