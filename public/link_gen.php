<?php
// link_storage.php (run by visiting it in browser once, then delete)
$target = __DIR__ . '/storage/app/public';
$link = __DIR__ . '/public/storage';
if (!file_exists($link)) {
    symlink($target, $link);
    echo "symlink created";
} else {
    echo "already exists";
}
