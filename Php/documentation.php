<?php
// Simple redirector for documentation
// Links backend URL /Php/documentation.php to the employer documentation UI.

// Use absolute path from web root
$target = '../employer/documentation/documentation.html';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Location: ' . $target, true, 302);
exit;

