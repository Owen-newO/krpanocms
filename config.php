<?php
// config.php

// Change this to a strong password for your CMS login
define('CMS_PASSWORD', 'trythis123');

// Path to krpanotools executable (adjust this path based on your server)
define('KRPANO_TOOLS', '"C:\laragon\www\balamban-cms\krpanotools\krpanotools.exe"');

// Path to the krpano makepano config template
define('KRPANO_TEMPLATE', '"C:\laragon\www\balamban-cms\krpanotools\templates\vtour-multires.config"');
// Database settings for Laragon
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');    // default user in Laragon
define('DB_PASS', '');        // empty password by default
define('DB_NAME', 'balamban_cms');

// Connect to database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("❌ Database connection failed: " . $conn->connect_error);
}
?>
