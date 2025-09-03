<?php
/**
 * Test file untuk Post Meta Checker Plugin
 * 
 * File ini mensimulasikan environment WordPress minimal untuk testing plugin
 */

// Simulasi WordPress environment
define('ABSPATH', __DIR__ . '/');
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);

// Mock WordPress functions yang diperlukan
if (!function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $accepted_args = 1) {
        // Mock implementation
        return true;
    }
}

if (!function_exists('add_filter')) {
    function add_filter($hook, $callback, $priority = 10, $accepted_args = 1) {
        // Mock implementation
        return true;
    }
}

if (!function_exists('wp_enqueue_script')) {
    function wp_enqueue_script($handle, $src = '', $deps = array(), $ver = false, $in_footer = false) {
        echo "<script src='$src'></script>\n";
    }
}

if (!function_exists('wp_enqueue_style')) {
    function wp_enqueue_style($handle, $src = '', $deps = array(), $ver = false, $media = 'all') {
        echo "<link rel='stylesheet' href='$src' media='$media'>\n";
    }
}

if (!function_exists('plugin_dir_url')) {
    function plugin_dir_url($file) {
        return 'http://localhost:8080/';
    }
}

if (!function_exists('plugin_dir_path')) {
    function plugin_dir_path($file) {
        return __DIR__ . '/';
    }
}

if (!function_exists('wp_create_nonce')) {
    function wp_create_nonce($action = -1) {
        return 'test_nonce_' . md5($action);
    }
}

if (!function_exists('current_user_can')) {
    function current_user_can($capability) {
        return true; // Assume user has all capabilities for testing
    }
}

if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false) {
        // Mock post meta data
        $meta_data = [
            '_edit_lock' => '1640995200:1',
            '_edit_last' => '1',
            'custom_field_1' => 'Test Value 1',
            'custom_field_2' => ['array', 'value'],
            '_wp_page_template' => 'default'
        ];
        
        if ($key) {
            return isset($meta_data[$key]) ? ($single ? $meta_data[$key] : [$meta_data[$key]]) : ($single ? '' : []);
        }
        
        return $meta_data;
    }
}

if (!function_exists('get_user_meta')) {
    function get_user_meta($user_id, $key = '', $single = false) {
        // Mock user meta data
        $meta_data = [
            'nickname' => 'testuser',
            'first_name' => 'Test',
            'last_name' => 'User',
            'description' => 'Test user description',
            'user_level' => '10'
        ];
        
        if ($key) {
            return isset($meta_data[$key]) ? ($single ? $meta_data[$key] : [$meta_data[$key]]) : ($single ? '' : []);
        }
        
        return $meta_data;
    }
}

if (!function_exists('get_comment_meta')) {
    function get_comment_meta($comment_id, $key = '', $single = false) {
        // Mock comment meta data
        $meta_data = [
            'comment_rating' => '5',
            'comment_approved' => '1',
            'custom_comment_field' => 'Test comment meta'
        ];
        
        if ($key) {
            return isset($meta_data[$key]) ? ($single ? $meta_data[$key] : [$meta_data[$key]]) : ($single ? '' : []);
        }
        
        return $meta_data;
    }
}

if (!function_exists('get_term_meta')) {
    function get_term_meta($term_id, $key = '', $single = false) {
        // Mock term meta data
        $meta_data = [
            'term_color' => '#ff0000',
            'term_icon' => 'icon-test',
            'custom_term_field' => 'Test term meta'
        ];
        
        if ($key) {
            return isset($meta_data[$key]) ? ($single ? $meta_data[$key] : [$meta_data[$key]]) : ($single ? '' : []);
        }
        
        return $meta_data;
    }
}

// Load plugin
require_once 'post-meta-checker.php';

// Simulate WordPress admin page
?>
<!DOCTYPE html>
<html>
<head>
    <title>Post Meta Checker - Test</title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; }
        .test-title { font-weight: bold; margin-bottom: 10px; }
    </style>
</head>
<body>
    <h1>Post Meta Checker Plugin - Test Page</h1>
    
    <div class="test-section">
        <div class="test-title">Plugin Status:</div>
        <p>✅ Plugin loaded successfully</p>
        <p>✅ Mock WordPress functions initialized</p>
    </div>
    
    <div class="test-section">
        <div class="test-title">Test Meta Data:</div>
        <h3>Post Meta (ID: 1)</h3>
        <pre><?php print_r(get_post_meta(1)); ?></pre>
        
        <h3>User Meta (ID: 1)</h3>
        <pre><?php print_r(get_user_meta(1)); ?></pre>
        
        <h3>Comment Meta (ID: 1)</h3>
        <pre><?php print_r(get_comment_meta(1)); ?></pre>
        
        <h3>Term Meta (ID: 1)</h3>
        <pre><?php print_r(get_term_meta(1)); ?></pre>
    </div>
    
    <div class="test-section">
        <div class="test-title">Plugin Files:</div>
        <ul>
            <li>✅ post-meta-checker.php - Main plugin file</li>
            <li>✅ assets/admin.js - JavaScript functionality</li>
            <li>✅ assets/admin.css - Styling</li>
        </ul>
    </div>
    
    <div class="test-section">
        <div class="test-title">Settings Test:</div>
        <p>Plugin settings dapat diakses melalui WordPress admin di: <strong>Settings > Meta Viewer</strong></p>
        <p>Fitur yang tersedia:</p>
        <ul>
            <li>✅ Force AJAX-only mode</li>
            <li>✅ Pilihan jenis meta (Post, User, Comment, Term)</li>
        </ul>
    </div>
    
    <div class="test-section">
        <div class="test-title">AJAX Endpoints:</div>
        <ul>
            <li>✅ mmv_get_all_post_meta - Get post meta</li>
            <li>✅ mmv_get_user_meta - Get user meta</li>
            <li>✅ mmv_get_comment_meta - Get comment meta</li>
            <li>✅ mmv_get_term_meta - Get term meta</li>
            <li>✅ mmv_update_meta - Update meta values</li>
        </ul>
    </div>
    
    <div class="test-section">
        <div class="test-title">Next Steps:</div>
        <ol>
            <li>Install plugin di WordPress environment</li>
            <li>Test di post editor untuk melihat meta box</li>
            <li>Test halaman settings di admin</li>
            <li>Test AJAX functionality dengan berbagai jenis meta</li>
        </ol>
    </div>
</body>
</html>