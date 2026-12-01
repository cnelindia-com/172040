<?php
echo "<pre>";

// Path to Laravel root artisan file
$artisanPath = __DIR__ . '/../artisan';

// Check if artisan exists
if (!file_exists($artisanPath)) {
    die("Artisan file not found at $artisanPath");
}

// Run commands via shell
echo "Clearing route cache:\n";
passthru("php $artisanPath route:clear");

echo "\nClearing config cache:\n";
passthru("php $artisanPath config:clear");

echo "\nClearing application cache:\n";
passthru("php $artisanPath cache:clear");

echo "\nClearing view cache:\n";
passthru("php $artisanPath view:clear");

echo "\nDone!";
