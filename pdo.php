<?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=gspi-protrack-3139302425", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
//$pdo = new PDO("mysql:host=mysql.us.stackcp.com:56522;dbname=gspi-protrack-3139302425", "gspi-web", "e[v#=cRnV:Ra", [
//    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
//    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
//]);