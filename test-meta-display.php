<?php
/**
 * Test file untuk memverifikasi tampilan meta value
 * Jalankan di browser: http://localhost:8080/test-meta-display.php
 */

// Mock WordPress functions untuk testing
if (!function_exists('get_user_meta')) {
    function get_user_meta($user_id, $key = '', $single = false) {
        $meta_data = [
            1 => [
                'nickname' => ['testuser'],
                'first_name' => ['Test'],
                'last_name' => ['User'],
                'description' => ['Test user description'],
                'user_level' => ['10'],
                '_custom_field' => ['protected_value'],
                'custom_array' => ['value1', 'value2', 'value3']
            ]
        ];
        
        if (!isset($meta_data[$user_id])) {
            return $key ? ($single ? '' : []) : [];
        }
        
        if ($key) {
            $value = isset($meta_data[$user_id][$key]) ? $meta_data[$user_id][$key] : [];
            return $single ? (isset($value[0]) ? $value[0] : '') : $value;
        }
        
        return $meta_data[$user_id];
    }
}

if (!function_exists('get_comment_meta')) {
    function get_comment_meta($comment_id, $key = '', $single = false) {
        $meta_data = [
            1 => [
                'rating' => ['5'],
                'verified' => ['1'],
                'custom_note' => ['This is a test comment'],
                '_internal_flag' => ['hidden_value']
            ]
        ];
        
        if (!isset($meta_data[$comment_id])) {
            return $key ? ($single ? '' : []) : [];
        }
        
        if ($key) {
            $value = isset($meta_data[$comment_id][$key]) ? $meta_data[$comment_id][$key] : [];
            return $single ? (isset($value[0]) ? $value[0] : '') : $value;
        }
        
        return $meta_data[$comment_id];
    }
}

if (!function_exists('get_term_meta')) {
    function get_term_meta($term_id, $key = '', $single = false) {
        $meta_data = [
            1 => [
                'color' => ['#ff0000'],
                'icon' => ['fa-star'],
                'priority' => ['10'],
                '_term_order' => ['5']
            ]
        ];
        
        if (!isset($meta_data[$term_id])) {
            return $key ? ($single ? '' : []) : [];
        }
        
        if ($key) {
            $value = isset($meta_data[$term_id][$key]) ? $meta_data[$term_id][$key] : [];
            return $single ? (isset($value[0]) ? $value[0] : '') : $value;
        }
        
        return $meta_data[$term_id];
    }
}

if (!function_exists('maybe_unserialize')) {
    function maybe_unserialize($data) {
        if (is_serialized($data)) {
            return @unserialize($data);
        }
        return $data;
    }
}

if (!function_exists('is_serialized')) {
    function is_serialized($data, $strict = true) {
        if (!is_string($data)) {
            return false;
        }
        $data = trim($data);
        if ('N;' === $data) {
            return true;
        }
        if (strlen($data) < 4) {
            return false;
        }
        if (':' !== $data[1]) {
            return false;
        }
        if ($strict) {
            $lastc = substr($data, -1);
            if (';' !== $lastc && '}' !== $lastc) {
                return false;
            }
        } else {
            $semicolon = strpos($data, ';');
            $brace = strpos($data, '}');
            if (false === $semicolon && false === $brace) {
                return false;
            }
            if (false !== $semicolon && $semicolon < 3) {
                return false;
            }
            if (false !== $brace && $brace < 4) {
                return false;
            }
        }
        $token = $data[0];
        switch ($token) {
            case 's':
                if ($strict) {
                    if ('"' !== substr($data, -2, 1)) {
                        return false;
                    }
                } elseif (false === strpos($data, '"')) {
                    return false;
                }
            case 'a':
            case 'O':
                return (bool) preg_match("/^{$token}:[0-9]+:/s", $data);
            case 'b':
            case 'i':
            case 'd':
                $end = $strict ? '$' : '';
                return (bool) preg_match("/^{$token}:[0-9.E+-]+;$end/", $data);
        }
        return false;
    }
}

// Test functions
function test_user_meta() {
    echo "<h3>User Meta Test (User ID: 1)</h3>";
    $raw = get_user_meta(1);
    $meta = [];
    
    foreach ($raw as $k => $vals) {
        $meta[$k] = [
            'key' => $k,
            'raw_values' => $vals,
            'single_value' => isset($vals[0]) ? maybe_unserialize($vals[0]) : null,
            'multiple_values' => array_map('maybe_unserialize', $vals),
            'count' => count($vals),
            'is_single' => count($vals) === 1,
            'processed_value' => count($vals) === 1 ? maybe_unserialize($vals[0]) : array_map('maybe_unserialize', $vals)
        ];
    }
    
    echo "<pre>" . print_r($meta, true) . "</pre>";
}

function test_comment_meta() {
    echo "<h3>Comment Meta Test (Comment ID: 1)</h3>";
    $raw = get_comment_meta(1);
    $meta = [];
    
    foreach ($raw as $k => $vals) {
        $meta[$k] = [
            'key' => $k,
            'raw_values' => $vals,
            'single_value' => isset($vals[0]) ? maybe_unserialize($vals[0]) : null,
            'multiple_values' => array_map('maybe_unserialize', $vals),
            'count' => count($vals),
            'is_single' => count($vals) === 1,
            'processed_value' => count($vals) === 1 ? maybe_unserialize($vals[0]) : array_map('maybe_unserialize', $vals)
        ];
    }
    
    echo "<pre>" . print_r($meta, true) . "</pre>";
}

function test_term_meta() {
    echo "<h3>Term Meta Test (Term ID: 1)</h3>";
    $raw = get_term_meta(1);
    $meta = [];
    
    foreach ($raw as $k => $vals) {
        $meta[$k] = [
            'key' => $k,
            'raw_values' => $vals,
            'single_value' => isset($vals[0]) ? maybe_unserialize($vals[0]) : null,
            'multiple_values' => array_map('maybe_unserialize', $vals),
            'count' => count($vals),
            'is_single' => count($vals) === 1,
            'processed_value' => count($vals) === 1 ? maybe_unserialize($vals[0]) : array_map('maybe_unserialize', $vals)
        ];
    }
    
    echo "<pre>" . print_r($meta, true) . "</pre>";
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Meta Display Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #333; }
        h3 { color: #666; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
        pre { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Meta Display Test</h1>
    <p>Testing meta value display functionality for user, comment, and term meta.</p>
    
    <?php
    try {
        test_user_meta();
        echo '<p class="success">✅ User meta test completed successfully</p>';
    } catch (Exception $e) {
        echo '<p class="error">❌ User meta test failed: ' . $e->getMessage() . '</p>';
    }
    
    try {
        test_comment_meta();
        echo '<p class="success">✅ Comment meta test completed successfully</p>';
    } catch (Exception $e) {
        echo '<p class="error">❌ Comment meta test failed: ' . $e->getMessage() . '</p>';
    }
    
    try {
        test_term_meta();
        echo '<p class="success">✅ Term meta test completed successfully</p>';
    } catch (Exception $e) {
        echo '<p class="error">❌ Term meta test failed: ' . $e->getMessage() . '</p>';
    }
    ?>
    
    <h3>Test Summary</h3>
    <p>Jika semua test menampilkan data meta dengan struktur yang benar (termasuk processed_value, single_value, multiple_values), maka perbaikan sudah berhasil.</p>
    
    <h3>Expected Structure</h3>
    <p>Setiap meta key harus memiliki struktur:</p>
    <ul>
        <li><strong>key</strong>: nama meta key</li>
        <li><strong>raw_values</strong>: array nilai mentah</li>
        <li><strong>single_value</strong>: nilai pertama (unserialize)</li>
        <li><strong>multiple_values</strong>: semua nilai (unserialize)</li>
        <li><strong>count</strong>: jumlah nilai</li>
        <li><strong>is_single</strong>: boolean apakah hanya 1 nilai</li>
        <li><strong>processed_value</strong>: nilai yang diproses untuk tampilan</li>
    </ul>
</body>
</html>