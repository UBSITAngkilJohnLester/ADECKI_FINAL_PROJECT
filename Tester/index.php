<?php
	require_once "../auth.php";
	require_once "../dbconn.php";
	require_once "../search_helper.php";

	require_tester();

	$role     = $_SESSION['ROLE'];
	$username = $_SESSION['NAME'];

	// Games: whatever is typed in the search bar
	[$f, $where, $params] = game_filter($_GET);
	$sql = "SELECT game.*, s.avg_rating, s.review_count
	        FROM game
	        LEFT JOIN (SELECT GameID, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
	                   FROM review GROUP BY GameID) s ON s.GameID = game.GameID"
	     . ($where ? " WHERE " . implode(" AND ", $where) : "")
	     . " ORDER BY " . GAME_SORTS[$f['sort']][1];
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
	$games = $stmt->fetchAll();

	// This tester's own reviews
	$stmt = $pdo->prepare(
		"SELECT r.reviewID, r.rating, r.feedback, r.playtime, r.Bugreport, g.GameTitle
		 FROM review r
		 JOIN game g ON g.GameID = r.GameID
		 WHERE r.TesterID = ?
		 ORDER BY r.reviewID DESC");
	$stmt->execute([$_SESSION['TESTER_ID']]);
	$myReviews = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Indie Haus</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Jersey+10&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="../Dev/dev_style.css">
</head>

<body class="dashboard">

	<nav class="navbar">
		<div class="brand">INDIE HAUS</div>
		<a class="nav-logout" href="logout.php">Logout</a>
	</nav>
	<header class="welcome">
		<h1>Welcome, <?= e(strtoupper($role)) ?></h1>
		<p class="who"><?= e($username) ?></p>
	</header>

	<main class="panel">
		<section class="section">
			<div class="section-head"><h2>Games to Test</h2></div>

			<?php game_filter_form($f); ?>

			<div class="table-wrap">
			<table class="data">
				<thead>
					<tr><th>Title</th><th>Genre</th><th>Released</th><th>Platform</th><th>Rating</th><th>Action</th></tr>
				</thead>
				<tbody>
				<?php if (!$games): ?>
					<tr><td colspan="6" class="empty"><?= $f['active'] ? 'No games match your search.' : 'No games yet.' ?></td></tr>
				<?php endif; ?>
				<?php foreach ($games as $row): ?>
					<tr>
						<td><?= e($row['GameTitle']) ?></td>
						<td><?= e($row['Genre']) ?></td>
						<td><?= e($row['DateReleased']) ?></td>
						<td><?= e($row['Platform']) ?></td>
						<td><?= $row['review_count'] ? e($row['avg_rating']) . '★ (' . (int)$row['review_count'] . ')' : 'No reviews' ?></td>
						<td><a class="btn sm" href="insert_review.php?gameid=<?= (int)$row['GameID'] ?>">Review</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		</section>

		<section class="section">
			<div class="section-head"><h2>My Reviews</h2></div>
			<div class="table-wrap">
			<table class="data">
				<thead>
					<tr><th>Game</th><th>Rating</th><th>Feedback</th><th>Playtime</th><th>Bug Report</th><th>Actions</th></tr>
				</thead>
				<tbody>
				<?php if (!$myReviews): ?>
					<tr><td colspan="6" class="empty">You haven't reviewed anything yet.</td></tr>
				<?php endif; ?>
				<?php foreach ($myReviews as $row): ?>
					<tr>
						<td><?= e($row['GameTitle']) ?></td>
						<td><?= (int)$row['rating'] ?>★</td>
						<td class="wrap"><?= e($row['feedback']) ?></td>
						<td><?= e($row['playtime']) ?></td>
						<td class="wrap"><?= e($row['Bugreport']) ?></td>
						<td>
							<a class="btn sm" href="update_review.php?id=<?= (int)$row['reviewID'] ?>">Edit</a>
							<a class="btn sm" href="delete_review.php?id=<?= (int)$row['reviewID'] ?>">Delete</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		</section>
	</main>
</body>
</html>