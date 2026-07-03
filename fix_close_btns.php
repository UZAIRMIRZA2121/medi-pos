<?php
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('c:\xampp\htdocs\medi-pos\resources\views'));
foreach($files as $file) {
    if($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        $newContent = preg_replace('/(<button[^>]*class=\"[^\"]*(?:modal-close|close-btn|btn-danger btn-sm)[^\"]*\"[^>]*>)(\s*)<\/button>/', '$1&times;</button>', $content);
        // Also fix the cases where they still have Ã— or ×
        $newContent = str_replace('>Ã—<', '>&times;<', $newContent);
        $newContent = str_replace('>×<', '>&times;<', $newContent);

        if($content !== $newContent) {
            file_put_contents($file->getPathname(), $newContent);
            echo "Fixed " . $file->getFilename() . "\n";
        }
    }
}
