<?php

$host = "localhost";
$dbname = "visit_ethiopia";
$username = "root";
$password = "";

try {

    $dbconnection = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $dbconnection->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $dbconnection->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

    $dbconnection->setAttribute(
        PDO::ATTR_EMULATE_PREPARES,
        false
    );

} catch (PDOException $e) {

    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please try again later.");

}