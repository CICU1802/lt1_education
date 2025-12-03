<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apache Configuration Check</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h1 { color: #333; }
        h2 {
            color: #666;
            border-bottom: 2px solid #ddd;
            padding-bottom: 10px;
            margin-top: 30px;
        }
        .check-item {
            background: white;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .status {
            font-weight: bold;
            font-size: 18px;
        }
        .ok { color: #28a745; }
        .warning { color: #ffc107; }
        .error { color: #dc3545; }
        .info { color: #17a2b8; }
        pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 3px;
            overflow-x: auto;
        }
        .action {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <h1>🔍 Apache Configuration Check</h1>
    <p>This page helps diagnose Apache configuration issues for the LT1 Education project.</p>

    <?php
    // Check 1: mod_rewrite
    echo '<div class="check-item">';
    echo '<h2>1. mod_rewrite Module</h2>';
    
    $modRewriteEnabled = false;
    if (function_exists('apache_get_modules')) {
        $modules = apache_get_modules();
        $modRewriteEnabled = in_array('mod_rewrite', $modules);
        
        if ($modRewriteEnabled) {
            echo '<p class="status ok">✅ mod_rewrite is ENABLED</p>';
        } else {
            echo '<p class="status error">❌ mod_rewrite is DISABLED</p>';
            echo '<div class="action">';
            echo '<strong>Action Required:</strong><br>';
            echo '1. Open: <code>C:\\xampp\\apache\\conf\\httpd.conf</code><br>';
            echo '2. Find: <code>#LoadModule rewrite_module modules/mod_rewrite.so</code><br>';
            echo '3. Remove the <code>#</code> to uncomment it<br>';
            echo '4. Save and restart Apache from XAMPP Control Panel';
            echo '</div>';
        }
    } else {
        echo '<p class="status warning">⚠️ Cannot detect (function apache_get_modules not available)</p>';
        echo '<p class="info">This is normal for some server configurations. Check manually in httpd.conf.</p>';
    }
    echo '</div>';

    // Check 2: .htaccess file
    echo '<div class="check-item">';
    echo '<h2>2. .htaccess File</h2>';
    
    $htaccessPath = __DIR__ . '/.htaccess';
    if (file_exists($htaccessPath)) {
        echo '<p class="status ok">✅ .htaccess file EXISTS</p>';
        echo '<p><strong>Location:</strong> <code>' . $htaccessPath . '</code></p>';
        
        $htaccessContent = file_get_contents($htaccessPath);
        if (strpos($htaccessContent, 'RewriteEngine On') !== false) {
            echo '<p class="status ok">✅ RewriteEngine directive found</p>';
        } else {
            echo '<p class="status warning">⚠️ RewriteEngine directive not found</p>';
        }
        
        echo '<details><summary>View .htaccess content</summary>';
        echo '<pre>' . htmlspecialchars($htaccessContent) . '</pre>';
        echo '</details>';
    } else {
        echo '<p class="status error">❌ .htaccess file NOT FOUND</p>';
        echo '<div class="action">';
        echo '<strong>Action Required:</strong><br>';
        echo 'Create <code>.htaccess</code> file in <code>public/</code> folder with this content:<br>';
        echo '<pre>&lt;IfModule mod_rewrite.c&gt;
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^ index.php [QSA,L]
&lt;/IfModule&gt;</pre>';
        echo '</div>';
    }
    echo '</div>';

    // Check 3: Server Info
    echo '<div class="check-item">';
    echo '<h2>3. Server Information</h2>';
    
    echo '<p><strong>Document Root:</strong></p>';
    echo '<pre>' . ($_SERVER['DOCUMENT_ROOT'] ?? 'Not set') . '</pre>';
    
    echo '<p><strong>Script Filename:</strong></p>';
    echo '<pre>' . ($_SERVER['SCRIPT_FILENAME'] ?? 'Not set') . '</pre>';
    
    echo '<p><strong>Script Name:</strong></p>';
    echo '<pre>' . ($_SERVER['SCRIPT_NAME'] ?? 'Not set') . '</pre>';
    
    echo '<p><strong>Request URI:</strong></p>';
    echo '<pre>' . ($_SERVER['REQUEST_URI'] ?? 'Not set') . '</pre>';
    
    echo '<p><strong>PHP Version:</strong></p>';
    echo '<pre>' . PHP_VERSION . '</pre>';
    
    echo '<p><strong>Server Software:</strong></p>';
    echo '<pre>' . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . '</pre>';
    
    echo '</div>';

    // Check 4: Project Structure
    echo '<div class="check-item">';
    echo '<h2>4. Project Structure</h2>';
    
    $projectRoot = dirname(__DIR__);
    echo '<p><strong>Project Root:</strong> <code>' . $projectRoot . '</code></p>';
    
    $requiredFiles = [
        'public/index.php' => 'Front controller',
        'app/Core/Router.php' => 'Router class',
        'routes/web.php' => 'Route configuration',
        'app/Http/Controllers/Teacher/GradeController.php' => 'Grade controller',
    ];
    
    foreach ($requiredFiles as $file => $description) {
        $fullPath = $projectRoot . '/' . $file;
        if (file_exists($fullPath)) {
            echo '<p class="ok">✅ ' . $file . ' <span class="info">(' . $description . ')</span></p>';
        } else {
            echo '<p class="error">❌ ' . $file . ' NOT FOUND</p>';
        }
    }
    echo '</div>';

    // Check 5: URL Helper Test
    echo '<div class="check-item">';
    echo '<h2>5. URL Helper Functions</h2>';
    
    require_once dirname(__DIR__) . '/app/Helpers/url_helper.php';
    
    echo '<p><strong>app_base_path():</strong></p>';
    echo '<pre>' . app_base_path() . '</pre>';
    
    echo '<p><strong>app_base_url():</strong></p>';
    echo '<pre>' . app_base_url() . '</pre>';
    
    echo '<p><strong>url_for(\'teacher/grades/save-grade\'):</strong></p>';
    $testUrl = url_for('teacher/grades/save-grade');
    echo '<pre>' . $testUrl . '</pre>';
    
    echo '<p class="info">💡 AJAX requests should use this URL: <code>' . $testUrl . '</code></p>';
    echo '</div>';

    // Check 6: Route Test
    echo '<div class="check-item">';
    echo '<h2>6. Route Configuration Check</h2>';
    
    $routesFile = dirname(__DIR__) . '/routes/web.php';
    if (file_exists($routesFile)) {
        $routes = require $routesFile;
        
        $targetRoute = '/teacher/grades/save-grade';
        if (isset($routes['POST'][$targetRoute])) {
            echo '<p class="status ok">✅ POST route <code>' . $targetRoute . '</code> is DEFINED</p>';
            echo '<p><strong>Handler:</strong> <code>' . $routes['POST'][$targetRoute]['handler'] . '</code></p>';
            echo '<p><strong>Middleware:</strong> <code>' . implode(', ', $routes['POST'][$targetRoute]['middleware']) . '</code></p>';
        } else {
            echo '<p class="status error">❌ POST route <code>' . $targetRoute . '</code> NOT FOUND</p>';
            echo '<div class="action">Check routes/web.php for POST routes section.</div>';
        }
    } else {
        echo '<p class="status error">❌ routes.php not found</p>';
    }
    echo '</div>';

    // Check 7: Test Rewrite
    echo '<div class="check-item">';
    echo '<h2>7. Rewrite Test</h2>';
    
    $currentUrl = 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    $testUrl = str_replace('check-config.php', 'test-rewrite', $currentUrl);
    
    echo '<p>Click the link below to test if URL rewriting works:</p>';
    echo '<p><a href="' . $testUrl . '" target="_blank">Test Rewrite: ' . $testUrl . '</a></p>';
    
    echo '<p class="info">💡 If you see "404 Not Found" from Apache, mod_rewrite or AllowOverride is not working.</p>';
    echo '<p class="info">💡 If you see PHP error from Router, rewriting IS working (that\'s good!).</p>';
    echo '</div>';

    // Summary
    echo '<div class="check-item">';
    echo '<h2>📋 Summary & Next Steps</h2>';
    
    if ($modRewriteEnabled && file_exists($htaccessPath)) {
        echo '<p class="status ok">✅ Configuration looks good!</p>';
        echo '<p>If you still get 404 errors:</p>';
        echo '<ol>';
        echo '<li>Check <code>AllowOverride All</code> in <code>httpd.conf</code></li>';
        echo '<li>Restart Apache</li>';
        echo '<li>Clear browser cache (Ctrl+Shift+R)</li>';
        echo '<li>Check Apache error log: <code>C:\\xampp\\apache\\logs\\error.log</code></li>';
        echo '</ol>';
    } else {
        echo '<p class="status warning">⚠️ Configuration issues detected</p>';
        echo '<p>Follow the action items above to fix them.</p>';
    }
    
    echo '<hr>';
    echo '<p><strong>For detailed troubleshooting, see:</strong> <code>AJAX_404_FIX.md</code></p>';
    echo '</div>';
    ?>

    <style>
        details { margin: 10px 0; }
        summary {
            cursor: pointer;
            padding: 10px;
            background: #e9ecef;
            border-radius: 3px;
            user-select: none;
        }
        summary:hover { background: #dee2e6; }
    </style>
</body>
</html>
