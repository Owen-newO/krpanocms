<?php
session_start();
require 'config.php'; // ✅ your DB connection

if (!isset($_GET['id'])) {
    die("❌ No scene ID provided.");
}

$id = intval($_GET['id']);

// ✅ Get scene_name from DB (using image filename as base)
$stmt = $conn->prepare("SELECT image_path FROM scenes WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    die("❌ Scene not found in DB");
}

// ✅ Extract scene_name (clean filename)
$scene_name = str_replace(' ', '_', pathinfo($row['image_path'], PATHINFO_FILENAME));

// ✅ Delete from DB
$stmt = $conn->prepare("DELETE FROM scenes WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

// ✅ Delete from tour.xml
$xml_file = __DIR__ . '/tour.xml';
$xml_contents = file_get_contents($xml_file);

// --- delete <scene> block ---
$scene_pattern = '/<scene name="' . preg_quote($scene_name, '/') . '"[\s\S]*?<\/scene>\s*/i';
if (preg_match($scene_pattern, $xml_contents)) {
    $xml_contents = preg_replace($scene_pattern, '', $xml_contents);
}

// --- delete <layer> block that links to this scene ---
$layer_pattern = '/<layer[^>]*linkedscene="' . preg_quote($scene_name, '/') . '"[\s\S]*?<\/layer>\s*/i';
if (preg_match($layer_pattern, $xml_contents)) {
    $xml_contents = preg_replace($layer_pattern, '', $xml_contents);
}

file_put_contents($xml_file, $xml_contents);

header("Location: manage.php?msg=deleted");
exit;

?>
