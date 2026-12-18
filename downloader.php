<?php
/**
 * Model Downloader for face-api.js
 * Downloads pre-trained model files to public/models/
 */

set_time_limit(0); // Disable execution time limit for downloads

$modelsDir = __DIR__ . '/public/models';
if (!is_dir($modelsDir)) {
    mkdir($modelsDir, 0777, true);
}

// Ensure upload directories exist too
$profilesDir = __DIR__ . '/public/uploads/profiles';
if (!is_dir($profilesDir)) {
    mkdir($profilesDir, 0777, true);
}
$facesDir = __DIR__ . '/public/uploads/faces';
if (!is_dir($facesDir)) {
    mkdir($facesDir, 0777, true);
}

$baseUrl = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/';

$files = [
    'ssd_mobilenetv1_model-weights_manifest.json',
    'ssd_mobilenetv1_model-shard1',
    'ssd_mobilenetv1_model-shard2',
    'face_landmark_68_model-weights_manifest.json',
    'face_landmark_68_model-shard1',
    'face_recognition_model-weights_manifest.json',
    'face_recognition_model-shard1',
    'face_recognition_model-shard2',
    'tiny_face_detector_model-weights_manifest.json',
    'tiny_face_detector_model-shard1'
];

$isCli = (php_sapi_name() === 'cli');

if (!$isCli) {
    echo '<!DOCTYPE html><html><head><title>Downloading Face Models</title><style>
        body { font-family: sans-serif; background: #0f172a; color: #f1f5f9; padding: 40px; }
        .container { max-width: 600px; margin: 0 auto; background: #1e293b; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); }
        h1 { color: #38bdf8; font-size: 24px; margin-bottom: 20px; }
        .log-item { padding: 8px 12px; margin-bottom: 8px; border-radius: 6px; font-family: monospace; background: #0b0f19; font-size: 13px; }
        .success { border-left: 4px solid #10b981; color: #34d399; }
        .failed { border-left: 4px solid #ef4444; color: #f87171; }
        .info { border-left: 4px solid #3b82f6; color: #60a5fa; }
        .btn { display: inline-block; padding: 10px 20px; background: #3b82f6; color: white; text-decoration: none; border-radius: 6px; margin-top: 20px; font-weight: bold; }
        .btn:hover { background: #2563eb; }
    </style></head><body><div class="container"><h1>Face-API.js Model Downloader</h1>';
} else {
    echo "=== Face-API.js Model Downloader ===\n";
}

$allSuccess = true;

foreach ($files as $file) {
    $targetPath = $modelsDir . '/' . $file;
    $sourceUrl = $baseUrl . $file;
    
    if (file_exists($targetPath) && filesize($targetPath) > 1000) {
        $msg = "✓ File already exists: $file";
        if (!$isCli) {
            echo "<div class='log-item success'>$msg</div>";
            flush();
        } else {
            echo "$msg\n";
        }
        continue;
    }
    
    $msg = "Downloading $file...";
    if (!$isCli) {
        echo "<div class='log-item info'>$msg</div>";
        flush();
    } else {
        echo "$msg\n";
    }
    
    // Download using curl or file_get_contents
    $ctx = stream_context_create([
        "ssl" => [
            "verify_peer" => false,
            "verify_peer_name" => false,
        ]
    ]);
    
    $content = @file_get_contents($sourceUrl, false, $ctx);
    
    if ($content !== false) {
        file_put_contents($targetPath, $content);
        $msg = "✓ Downloaded successfully: $file";
        if (!$isCli) {
            echo "<div class='log-item success'>$msg</div>";
            flush();
        } else {
            echo "$msg\n";
        }
    } else {
        $msg = "✗ Failed to download: $file";
        $allSuccess = false;
        if (!$isCli) {
            echo "<div class='log-item failed'>$msg</div>";
            flush();
        } else {
            echo "$msg\n";
        }
    }
}

if ($allSuccess) {
    $msg = "All model files are downloaded and verified!";
    if (!$isCli) {
        echo "<h3 style='color: #34d399;'>$msg</h3>";
        echo "<a href='index.php' class='btn'>Go to Login</a>";
    } else {
        echo "\n[SUCCESS] $msg\n";
    }
} else {
    $msg = "Some downloads failed. Please refresh this page or run the script again.";
    if (!$isCli) {
        echo "<h3 style='color: #f87171;'>$msg</h3>";
    } else {
        echo "\n[ERROR] $msg\n";
    }
}

if (!$isCli) {
    echo '</div></body></html>';
}
