<?php
/**
 * favicon.php — Smart Favicon Loader (View Layer Helper)
 *
 * WHY: This utility automatically searches for a favicon in a prioritized order
 * and injects the appropriate <link> tag into the HTML <head>. It uses the file's
 * last-modified Unix timestamp for cache-busting, ensuring that any new icon
 * takes effect immediately without manual browser cache clears.
 *
 * If included at the very top of index.php (before any output), it uses PHP's
 * output buffering to intercept the output and seamlessly inject the tag into the
 * <head> section right before </head>, keeping index.php clean.
 *
 * Code to add to index.php:
 * require_once __DIR__ . '/favicon.php';
 */

// Define the prioritized list of icon files and their corresponding MIME types
$favicon_options = [
    'favicon.ico'  => 'image/x-icon',
    'favicon.png'  => 'image/png',
    'icon.png'     => 'image/png',
    'bookmark.png' => 'image/png',
    'favicon.jpg'  => 'image/jpeg',
    'icon.jpg'     => 'image/jpeg',
    'bookmark.jpg' => 'image/jpeg',
];

$favicon_tag = '';

// Seek the first icon image that exists in the prioritized order
foreach ($favicon_options as $file => $mime) {
    $filepath = __DIR__ . '/' . $file;
    if (file_exists($filepath)) {
        // Cache-busting: resolve modification time as a query version suffix
        $version = filemtime($filepath);
        
        // Resolve root-relative web path to the icon file (extremely robust for URLs)
        $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $base_path = ($script_dir === '/') ? '' : $script_dir;
        $web_path = $base_path . '/' . $file;
        
        // Define relation attribute (apple-touch-icon for bookmark, shortcut icon for .ico, icon for others)
        if (strpos($file, 'bookmark') !== false) {
            $rel = 'apple-touch-icon';
        } elseif (strpos($file, '.ico') !== false) {
            $rel = 'shortcut icon';
        } else {
            $rel = 'icon';
        }
        
        // Build the HTML link tag
        $favicon_tag = '<link rel="' . $rel . '" type="' . $mime . '" href="' . $web_path . '?v=' . $version . '">';
        break;
    }
}

// Inject the favicon tag if we found an existing icon file
if ($favicon_tag !== '') {
    // If headers haven't been sent yet, register an output buffer callback to inject into <head>
    if (!headers_sent()) {
        ob_start(function($buffer) use ($favicon_tag) {
            // Find the closing head tag and inject our favicon tag right before it with proper indentation
            if (stripos($buffer, '</head>') !== false) {
                return preg_replace('/(<\/head>)/i', '    ' . $favicon_tag . "\n$1", $buffer, 1);
            }
            return $buffer;
        });
    } else {
        // Fallback: If headers are already sent, echo the tag directly
        echo '    ' . $favicon_tag . "\n";
    }
}
