<?php
	require_once "../auth.php";
	require_once "../dbconn.php";

	require_tester();

	$testerID = $_SESSION['TESTER_ID'];
	$reviewID = (int)($_POST['reviewID'] ?? $_GET['id'] ?? 0);

	// Only the tester who wrote the review can delete it
	$stmt = $pdo->prepare(
		"SELECT r.reviewID, r.rating, g.GameTitle
		 FROM review r
		 JOIN game g ON g.GameID = r.GameID
		 WHERE r.reviewID = ? AND r.TesterID = ?");
	$stmt->execute([$reviewID, $testerID]);
	$review = $stmt->fetch();

	if (!$review) {
		header("Location: index.php");
		exit;
	}

	$message = "";

	if (isset($_POST['confirm'])) {
		try {
			$stmt = $pdo->prepare("DELETE FROM review WHERE reviewID = ? AND TesterID = ?");
			$stmt->execute([$reviewID, $testerID]);
			header("Location: index.php");
			exit;
		} catch (PDOException $ex) {
			$message = "Could not delete the review.";
		}
	}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Delete Review</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Jersey+10&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="../Dev/dev_style.css">
</head>
<body>
	<main class="card">
		<h1>Delete Review</h1>
		<?php if ($message): ?><p class="message error"><?= e($message) ?></p><?php endif; ?>

		<p style="text-align:center;">
			Delete your <?= (int)$review['rating'] ?>★ review of<br>
			<strong><?= e($review['GameTitle']) ?></strong>?<br>
			This cannot be undone.
		</p>

		<form method="post">
			<input type="hidden" name="reviewID" value="<?= $reviewID ?>">
			<div class="actions">
				<button type="submit" name="confirm" class="danger">Delete</button>
				<a href="index.php" class="btn alt">Cancel</a>
			</div>
		</form>
	</main>
</body>
</html>