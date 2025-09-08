<?php
require_once 'config.php';
session_start();
require 'vendor/autoload.php';

use Aws\S3\S3Client;

$s3 = new S3Client([
    'region'  => 'ap-southeast-1',
    'version' => 'latest',
    'credentials' => [
        'key'    => "YOUR_AWS_ACCESS_KEY",
        'secret' => "YOUR_AWS_SECRET_KEY",
    ]
]);

$bucket = "your-vtour-bucket";
$key = "panos/$sceneName/".basename($_FILES['pano']['name']);

// Upload pano to S3
$s3->putObject([
    'Bucket' => $bucket,
    'Key'    => $key,
    'SourceFile' => $_FILES['pano']['tmp_name'],
    'ACL'    => 'public-read'
]);

// ✅ Make sure user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    die('❌ You must be logged in.');
}

$timeout = 1800; // 1800 seconds = 30 minutes

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    header("Location: index.php?msg=session_expired");
    exit;
}

// update activity
$_SESSION['last_activity'] = time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $scene_name = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['scene_name']);
    $scene_name .= '_' . date('Ymd_His');
    $title = htmlspecialchars($_POST['title']);
    $subtitle = htmlspecialchars($_POST['subtitle']);
    $places = htmlspecialchars($_POST['places']);
    $barangay = htmlspecialchars($_POST['barangay']);

    // Check file
    if (!isset($_FILES['pano_image']) || $_FILES['pano_image']['error'] !== UPLOAD_ERR_OK) {
        die('❌ Upload failed. Make sure you selected a file.');
    }

    // Create folder for this scene
    $upload_dir = __DIR__ . '/panos/' . $scene_name;
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

    // Save original pano image
    $tmp_name = $_FILES['pano_image']['tmp_name'];
    $orig_name = basename($_FILES['pano_image']['name']);
    $uploaded_path = $upload_dir . '/' . $orig_name;
    move_uploaded_file($tmp_name, $uploaded_path);

    // Call krpano to tile the panorama
    $cmd = (@"C:\laragon\www\balamban-cms\krpanotools\krpanotools.exe makepano -config=C:\laragon\www\balamban-cms\krpanotools/templates/vtour-multires.config \"$uploaded_path\"");
    echo $cmd;
    exec($cmd, $output, $result);
    if ($result !== 0) {
        die("❌ krpano tiling failed:\n<pre>" . implode("\n", $output) . "</pre>");
    }
    $xmlContent="";
    $origname = pathinfo($orig_name, PATHINFO_FILENAME);
    
$clean = str_replace(' ', '_', $origname);
    $generatedfile = "panos/{$scene_name}/vtour/tour.xml";
echo $generatedfile;
$sceneName = "";
        if (file_exists($generatedfile)) {
        $xmlContent = file_get_contents($generatedfile);
        $xml = simplexml_load_string($xmlContent);

echo "\n xmlconset" . $xmlContent;

$all = "";
        if ($xml === false) {
            echo "Failed to parse XML.";
        } else {
            // Example: list all scenes
            foreach ($xml->scene as $scene) {
                echo "\nScene name: " . (string)$scene['name'] . PHP_EOL;
                echo "\nScene thumburl: " . (string)$scene['thumburl'] . PHP_EOL;
                
                
                $sceneName = (string)$scene['name'] . PHP_EOL;

                
                
            }  
           foreach ($scene->image->cube as $cube) {
            echo "cube url: " . (string)$cube['url'] . PHP_EOL;
            echo "cube multires: " . (string)$cube['multires'] . PHP_EOL;

            $all = $all.'
		<control bouncinglimits="calc:image.cube ? true : false" />

		<view hlookat="0.0" vlookat="0.0" fovtype="MFOV" fov="120" maxpixelzoom="2.0" fovmin="70" fovmax="140" limitview="auto" />

		<image>
			<cube url="panos/'.$scene_name.'/vtour/'.(string)$cube['url'] . PHP_EOL.'" multires="'. (string)$cube['multires'] . PHP_EOL.'" />
		</image>
';
        }
        }
    } else {
        echo "File not found: $generatedfile";
    }

// Regex: find <scene name="scene_xxx"> ... </scene>
if (preg_match('/<scene[^>]*name="' . preg_quote($sceneName, '/') . '"[^>]*>(.*?)<\/scene>/is', $xmlContent, $match)) {
    $sceneBlock = $match[1]; // inner content of <scene>...</scene>

    // Now extract everything from <control ...> up to </image>
    if (preg_match('/(<control.*<\/image>)/is', $sceneBlock, $innerMatch)) {
        $result = $innerMatch[1];
        echo $result;
    }
}
    // Build <scene> XML
    $scene_xml = "\n<scene name=\"{$clean}\" title=\"{$title}\" onstart=\"panos();\"\n" .
                 " subtitle=\"{$subtitle}\" places=\"{$places}\" barangay=\"{$barangay}\"\n" .
                 " thumburl=\"panos/{$scene_name}/vtour/panos/{$clean}.tiles/thumb.jpg\">\n" .
                 $all.
                 "</scene>\n";

    // Append to tour.xml
    $xml_file = __DIR__ . '/tour.xml';
    if (!file_exists($xml_file)) {
        die("❌ tour.xml not found");
    }

    $xml_contents = file_get_contents($xml_file);
    if (strpos($xml_contents, '</krpano>') === false) {
        die("❌ Invalid tour.xml format: Missing </krpano>");
    }

     // ✅ Also add a <layer> inside scrollarea1
    $scene_name_upper = strtoupper($origname);
    $layer_xml = "\n<layer name=\"{$scene_name}\" url=\"panos/{$scene_name}/vtour/panos/{$clean}.tiles/thumb.jpg\" " .
                 "width.desktop=\"99%\" width.mobile=\"99%\" width.tablet=\"320\" height=\"prop\" " .
                 "bgcolor=\"0xffffff\" bgroundedge=\"35\" alpha=\"1\" bgalpha=\"1\" flowspacing=\"5\" " .
                 "keep=\"true\" scale=\".495\" isFilterbrgy=\"true\" linkedscene=\"{$clean}\" " .
                 "barangay=\"{$barangay}\" enabled=\"true\" onclick=\"navigation();filter_init();\">\n" .
                 "    <layer type=\"text\" text=\"{$scene_name_upper}\" width=\"100%\" autoheight=\"true\" " .
                 "align=\"bottom\" bgcolor=\"0x000000\" bgalpha=\"0\" " .
                 "css=\"color:#FFFFFF; font-size:300%; font-family:Arial; padding-left:20px; text-align:bottom;\"/>\n" .
                 "</layer>";

    $pattern = '/(<layer name="scrollarea1"[^>]*>\s*<layer[^>]*>)/';
    if (preg_match($pattern, $xml_contents)) {
        $xml_contents = preg_replace($pattern, "$1\n" . $layer_xml, $xml_contents, 1);
    } else {
        die("❌ scrollarea1 not found in tour.xml");
    }

    // ✅ Save back tour.xml
    file_put_contents($xml_file, $xml_contents);


    // Inject before closing tag
    $new_xml = str_replace('</krpano>', $scene_xml . "</krpano>", $xml_contents);
    file_put_contents($xml_file, $new_xml);

    echo "<p>✅ Scene '{$scene_name}' added successfully!</p>";
    echo "<a href='index.php'>Back to Upload</a>";
} else {
    die('❌ Invalid request');
}
$stmt = $conn->prepare("INSERT INTO scenes (scene_name, title, subtitle, places, barangay, image_path) VALUES (?, ?, ?, ?, ?, ?)");
$image_path = "panos/{$scene_name}/" . $orig_name;
$stmt->bind_param("ssssss", $scene_name, $title, $subtitle, $places, $barangay, $image_path);
$stmt->execute();
$stmt->close();
