

require_once 'config.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
if ($_POST['password'] !== CMS_PASSWORD) {
die('Invalid password');
}


$scene_name = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['scene_name']);
$title = htmlspecialchars($_POST['title']);
$subtitle = htmlspecialchars($_POST['subtitle']);
$places = htmlspecialchars($_POST['places']);
$barangay = htmlspecialchars($_POST['barangay']);


if (!isset($_FILES['pano']) || $_FILES['pano']['error'] !== UPLOAD_ERR_OK) {
die('Upload failed');
}


$upload_dir = __DIR__ . '/panos/' . $scene_name;
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);


$tmp_name = $_FILES['pano']['tmp_name'];
$orig_name = basename($_FILES['pano']['name']);
$uploaded_path = $upload_dir . '/' . $orig_name;
move_uploaded_file($tmp_name, $uploaded_path);

echo KRPANO_TOOLS . " makepano -config=" . KRPANO_TEMPLATE . " " . $uploaded_path;
// Run krpano tools to convert to tiles
$vtour_path = $upload_dir . '/vtour';
$cmd = escapeshellcmd(KRPANO_TOOLS . " makepano -config=" . KRPANO_TEMPLATE . " " . $uploaded_path);
exec($cmd, $output, $result);
if ($result !== 0) {
die("krpano tiling failed");
}


// Generate scene XML



$scene_name_upper = strtoupper($scene_name);

// ✅ Create layer XML
$layer_xml = "\n<layer name=\"{$scene_name}\" url=\"panos/{$scene_name}/vtour/thumbnails/panorama.tiles/thumb.jpg\" "
    . "width.desktop=\"99%\" width.mobile=\"99%\" width.tablet=\"320\" height=\"prop\" "
    . "bgcolor=\"0xffffff\" bgroundedge=\"35\" alpha=\"1\" bgalpha=\"1\" flowspacing=\"5\" "
    . "keep=\"true\" scale=\".495\" isFilterbrgy=\"true\" linkedscene=\"scene_{$scene_name}\" "
    . "barangay=\"{$barangay}\" enabled=\"true\" onclick=\"navigation();filter_init();\">\n"
    . "    <layer type=\"text\" text=\"{$scene_name_upper}\" width=\"100%\" autoheight=\"true\" "
    . "align=\"bottom\" bgcolor=\"0x000000\" bgalpha=\"0\" "
    . "css=\"color:#FFFFFF; font-size:300%; font-family:Arial; padding-left:20px; text-align:bottom;\"/>\n"
    . "</layer>\n";

// ✅ Insert layer inside scrollarea1
$pattern = '/(<layer name="scrollarea1"[^>]*>)/';

if (preg_match($pattern, $xml_contents)) {
    $xml_contents = preg_replace($pattern, "$1\n" . $layer_xml, $xml_contents, 1);
    file_put_contents($xml_file, $xml_contents);
} else {
    die("❌ scrollarea1 not found in tour.xml");
}


// Append to tour.xml
$xml_file = __DIR__ . '/tour.xml';
$xml_contents = file_get_contents($xml_file);
$xml_contents = str_replace('</krpano>', $scene_xml . "</krpano>", $xml_contents);
file_put_contents($xml_file, $xml_contents);


echo "<p>✅ Scene added successfully!</p><a href='index.php'>Back</a>";
} else {
die('Invalid request');
}