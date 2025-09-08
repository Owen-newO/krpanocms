<?php
session_start();
require_once 'config.php';

// ✅ Require login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: manage.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);

// ✅ Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars($_POST['title']);
    $subtitle = htmlspecialchars($_POST['subtitle']);
    $places = htmlspecialchars($_POST['places']);
    $barangay = htmlspecialchars($_POST['barangay']);

    // ✅ Update DB
    $stmt = $conn->prepare("UPDATE scenes SET title=?, subtitle=?, places=?, barangay=? WHERE id=?");
    $stmt->bind_param("ssssi", $title, $subtitle, $places, $barangay, $id);
    $stmt->execute();
    $stmt->close();

    // ✅ Get image_path from DB (to extract image name)
    $stmt = $conn->prepare("SELECT image_path FROM scenes WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row) {
        die("❌ Scene not found in DB");
    }

    // ✅ Extract clean scene name from image filename
    $scene_name = str_replace(' ', '_', pathinfo($row['image_path'], PATHINFO_FILENAME));

    // ✅ Update tour.xml
    $xml_file = __DIR__ . '/tour.xml';
    $xml_contents = file_get_contents($xml_file);

// 1. Get old <scene> opening tag
$scene_open_pattern = '/<scene name="' . preg_quote($scene_name, '/') . '"[^>]*>/i';
if (preg_match($scene_open_pattern, $xml_contents, $match)) {
    $old_opening = $match[0];

    // 2. Keep the old thumburl (don’t overwrite)
    $thumburl = '';
    if (preg_match('/thumburl="([^"]+)"/i', $old_opening, $tMatch)) {
        $thumburl = $tMatch[1];
    }

    // 3. Build new opening tag but reuse old thumburl
    $new_scene_open = '<scene name="' . $scene_name . '" ' .
                      'title="' . htmlspecialchars($title, ENT_QUOTES) . '" ' .
                      'onstart="panos();" ' .
                      'subtitle="' . htmlspecialchars($subtitle, ENT_QUOTES) . '" ' .
                      'places="' . htmlspecialchars($places, ENT_QUOTES) . '" ' .
                      'barangay="' . htmlspecialchars($barangay, ENT_QUOTES) . '" ' .
                      'thumburl="' . $thumburl . '">';

    // 4. Replace only the opening line
    $xml_contents = preg_replace($scene_open_pattern, $new_scene_open, $xml_contents, 1);
    file_put_contents($xml_file, $xml_contents);
}
$layer_pattern = '/<layer[^>]*linkedscene="' . preg_quote($scene_name, '/') . '"[^>]*>/i';

if (preg_match($layer_pattern, $xml_contents, $m)) {
    $old_layer = $m[0];
    $new_layer = $old_layer;

    // helper function to update one attribute
    $updateAttr = function ($tag, $attr, $value) {
        $value = htmlspecialchars($value, ENT_QUOTES);
        if (preg_match('/\b' . preg_quote($attr, '/') . '="[^"]*"/i', $tag)) {
            return preg_replace('/\b' . preg_quote($attr, '/') . '="[^"]*"/i', $attr . '="' . $value . '"', $tag);
        } else {
            return preg_replace('/>$/', ' ' . $attr . '="' . $value . '">', $tag);
        }
    };

    // ✅ update only these
    $new_layer = $updateAttr($new_layer, 'title', $title);
    $new_layer = $updateAttr($new_layer, 'subtitle', $subtitle);
    $new_layer = $updateAttr($new_layer, 'places', $places);
    $new_layer = $updateAttr($new_layer, 'barangay', $barangay);

    // Replace in XML
    $xml_contents = str_replace($old_layer, $new_layer, $xml_contents);
    file_put_contents($xml_file, $xml_contents);
}
    header("Location: manage.php?msg=updated");
    exit;
}
// ✅ Load scene data
$stmt = $conn->prepare("SELECT * FROM scenes WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$scene = $result->fetch_assoc();
$stmt->close();

if (!$scene) {
    die("❌ Scene not found");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Scene</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 30px auto; }
        input,  textarea  { display: block; width: 100%; margin-bottom: 10px; padding: 8px; }
        select { display: block; width: 102%; margin-bottom: 10px; padding: 8px; }
        button { padding: 10px 20px; }
        a.button { padding: 6px 12px; background: #007BFF; color: #fff; text-decoration: none; border-radius: 4px; }
        a.delete { background: #dc3545; }
        a.button:hover { opacity: 0.8; }
    </style>
</head>
<body>
    <?php
// derive clean scene name from the image_path
$sceneNameClean = str_replace(' ', '_', pathinfo($scene['image_path'], PATHINFO_FILENAME));
$current_barangay = $scene['barangay']; 
?>
    <h2>✏ Edit Scene: <?= htmlspecialchars($sceneNameClean) ?></h2>
    <form method="POST">
        <input type="text" name="title" value="<?= htmlspecialchars($scene['title']) ?>" required>
        <input type="text" name="subtitle" value="<?= htmlspecialchars($scene['subtitle']) ?>" required>
        <input type="text" name="places" value="<?= htmlspecialchars($scene['places']) ?>" required>
        <label for="barangay">Barangay</label>
            <select name="barangay" id="barangay" required>
            <option value="abucayan" <?= ($current_barangay == 'abucayan') ? 'selected' : '' ?>>Abucayan</option>
            <option value="aliwanay" <?= ($current_barangay == 'aliwanay') ? 'selected' : '' ?>>Aliwanay</option>
            <option value="arpili" <?= ($current_barangay == 'arpili') ? 'selected' : '' ?>>Arpili</option>
            <option value="baliwagan" <?= ($current_barangay == 'baliwagan') ? 'selected' : '' ?>>Baliwagan</option>
            <option value="bayong" <?= ($current_barangay == 'bayong') ? 'selected' : '' ?>>Bayong</option>
            <option value="biasong" <?= ($current_barangay == 'biasong') ? 'selected' : '' ?>>Biasong</option>
            <option value="buanoy" <?= ($current_barangay == 'buanoy') ? 'selected' : '' ?>>Buanoy</option>
            <option value="cabagdalan" <?= ($current_barangay == 'cabagdalan') ? 'selected' : '' ?>>Cabagdalan</option>
            <option value="cabasiangan" <?= ($current_barangay == 'cabasiangan') ? 'selected' : '' ?>>Cabasiangan</option>
            <option value="cambuhawe" <?= ($current_barangay == 'cambuhawe') ? 'selected' : '' ?>>Cambuhawe</option>
            <option value="cantibas" <?= ($current_barangay == 'cantibas') ? 'selected' : '' ?>>Cantibas</option>
            <option value="cantuod" <?= ($current_barangay == 'cantuod') ? 'selected' : '' ?>>Cantuod</option>
            <option value="duangan" <?= ($current_barangay == 'duangan') ? 'selected' : '' ?>>Duangan</option>
            <option value="gaas" <?= ($current_barangay == 'gaas') ? 'selected' : '' ?>>Gaas</option>
            <option value="ginatilan" <?= ($current_barangay == 'ginatilan') ? 'selected' : '' ?>>Ginatilan</option>
            <option value="hingatmonan" <?= ($current_barangay == 'hingatmonan') ? 'selected' : '' ?>>Hingatmonan</option>
            <option value="lamesa" <?= ($current_barangay == 'lamesa') ? 'selected' : '' ?>>Lamesa</option>
            <option value="liki" <?= ($current_barangay == 'liki') ? 'selected' : '' ?>>Liki</option>
            <option value="luca" <?= ($current_barangay == 'luca') ? 'selected' : '' ?>>Luca</option>
            <option value="matun-og" <?= ($current_barangay == 'matun-og') ? 'selected' : '' ?>>Matun-og</option>
            <option value="nangka" <?= ($current_barangay == 'nangka') ? 'selected' : '' ?>>Nangka</option>
            <option value="pondol" <?= ($current_barangay == 'pondol') ? 'selected' : '' ?>>Pondol</option>
            <option value="prenza" <?= ($current_barangay == 'prenza') ? 'selected' : '' ?>>Prenza</option>
            <option value="singsing" <?= ($current_barangay == 'singsing') ? 'selected' : '' ?>>Singsing</option>
            <option value="santacruz" <?= ($current_barangay == 'santacruz') ? 'selected' : '' ?>>Santa Cruz-Santo Niño</option>
            <option value="sunog" <?= ($current_barangay == 'sunog') ? 'selected' : '' ?>>Sunog</option>
            <option value="vito" <?= ($current_barangay == 'vito') ? 'selected' : '' ?>>Vito</option>
            </select>
            <p>
        <button type="submit">💾 Save Changes</button>
    </form>
    <p><a href="manage.php" class="button">⬅ Back to Manage</a></p>
</body>
</html>
