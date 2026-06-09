<?php

try {

    $pdo = new PDO(
        "mysql:host=127.0.0.1;dbname=petspa;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );

} catch (PDOException $e) {

    die('Không thể kết nối CSDL: ' . $e->getMessage());

}