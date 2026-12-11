<?php
// Shared helpers used by every Dev/ and Tester/ page

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (!function_exists('e')) {
	function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

// Sends anyone who isn't a logged-in developer back to the login page
function require_developer(): void {
	if (($_SESSION['ROLE'] ?? '') !== 'Developer' || !isset($_SESSION['DEVELOPER_ID'])) {
		header("Location: ../index.php");
		exit;
	}
}

// Sends anyone who isn't a logged-in tester back to the login page
function require_tester(): void {
	if (($_SESSION['ROLE'] ?? '') !== 'Tester' || !isset($_SESSION['TESTER_ID'])) {
		header("Location: ../index.php");
		exit;
	}
}