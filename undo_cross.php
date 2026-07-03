<?php
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('c:\xampp\htdocs\medi-pos\resources\views'));
foreach($files as $file) {
    if($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        $newContent = str_replace('>&times;<', '><', $content);
        if($content !== $newContent) {
            file_put_contents($file->getPathname(), $newContent);
            echo "Reverted " . $file->getFilename() . "\n";
        }
    }
}
