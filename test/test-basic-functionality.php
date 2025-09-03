<?php
/**
 * Basic functionality tests for Post Meta Checker
 * 
 * This file contains manual testing procedures and basic validation
 * Run these tests after plugin activation to ensure core functionality works
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Test Class for Post Meta Checker
 */
class MMV_Basic_Tests {

    /**
     * Run all basic tests
     */
    public static function run_tests() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Insufficient permissions to run tests.' );
        }

        echo '<h1>Post Meta Checker - Basic Tests</h1>';
        
        self::test_plugin_constants();
        self::test_class_exists();
        self::test_hooks_registered();
        self::test_ajax_endpoints();
        self::test_capabilities();
        self::test_nonce_generation();
        
        echo '<h2>Manual Testing Checklist</h2>';
        self::display_manual_checklist();
    }

    /**
     * Test plugin constants
     */
    private static function test_plugin_constants() {
        echo '<h3>Plugin Constants Test</h3>';
        
        $constants = array(
            'MMV_VERSION' => '1.0.0',
            'MMV_PLUGIN_FILE',
            'MMV_PLUGIN_DIR',
            'MMV_PLUGIN_URL'
        );
        
        foreach ( $constants as $constant => $expected ) {
            if ( is_numeric( $constant ) ) {
                $constant = $expected;
                $expected = null;
            }
            
            if ( defined( $constant ) ) {
                $value = constant( $constant );
                if ( $expected && $value !== $expected ) {
                    echo "❌ {$constant}: Expected '{$expected}', got '{$value}'<br>";
                } else {
                    echo "✅ {$constant}: {$value}<br>";
                }
            } else {
                echo "❌ {$constant}: Not defined<br>";
            }
        }
    }

    /**
     * Test class exists
     */
    private static function test_class_exists() {
        echo '<h3>Class Existence Test</h3>';
        
        if ( class_exists( 'Modern_Meta_Viewer' ) ) {
            echo '✅ Modern_Meta_Viewer class exists<br>';
            
            $methods = array(
                'init',
                'load_textdomain',
                'add_metabox',
                'render_metabox',
                'enqueue_scripts',
                'ajax_get_post_meta',
                'ajax_update_meta',
                'ajax_export_meta',
                'ajax_import_meta'
            );
            
            foreach ( $methods as $method ) {
                if ( method_exists( 'Modern_Meta_Viewer', $method ) ) {
                    echo "✅ Method {$method} exists<br>";
                } else {
                    echo "❌ Method {$method} missing<br>";
                }
            }
        } else {
            echo '❌ Modern_Meta_Viewer class not found<br>';
        }
    }

    /**
     * Test hooks registered
     */
    private static function test_hooks_registered() {
        echo '<h3>WordPress Hooks Test</h3>';
        
        $hooks = array(
            'plugins_loaded' => 'Modern_Meta_Viewer::load_textdomain',
            'add_meta_boxes' => 'Modern_Meta_Viewer::add_metabox',
            'admin_enqueue_scripts' => 'Modern_Meta_Viewer::enqueue_scripts',
            'wp_ajax_mmv_get_all_post_meta' => 'Modern_Meta_Viewer::ajax_get_post_meta',
            'wp_ajax_mmv_update_meta' => 'Modern_Meta_Viewer::ajax_update_meta',
            'admin_menu' => 'Modern_Meta_Viewer::add_settings_page'
        );
        
        foreach ( $hooks as $hook => $callback ) {
            if ( has_action( $hook, $callback ) ) {
                echo "✅ Hook {$hook} registered<br>";
            } else {
                echo "❌ Hook {$hook} not registered<br>";
            }
        }
    }

    /**
     * Test AJAX endpoints
     */
    private static function test_ajax_endpoints() {
        echo '<h3>AJAX Endpoints Test</h3>';
        
        $endpoints = array(
            'mmv_get_all_post_meta',
            'mmv_get_all_user_meta',
            'mmv_get_all_comment_meta',
            'mmv_get_all_term_meta',
            'mmv_update_meta',
            'mmv_export_meta',
            'mmv_import_meta'
        );
        
        foreach ( $endpoints as $endpoint ) {
            if ( has_action( "wp_ajax_{$endpoint}" ) ) {
                echo "✅ AJAX endpoint {$endpoint} registered<br>";
            } else {
                echo "❌ AJAX endpoint {$endpoint} not registered<br>";
            }
        }
    }

    /**
     * Test capabilities
     */
    private static function test_capabilities() {
        echo '<h3>Capability Test</h3>';
        
        if ( current_user_can( 'manage_options' ) ) {
            echo '✅ Current user has manage_options capability<br>';
        } else {
            echo '❌ Current user lacks manage_options capability<br>';
        }
        
        // Test with different user roles
        $roles = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );
        
        foreach ( $roles as $role ) {
            $role_obj = get_role( $role );
            if ( $role_obj && $role_obj->has_cap( 'manage_options' ) ) {
                echo "✅ Role {$role} has manage_options<br>";
            } else {
                echo "ℹ️ Role {$role} lacks manage_options (expected for non-admin)<br>";
            }
        }
    }

    /**
     * Test nonce generation
     */
    private static function test_nonce_generation() {
        echo '<h3>Nonce Generation Test</h3>';
        
        $nonces = array(
            'wp_rest' => wp_create_nonce( 'wp_rest' ),
            'mmv_ajax' => wp_create_nonce( 'mmv_ajax' )
        );
        
        foreach ( $nonces as $action => $nonce ) {
            if ( ! empty( $nonce ) && strlen( $nonce ) === 10 ) {
                echo "✅ Nonce '{$action}': {$nonce}<br>";
            } else {
                echo "❌ Nonce '{$action}': Invalid or empty<br>";
            }
        }
    }

    /**
     * Display manual testing checklist
     */
    private static function display_manual_checklist() {
        echo '<ol>';
        echo '<li><strong>Plugin Activation</strong>: Verify plugin activates without errors</li>';
        echo '<li><strong>Meta Box Display</strong>: Check meta box appears on post edit screens</li>';
        echo '<li><strong>Admin-Only Access</strong>: Verify non-admin users cannot see meta box</li>';
        echo '<li><strong>Meta Loading</strong>: Confirm meta data loads in the interface</li>';
        echo '<li><strong>Search Functionality</strong>: Test search box filters meta keys/values</li>';
        echo '<li><strong>Protected Meta</strong>: Verify underscore-prefixed meta is read-only</li>';
        echo '<li><strong>Meta Editing</strong>: Test editing non-protected meta values</li>';
        echo '<li><strong>Export Function</strong>: Test JSON export downloads correctly</li>';
        echo '<li><strong>Import Function</strong>: Test JSON import updates existing meta</li>';
        echo '<li><strong>REST Fallback</strong>: Test with REST API disabled</li>';
        echo '<li><strong>Settings Page</strong>: Verify settings page accessible and functional</li>';
        echo '<li><strong>Cross-Browser</strong>: Test in Chrome, Firefox, Safari, Edge</li>';
        echo '<li><strong>Responsive Design</strong>: Test on mobile devices</li>';
        echo '<li><strong>Accessibility</strong>: Test keyboard navigation and screen readers</li>';
        echo '</ol>';
        
        echo '<h3>Security Testing</h3>';
        echo '<ul>';
        echo '<li>Attempt to access AJAX endpoints without proper nonces</li>';
        echo '<li>Try to edit protected meta keys</li>';
        echo '<li>Test with non-admin user accounts</li>';
        echo '<li>Verify input sanitization with malicious data</li>';
        echo '<li>Test CSRF protection on all forms</li>';
        echo '</ul>';
        
        echo '<h3>Performance Testing</h3>';
        echo '<ul>';
        echo '<li>Test with posts having 100+ meta keys</li>';
        echo '<li>Test search performance with large datasets</li>';
        echo '<li>Monitor AJAX response times</li>';
        echo '<li>Check memory usage with complex meta values</li>';
        echo '</ul>';
    }
}

// Run tests if accessed directly with proper permissions
if ( isset( $_GET['run_mmv_tests'] ) && current_user_can( 'manage_options' ) ) {
    MMV_Basic_Tests::run_tests();
}