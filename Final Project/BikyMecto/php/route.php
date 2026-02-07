<?php
header("Content-Type: application/json; charset=utf-8");

$start = trim($_GET["start"] ?? ""); // "lon,lat"
$end   = trim($_GET["end"] ?? "");   // "lon,lat"

if ($start === "" || $end === "") {
  http_response_code(400);
  echo json_encode(["error" => "Missing start or end"]);
  exit;
}

$url = "https://router.project-osrm.org/route/v1/driving/$start;$end?overview=full&geometries=geojson";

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
  echo json_encode(["error" => "Route failed", "details" => $err ?: $res]);
  exit;
}

echo $res;
