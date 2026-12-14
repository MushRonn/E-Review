<?php
// Generate or serve a PNG certificate for the authenticated user.
// Provide the certificate ID as `cid`; set `download=1` to download the image.
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../PHP FORM/db_connect.php';

// Development diagnostics.
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (!isset($_SESSION['user_id'])) {
  http_response_code(403);
  exit('Not authorized.');
}

$certId   = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;
$download = isset($_GET['download']) ? (int)$_GET['download'] : 0;
if ($certId <= 0) { http_response_code(400); exit('Missing certificate id.'); }

// Resolve the certificate template and font paths.
$templatePath = realpath(__DIR__ . '/../imgs/certificates/template_participation.png');
$outputDir    = __DIR__ . '/../imgs/certificates/generated/';
$fontNamePath = realpath(__DIR__ . '/../fonts/AlexBrush-Regular.ttf');     // Font used for the recipient name.
$fontTextPath = realpath(__DIR__ . '/../fonts/Merriweather-Regular.ttf'); // Font used for supporting text.

// Load the certificate and its associated user and quiz.
$sql = "
  SELECT c.certificate_id, c.user_id, c.quiz_id, c.score, c.pass_score, c.file_path, c.issued_at, c.status,
         u.fullname, q.title AS quiz_title
  FROM certificates c
  JOIN users u   ON u.user_id = c.user_id
  JOIN quizzes q ON q.quiz_id = c.quiz_id
  WHERE c.certificate_id = ?
  LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $certId);
$stmt->execute();
$res  = $stmt->get_result();
$cert = $res->fetch_assoc();
$stmt->close();

if (!$cert) { http_response_code(404); exit('Certificate not found.'); }
if ((int)$cert['user_id'] !== (int)$_SESSION['user_id'] && !isset($_SESSION['admin_id'])) {
  http_response_code(403); exit('Forbidden.');
}

// Serve the existing certificate image when available.
if (!empty($cert['file_path'])) {
  $abs = realpath(__DIR__ . '/../' . ltrim($cert['file_path'], '/\\'));
  if ($abs && is_file($abs)) {
    // Clear buffered output before sending binary image data.
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: image/png');
    if ($download) {
      header('Content-Disposition: attachment; filename="certificate-'.$cert['certificate_id'].'.png"');
    }
    readfile($abs);
    exit;
  }
}

// Verify the required image and font capabilities before rendering.
if (!extension_loaded('gd')) { http_response_code(500); exit('GD extension is not enabled.'); }
if (!function_exists('imagettftext')) { http_response_code(500); exit('FreeType (imagettftext) is not available.'); }
if (!$templatePath || !is_file($templatePath)) { http_response_code(500); exit('Template image missing.'); }
if (!$fontNamePath || !is_file($fontNamePath)) { http_response_code(500); exit('Name font missing (AlexBrush-Regular.ttf).'); }
if (!$fontTextPath || !is_file($fontTextPath)) { http_response_code(500); exit('Text font missing (Merriweather-Regular.ttf).'); }

// Set the font search path for Windows environments.
@putenv('GDFONTPATH=' . dirname($fontNamePath));

$img = imagecreatefrompng($templatePath);
if (!$img) { http_response_code(500); exit('Failed to open template PNG.'); }
imagesavealpha($img, true);
imagealphablending($img, true);

$W = imagesx($img);
$H = imagesy($img);

// Certificate text colors.
$ink        = imagecolorallocate($img, 28, 41, 67);   // #1C2943
$inkLighter = imagecolorallocate($img, 60, 72, 96);
$shadow     = imagecolorallocatealpha($img, 0, 0, 0, 80);

// Draw centered text using the supplied baseline coordinate.
$drawCenter = function($im, string $text, string $font, int $size, int $y, int $color, ?int $shadowCol = null, int $shadowOffset = 2) {
  $bbox  = imagettfbbox($size, 0, $font, $text);
  $width = abs($bbox[2] - $bbox[0]);
  $x = (int)((imagesx($im) - $width) / 2);
  if ($shadowCol !== null) {
    imagettftext($im, $size, 0, $x + $shadowOffset, $y + $shadowOffset, $shadowCol, $font, $text);
  }
  imagettftext($im, $size, 0, $x, $y, $color, $font, $text);
};

// Prepare the certificate text.
$name      = trim($cert['fullname'] ?: 'Student');
$presented = 'This certificate is proudly presented to';
$reason    = 'for successfully passing the "' . ($cert['quiz_title'] ?? 'Quiz') . '"';
$issuedAt  = !empty($cert['issued_at']) ? strtotime($cert['issued_at']) : time();
$dateText  = date('F j, Y', $issuedAt);

// Position text relative to the template dimensions.
$presentedY = (int)round($H * 0.38);
$nameY      = (int)round($H * 0.50);
$reasonY    = (int)round($H * 0.62);
$dateY      = (int)round($H * 0.68);

// Reduce the recipient name's font size to fit the available width.
$maxW   = (int)round($W * 0.78);
$size   = max(36, (int)round($H * 0.10));
$min    = max(24, (int)round($H * 0.05));
while ($size >= $min) {
  $b  = imagettfbbox($size, 0, $fontNamePath, $name);
  $tw = abs($b[2] - $b[0]);
  if ($tw <= $maxW) break;
  $size -= 2;
}

// Render the certificate text.
$drawCenter($img, $presented, $fontTextPath, (int)round($H * 0.028), $presentedY, $inkLighter, null, 0);
$drawCenter($img, $name,      $fontNamePath, $size,                     $nameY,      $ink,        $shadow, 2);
$drawCenter($img, $reason,    $fontTextPath, (int)round($H * 0.028),    $reasonY,    $inkLighter, null, 0);
$drawCenter($img, $dateText,  $fontTextPath, (int)round($H * 0.024),    $dateY,      $inkLighter, null, 0);

// Create the output directory when necessary.
if (!is_dir($outputDir)) {
  if (!@mkdir($outputDir, 0755, true) && !is_dir($outputDir)) {
    http_response_code(500);
    exit('Failed to create output directory.');
  }
}

$filename   = 'certificate_' . (int)$cert['certificate_id'] . '.png';
$absOut     = rtrim($outputDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
$publicPath = 'imgs/certificates/generated/' . $filename;

$ok = imagepng($img, $absOut);
imagedestroy($img);

if (!$ok || !is_file($absOut) || filesize($absOut) === 0) {
  http_response_code(500);
  exit('Failed to save PNG (check folder permissions).');
}

// Store the generated image path when it differs from the saved path.
if (empty($cert['file_path']) || $cert['file_path'] !== $publicPath) {
  if ($upd = $conn->prepare("UPDATE certificates SET file_path=? WHERE certificate_id=?")) {
    $upd->bind_param('si', $publicPath, $certId);
    $upd->execute();
    $upd->close();
  }
}

// Clear buffered output before returning the generated image.
if (ob_get_length()) ob_end_clean();
header('Content-Type: image/png');
if ($download) header('Content-Disposition: attachment; filename="'.$filename.'"');
readfile($absOut);
exit;
