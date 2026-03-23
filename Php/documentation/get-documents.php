<?php
// Get List of Documents - Now includes generated documentation
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'generate-documentation.php';

$docsDir = __DIR__ . '/documents';
$generator = new DocumentationGenerator();
$allDocs = $generator->getAllDocuments();

$documents = [];

// First, add all generated documentation (14 files)
foreach ($allDocs as $doc) {
    $documents[] = [
        'filename' => $doc['id'] . '_' . str_replace(' ', '_', $doc['name']) . '.pdf',
        'docId' => $doc['id'],
        'name' => $doc['name'],
        'category' => $doc['category'],
        'size' => $doc['size'],
        'pages' => $doc['pages'],
        'version' => $doc['version'],
        'uploadedDate' => date('M d, Y', strtotime($doc['date'])),
        'description' => $doc['description'] ?? '',
        'isGenerated' => true
    ];
}

// Then, add any uploaded physical files
if (is_dir($docsDir)) {
    $files = scandir($docsDir);
    
    foreach ($files as $file) {
        if ($file === '.' || $file === '..' || $file === 'README.md' || strpos($file, '.') === 0) {
            continue;
        }

        $filePath = $docsDir . '/' . $file;
        
        if (is_file($filePath)) {
            $parts = explode('_', $file, 2);
            $docId = $parts[0];
            
            // Check if this doc ID already exists in generated list
            $exists = false;
            foreach ($documents as $existing) {
                if ($existing['docId'] === $docId) {
                    $exists = true;
                    break;
                }
            }
            
            if (!$exists) {
                $documents[] = [
                    'filename' => $file,
                    'docId' => $docId,
                    'name' => str_replace('_', ' ', pathinfo($parts[1] ?? $file, PATHINFO_FILENAME)),
                    'size' => formatBytes(filesize($filePath)),
                    'uploadedDate' => date('M d, Y H:i', filemtime($filePath)),
                    'isGenerated' => false,
                    'isPhysical' => true
                ];
            }
        }
    }
}

// Sort by date (newest first)
usort($documents, function($a, $b) {
    return strtotime($b['uploadedDate']) - strtotime($a['uploadedDate']);
});

echo json_encode($documents);

function formatBytes($bytes) {
    if ($bytes === 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB'];
    $i = floor(log($bytes) / log($k));
    return round($bytes / pow($k, $i), 1) . ' ' . $sizes[$i];
}
?>