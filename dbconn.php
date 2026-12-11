<?php
	$host = "localhost";
	$user = "root";
	$pass = "";
	$db = "adecki";
	$charset = "utf8mb4";

	// Tries the normal port first, then the school one, so everyone can use the same file
	$ports = [3306, 3307];

	$attributes = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false
	];

	$showErrors = false;

	$pdo = null;
	$lastError = "";

	foreach ($ports as $port) {
		try {
			$dsn = "mysql:host=$host;dbname=$db;charset=$charset;port=$port";
			$pdo = new PDO($dsn, $user, $pass, $attributes);
			break;
		} catch (PDOException $e) {
			$lastError = $e->getMessage();
		}
	}

	if (!$pdo) {
		error_log("DB connection failed: " . $lastError);
		http_response_code(500);
		die($showErrors
			? "Connection Failed..." . $lastError
			: "Sorry, the system is unavailable right now. Please try again later.");
	}
?>