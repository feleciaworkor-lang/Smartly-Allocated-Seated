<?php
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $path = $file->getPathname();
        exec('C:\\xampp\\php\\php.exe -l ' . escapeshellarg($path) . ' 2>&1', $output, $status);
        $message = implode("\n", $output);
        $output = [];
        echo $message . "\n";
        if ($status !== 0) {
            exit($status);
        }
    }
}
