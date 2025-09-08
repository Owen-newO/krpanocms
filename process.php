<?php
require_once 'config.php';   // contains DB connection
session_start();
require __DIR__ . '/aws/aws-autoloader.php';

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;

// ✅ AWS S3 client
$s3 = new S3Client([
    'region'  => 'ap-southeast-1',
    'version' => 'latest',
    'credentials' => [
        'key'    => "AKIA2KE5YFRRPG7WYD7C",
        'secret' => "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",
    ]
]);

$bucket = "mata.ph";
$root   = "cebu/balamban";   // 👉 root folder for this vtour instance

// ✅ Ensure logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    die('❌ You must be logged in.');
}

// ✅ Session timeout
$timeout = 1800; // 30 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    header("Location: index.php?msg=session_expired");
    exit;
}
$_SESSION['last_activity'] = time();


// ✅ Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Sanitize inputs
    $scene_name = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['scene_name']);
    $scene_name .= '_' . date('Ymd_His'); // timestamped unique
    $title = htmlspecialchars($_POST['title']);
    $subtitle = htmlspecialchars($_POST['subtitle']);
    $places = htmlspecialchars($_POST['places']);
    $barangay = htmlspecialchars($_POST['barangay']);

    // ✅ File check
    if (!isset($_FILES['pano_image']) || $_FILES['pano_image']['error'] !== UPLOAD_ERR_OK) {
        die('❌ Upload failed. Make sure you selected a file.');
    }

    // ✅ Temporary local path (works Windows/Linux)
    $tmp_name   = $_FILES['pano_image']['tmp_name'];
    $orig_name  = basename($_FILES['pano_image']['name']);
    $local_dir  = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $scene_name;
    if (!is_dir($local_dir)) {
        mkdir($local_dir, 0777, true);
    }
    $uploaded_path = $local_dir . DIRECTORY_SEPARATOR . $orig_name;
    move_uploaded_file($tmp_name, $uploaded_path);

    // ✅ Run krpano locally
    // Windows Laragon
    $krpanoExe = "C:\\laragon\\www\\balamban\\cms\\krpanotools\\krpanotools.exe";
    $config    = "C:\\laragon\\www\\balamban\\cms\\krpanotools\\templates\\vtour-multires.config";

    // Linux Lightsail (uncomment if deploying there)
    // $krpanoExe = "/usr/local/bin/krpanotools";
    // $config    = "/usr/local/krpano/templates/vtour-multires.config";

    $cmd = "\"$krpanoExe\" makepano -config=\"$config\" \"$uploaded_path\"";
    exec($cmd, $output, $result);
    if ($result !== 0) {
        die("❌ krpano tiling failed:\n<pre>" . implode("\n", $output) . "</pre>");
    }

    // --- helper function: create a "folder" marker in S3
    function ensureS3Folder($s3, $bucket, $prefix) {
        $s3->putObject([
            'Bucket' => $bucket,
            'Key'    => rtrim($prefix, '/') . '/', // must end with /
            'Body'   => "" // empty file, acts as folder marker
        ]);
    }

    // ✅ Create subfolders before uploading files
    ensureS3Folder($s3, $bucket, "$root/panos/$scene_name");
    ensureS3Folder($s3, $bucket, "$root/panos/$scene_name/vtour");
    ensureS3Folder($s3, $bucket, "$root/panos/$scene_name/vtour/panos");

    // ✅ Upload generated files to S3 under root folder
    $dirIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($local_dir));
    foreach ($dirIterator as $file) {
        if ($file->isFile()) {
            $relativePath = str_replace("\\", "/", substr($file->getPathname(), strlen($local_dir)+1));
            $key = "$root/panos/$scene_name/$relativePath";

            $s3->putObject([
                'Bucket' => $bucket,
                'Key'    => $key,
                'SourceFile' => $file->getPathname()
            ]);
        }
    }

    // ✅ Download or create main tour.xml
    $tourKey = "$root/tour.xml";
    try {
        $result = $s3->getObject([
            'Bucket' => $bucket,
            'Key'    => $tourKey
        ]);
        $xmlContent = (string)$result['Body'];
    } catch (S3Exception $e) {
        if ($e->getAwsErrorCode() === 'NoSuchKey') {
            $xmlContent = "<krpano version=\"1.20\">\n    <layer name=\"scrollarea1\"></layer>\n</krpano>";
            $s3->putObject([
                'Bucket' => $bucket,
                'Key'    => $tourKey,
                'Body'   => $xmlContent
            ]);
        } else {
            throw $e;
        }
    }

    // ✅ Build <scene> block
    $origname = pathinfo($orig_name, PATHINFO_FILENAME);
    $clean = str_replace(' ', '_', $origname);

    $scene_xml = "\n<scene name=\"{$clean}\" title=\"{$title}\" onstart=\"panos();\"\n" .
                 " subtitle=\"{$subtitle}\" places=\"{$places}\" barangay=\"{$barangay}\"\n" .
                 " thumburl=\"panos/{$scene_name}/vtour/panos/{$clean}.tiles/thumb.jpg\">\n" .
                 "    <view hlookat=\"0.0\" vlookat=\"0.0\" fovtype=\"MFOV\" fov=\"120\" maxpixelzoom=\"2.0\" fovmin=\"70\" fovmax=\"140\" limitview=\"auto\" />\n" .
                 "    <image><cube url=\"panos/{$scene_name}/vtour/panos/{$clean}.tiles/%s/l%l/%0v/l%l_%s_%0v_%0h.jpg\" multires=\"true\" /></image>\n" .
                 "</scene>\n";

    // ✅ Build <layer> block
    $scene_name_upper = strtoupper($origname);
    $layer_xml = "\n<layer name=\"{$scene_name}\" url=\"panos/{$scene_name}/vtour/panos/{$clean}.tiles/thumb.jpg\" " .
                 "width.desktop=\"99%\" width.mobile=\"99%\" width.tablet=\"320\" height=\"prop\" " .
                 "bgcolor=\"0xffffff\" bgroundedge=\"35\" alpha=\"1\" bgalpha=\"1\" flowspacing=\"5\" " .
                 "keep=\"true\" scale=\".495\" isFilterbrgy=\"true\" linkedscene=\"{$clean}\" " .
                 "barangay=\"{$barangay}\" enabled=\"true\" onclick=\"navigation();filter_init();\">\n" .
                 "    <layer type=\"text\" text=\"{$scene_name_upper}\" width=\"100%\" autoheight=\"true\" " .
                 "align=\"bottom\" bgcolor=\"0x000000\" bgalpha=\"0\" " .
                 "css=\"color:#FFFFFF; font-size:300%; font-family:Arial; padding-left:20px; text-align:bottom;\"/>\n" .
                 "</layer>\n";

    // ✅ Inject layer inside scrollarea1
    $xml_with_layer = $xmlContent;
    $pattern1 = '/(<layer\s+name="scrollarea1"[^>]*>\s*<layer[^>]*>)/i';
    if (preg_match($pattern1, $xml_with_layer)) {
        $xml_with_layer = preg_replace($pattern1, "$1\n{$layer_xml}", $xml_with_layer, 1);
    } else {
        $pattern2 = '/(<layer\s+name="scrollarea1"[^>]*>)/i';
        if (preg_match($pattern2, $xml_with_layer)) {
            $xml_with_layer = preg_replace($pattern2, "$1\n{$layer_xml}", $xml_with_layer, 1);
        } else {
            die("❌ scrollarea1 not found in tour.xml");
        }
    }

    // ✅ Append new <scene> before </krpano>
    if (strpos($xml_with_layer, '</krpano>') === false) {
        die("❌ Invalid tour.xml");
    }
    $final_xml = str_replace('</krpano>', $scene_xml . "</krpano>", $xml_with_layer);

    // ✅ Upload updated tour.xml back to S3
    $s3->putObject([
        'Bucket' => $bucket,
        'Key'    => $tourKey,
        'Body'   => $final_xml
    ]);

    // ✅ Insert metadata into DB
    $stmt = $conn->prepare("INSERT INTO scenes (scene_name, title, subtitle, places, barangay, image_path) VALUES (?, ?, ?, ?, ?, ?)");
    $image_path = "https://$bucket.s3.ap-southeast-1.amazonaws.com/$root/panos/{$scene_name}/$orig_name";
    $stmt->bind_param("ssssss", $scene_name, $title, $subtitle, $places, $barangay, $image_path);
    $stmt->execute();
    $stmt->close();

    echo "<p>✅ Scene '{$scene_name}' added successfully!</p>";
    echo "<a href='index.php'>Back to Upload</a>";
}
else {
    die('❌ Invalid request');
}
