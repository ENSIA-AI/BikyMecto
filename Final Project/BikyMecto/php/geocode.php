<?php
header("Content-Type: application/json; charset=utf-8");

$q = trim($_GET["q"] ?? "");
if ($q === "") {
  http_response_code(400);
  echo json_encode(["error" => "Missing q"]);
  exit;
}

$url = "https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" . urlencode($q);

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 10,
  CURLOPT_HTTPHEADER => [
    "Accept: application/json",
    "User-Agent: BikyMectoLocal/1.0 (localhost)"
  ],
]);

$res = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($res === false || $code >= 400) {
  http_response_code(500);
  echo json_encode(["error" => "Geocode failed", "details" => $err ?: $res]);
  exit;
}

echo $res;
