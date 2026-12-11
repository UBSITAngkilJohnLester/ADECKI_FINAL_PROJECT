<?php
	require_once "../auth.php";
	require_once "../dbconn.php";

	require_tester();

	// Game ID comes from the link (GET) or the hidden field after posting (POST)
	$GameID = (int)($_POST['gameid'] ?? $_GET['gameid'] ?? 0);

	$gameStmt = $pdo->prepare("SELECT GameTitle FROM game WHERE GameID = ?");
	$gameStmt->execute([$GameID]);
	$game = $gameStmt->fetch();

	if (!$game) {
		header("Location: index.php");  // no valid game chosen
		exit;
	}

	$message = "";

	if (isset($_POST['post'])) {
		$rating    = (int)($_POST['rating'] ?? 0);
		$feedback  = trim($_POST['feedback'] ?? '');
		$bugreport = trim($_POST['bugreport'] ?? '');
		$hours     = (int)($_POST['playtime_hours'] ?? 0);
		$minutes   = (int)($_POST['playtime_minutes'] ?? 0);
		$seconds   = (int)($_POST['playtime_seconds'] ?? 0);

		if ($rating < 1 || $rating > 5) {
			$message = "Pick a rating from 1 to 5.";
		} else if ($feedback === '') {
			$message = "Please write some feedback.";
		} else if (mb_strlen($feedback) > 5000 || mb_strlen($bugreport) > 5000) {
			$message = "Feedback and bug report must be 5000 characters or less.";
		} else if ($hours < 0 || $minutes < 0 || $minutes > 59 || $seconds < 0 || $seconds > 59) {
			$message = "Playtime is not valid.";
		} else {
			$playtime = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);

			try {
				$stmt = $pdo->prepare(
					"INSERT INTO review (rating, feedback, playtime, GameID, TesterID, Bugreport)
					 VALUES (?, ?, ?, ?, ?, ?)");
				$stmt->execute([$rating, $feedback, $playtime, $GameID, $_SESSION['TESTER_ID'], $bugreport]);
				header("Location: index.php");
				exit;
			} catch (PDOException $ex) {
				$message = "Could not save the review.";
			}
		}
	}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Review <?= e($game['GameTitle']) ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Jersey+10&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="../Dev/dev_style.css">
</head>
<body>
	<main class="card wide">
		<h1>Post a Review</h1>
		<p style="text-align:center; margin-top:-12px;"><?= e($game['GameTitle']) ?></p>

		<?php if ($message): ?><p class="message error"><?= e($message) ?></p><?php endif; ?>

		<form method="post">
			<input type="hidden" name="gameid" value="<?= $GameID ?>">

			<div class="row">
				<label for="rating">Rating</label>
				<select id="rating" name="rating" required>
					<option value="" selected disabled>Rate the Game</option>
					<?php for ($i = 1; $i <= 5; $i++): ?>
						<option value="<?= $i ?>" <?= ((int)($_POST['rating'] ?? 0) === $i) ? 'selected' : '' ?>><?= $i ?>★</option>
					<?php endfor; ?>
				</select>
			</div>

			<div class="row">
				<label for="feedback">Feedback</label>
				<textarea id="feedback" name="feedback" rows="4" maxlength="5000" required><?= e($_POST['feedback'] ?? '') ?></textarea>
			</div>

			<div class="row">
				<label>Playtime</label>
				<div class="time-inputs">
					<input type="number" name="playtime_hours" min="0" placeholder="Hrs" value="<?= e($_POST['playtime_hours'] ?? '') ?>">
					:
					<input type="number" name="playtime_minutes" min="0" max="59" placeholder="Min" value="<?= e($_POST['playtime_minutes'] ?? '') ?>">
					:
					<input type="number" name="playtime_seconds" min="0" max="59" placeholder="Sec" value="<?= e($_POST['playtime_seconds'] ?? '') ?>">
				</div>
			</div>

			<div class="row">
				<label for="bugreport">Bug Report</label>
				<textarea id="bugreport" name="bugreport" rows="3" maxlength="5000" placeholder="Leave blank if none"><?= e($_POST['bugreport'] ?? '') ?></textarea>
			</div>

			<div class="actions">
				<button type="submit" name="post">Post</button>
				<a href="index.php" class="btn alt">Cancel</a>
			</div>
		</form>
	</main>
</body>
</html>