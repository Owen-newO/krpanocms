<!-- File: index.php -->
<?php
session_start();
require_once 'config.php';


if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['password'] === CMS_PASSWORD) {
$_SESSION['logged_in'] = true;
header('Location: manage.php');
exit;
}
echo '
    <style>
        body { 
            margin: 0;
            font-family: Arial, sans-serif; 
            height: 100vh; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            background: url("background.png") no-repeat center center fixed;
            background-size: cover;
        }
        .login-box {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            width: 300px;
            text-align: center;
        }
        .login-box h2 {
            margin-bottom: 20px;
        }
        .login-box input[type="password"] {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        .login-box button {
            background: #007BFF;
            border: none;
            color: #fff;
            padding: 10px;
            width: 100%;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }
        .login-box button:hover {
            background: #0056b3;
        }
    </style>
    <div class="login-box">
        <h2>🔐 CMS Login</h2>
        <form method="POST">
            <input type="password" name="password" placeholder="Enter password" required />
            <button type="submit">Login</button>
        </form>
    </div>
    ';
exit;
}

?>
<!DOCTYPE html>
<html>
<head>
<title>KRPano CMS Upload</title>
<style>
body { font-family: sans-serif; max-width: 1000px; margin: 30px auto; }
input, textarea  { display: block; width: 100%; margin-bottom: 10px; padding: 8px; }
select { display: block; width: 102%; margin-bottom: 10px; padding: 8px; }
button { padding: 10px 20px; }
a.button { padding: 6px 12px; background: #007BFF; color: #fff; text-decoration: none; border-radius: 4px; }
a.delete { background: #dc3545; }
a.button:hover { opacity: 0.8; }
    </style>
</style>
</head>
<body>
<h2>Upload New Panorama Scene</h2>
<p><a href="manage.php" class="button">⬅ back to manager</a></p>
<form action="process.php" method="POST" enctype="multipart/form-data">
<input type="text" name="scene_name" placeholder="Unique Scene Name (no spaces)" required />
<input type="text" name="title" placeholder="Title" required />
<input type="text" name="subtitle" placeholder="Subtitle" required />
<input type="text" name="places" placeholder="Places" required />
<label for="barangay">Barangay</label>
<select name="barangay" id="barangay" required>
  <option value="">-- Select Barangay --</option>
  <option value="abucayan">Abucayan</option>
  <option value="aliwanay">Aliwanay</option>
  <option value="arpili">Arpili</option>
  <option value="baliwagan">Baliwagan</option>
  <option value="bayong">Bayong</option>
  <option value="biasong">Biasong</option>
  <option value="buanoy">Buanoy</option>
  <option value="cabagdalan">Cabagdalan</option>
  <option value="cabasiangan">Cabasiangan</option>
  <option value="cambuhawe">Cambuhawe</option>
  <option value="cantibas">Cantibas</option>
  <option value="cantuod">Cantuod</option>
  <option value="duangan">Duangan</option>
  <option value="gaas">Gaas</option>
  <option value="ginatilan">Ginatilan</option>
  <option value="hingatmonan">Hingatmonan</option>
  <option value="lamesa">Lamesa</option>
  <option value="liki">Liki</option>
  <option value="luca">Luca</option>
  <option value="matun-og">Matun-og</option>
  <option value="nangka">Nangka</option>
  <option value="pondol">Pondol</option>
  <option value="prenza">Prenza</option>
  <option value="singsing">Singsing</option>
  <option value="santacruz">Santa Cruz-Santo Niño</option>
  <option value="sunog">Sunog</option>
  <option value="vito">Vito</option>
</select>
<input type="file" name="pano_image" accept="image/jpeg,image/png" required />
<button type="submit">Upload & Add Scene</button>
</form>
</body>
</html>

