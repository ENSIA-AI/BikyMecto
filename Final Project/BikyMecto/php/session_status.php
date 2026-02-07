<?php
header("Content-Type: application/json; charset=utf-8");
session_start();

echo json_encode([
  "logged_in" => isset($_SESSION["user_id"]),
  "user_id" => $_SESSION["user_id"] ?? null
]);