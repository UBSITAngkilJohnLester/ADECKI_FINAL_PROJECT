<?php
	require_once "../auth.php";
	require_once "../dbconn.php";

	require_developer();

	$devID  = $_SESSION['DEVELOPER_ID'];
	$gameID = (int)($_POST['GameID'] ?? $_GET['id'] ?? 0);

	// Only the owner of the game can delete it
	$stmt = $pdo->prepare("SELECT GameID, GameTitle FROM game WHERE GameID = ? AND DeveloperID = ?");
	$stmt->execute([$gameID, $devID]);
	$game = $stmt->fetch();

	if (!$game) {
		header("Location: index.php");
		exit;
	}

	$stmt = $pdo->prepare("SELECT COUNT(*) FROM review WHERE GameID = ?");
	$stmt->execute([$gameID]);
	$reviewCount = (int)$stmt->fetchColumn();

	$message = "";

	if (isset($_POST['confirm'])) {
		try {
			// Delete the reviews and the game together, or neither
			$pdo->beginTransaction();
			$pdo->prepare("DELETE FROM review WHERE GameID = ?")->execute([$gameID]);
			$pdo->prepare("DELETE FROM game WHERE GameID = ? AND DeveloperID = ?")->execute([$gameID, $devID]);
			$pdo->commit();
			header("Location: index.php");
			exit;
		} catch (PDOException $ex) {
			if ($pdo->inTransaction()) { $pdo->rollBack(); }
			$message = "Could not delete the game.";
		}
	}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Delete Game</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Jersey+10&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="dev_style.css">
</head>
<body>
	<main class="card">
		<h1>Delete Game</h1>
		<?php if ($message): ?><p class="message error"><?= e($message) ?></p><?php endif; ?>

		<p style="text-align:center;">
			Delete <strong><?= e($game['GameTitle']) ?></strong>?<br>
			<?php if ($reviewCount > 0): ?>
				This will also delete its <?= $reviewCount ?> review<?= $reviewCount == 1 ? '' : 's' ?>.
			<?php else: ?>
				It has no reviews.
			<?php endif; ?>
			<br>This cannot be undone.
		</p>

		<form method="post">
			<input type="hidden" name="GameID" value="<?= $gameID ?>">
			<div class="actions">
				<button type="submit" name="confirm" class="danger">Delete</button>
				<a href="index.php" class="btn alt">Cancel</a>
			</div>
		</form>
	</main>
</body>
</html>