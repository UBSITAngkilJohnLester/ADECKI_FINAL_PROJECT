<?php
	require_once "../auth.php";
	require_once "../dbconn.php";
	require_once "../search_helper.php";

	require_developer();

	$role        = $_SESSION['ROLE'];
	$username    = $_SESSION['NAME'];
	$isDeveloper = true;

	$devID = $_SESSION['DEVELOPER_ID'];

	// Games: this developer's only, plus whatever is typed in the search bar
	[$f, $where, $params] = game_filter($_GET);
	array_unshift($where, "DeveloperID = ?");
	array_unshift($params, $devID);

	$sql = "SELECT game.*, s.avg_rating, s.review_count
	        FROM game
	        LEFT JOIN (SELECT GameID, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
	                   FROM review GROUP BY GameID) s ON s.GameID = game.GameID
	        WHERE " . implode(" AND ", $where) . " ORDER BY " . GAME_SORTS[$f['sort']][1];
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
	$games = $stmt->fetchAll();

	// Reviews: only for this developer's games, optionally one rating
	$rating  = (int)($_GET['rating'] ?? 0);
	$rSql    = "SELECT g.GameTitle, t.TesterUsername, r.rating, r.feedback, r.playtime, r.Bugreport
	            FROM review r
	            JOIN game g   ON g.GameID = r.GameID
	            JOIN tester t ON t.TesterID = r.TesterID
	            WHERE g.DeveloperID = ?";
	$rParams = [$devID];
	if ($rating >= 1 && $rating <= 5) {
		$rSql .= " AND r.rating = ?";
		$rParams[] = $rating;
	}
	$rSql .= " ORDER BY r.reviewID DESC";
	$stmt = $pdo->prepare($rSql);
	$stmt->execute($rParams);
	$reviews = $stmt->fetchAll();

	// ----- Audience stats: testers who reviewed this developer's games -----
	$base = "FROM review r
	         JOIN game g   ON g.GameID = r.GameID
	         JOIN tester t ON t.TesterID = r.TesterID
	         WHERE g.DeveloperID = ?";

	$stmt = $pdo->prepare(
		"SELECT COUNT(*) AS total,
		        COUNT(DISTINCT r.TesterID) AS testers,
		        ROUND(AVG(r.rating), 1) AS avg_rating,
		        SUM(r.Bugreport <> '') AS bugs,
		        SEC_TO_TIME(ROUND(AVG(TIME_TO_SEC(r.playtime)))) AS avg_time
		 $base");
	$stmt->execute([$devID]);
	$summary = $stmt->fetch();

	$stmt = $pdo->prepare(
		"SELECT t.Gender AS label, COUNT(DISTINCT t.TesterID) AS c $base GROUP BY t.Gender ORDER BY c DESC");
	$stmt->execute([$devID]);
	$byGender = $stmt->fetchAll();

	$stmt = $pdo->prepare(
		"SELECT CASE WHEN t.Age < 18 THEN '17 and under'
		             WHEN t.Age < 25 THEN '18-24'
		             WHEN t.Age < 35 THEN '25-34'
		             ELSE '35 and up' END AS label,
		        COUNT(DISTINCT t.TesterID) AS c
		 $base GROUP BY label ORDER BY label");
	$stmt->execute([$devID]);
	$byAge = $stmt->fetchAll();

	$stmt = $pdo->prepare(
		"SELECT t.GenrePreferences AS label, COUNT(DISTINCT t.TesterID) AS c
		 $base GROUP BY t.GenrePreferences ORDER BY c DESC LIMIT 5");
	$stmt->execute([$devID]);
	$byGenre = $stmt->fetchAll();

	$genderNames  = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];
	$totalTesters = max(1, (int)$summary['testers']);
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
	<link rel="stylesheet" href="dev_style.css">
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
			<div class="section-head">
				<h2>Games</h2>
				<a class="btn sm" href="insert_game.php">Add Game</a>
			</div>

			<?php game_filter_form($f); ?>

			<div class="table-wrap">
			<table class="data">
				<thead>
					<tr><th>Title</th><th>Genre</th><th>Released</th><th>Platform</th><th>Rating</th><th>Actions</th></tr>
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
						<td>
							<a class="btn sm" href="update_game.php?id=<?= (int)$row['GameID'] ?>">Edit</a>
							<a class="btn sm" href="delete_game.php?id=<?= (int)$row['GameID'] ?>">Delete</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		</section>

		<section class="section">
			<div class="section-head"><h2>Reviews</h2></div>

			<form method="get" class="filters">
				<?php keep_params(['rating']); ?>
				<select name="rating">
					<option value="">All ratings</option>
					<?php for ($i = 5; $i >= 1; $i--): ?>
						<option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?>★</option>
					<?php endfor; ?>
				</select>
				<button type="submit">Filter</button>
			</form>

			<div class="table-wrap">
			<table class="data">
				<thead>
					<tr><th>Game</th><th>Tester</th><th>Rating</th><th>Feedback</th><th>Playtime</th><th>Bug Report</th></tr>
				</thead>
				<tbody>
				<?php if (!$reviews): ?>
					<tr><td colspan="6" class="empty">No reviews found.</td></tr>
				<?php endif; ?>
				<?php foreach ($reviews as $row): ?>
					<tr>
						<td><?= e($row['GameTitle']) ?></td>
						<td><?= e($row['TesterUsername']) ?></td>
						<td><?= (int)$row['rating'] ?>★</td>
						<td class="wrap"><?= e($row['feedback']) ?></td>
						<td><?= e($row['playtime']) ?></td>
						<td class="wrap"><?= e($row['Bugreport']) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		</section>

		<section class="section">
			<div class="section-head"><h2>Audience Stats</h2></div>

			<?php if (!(int)$summary['total']): ?>
				<p class="empty">Stats appear once testers review your games.</p>
			<?php else: ?>
				<div class="stat-cards">
					<div class="stat-card"><div class="num"><?= (int)$summary['testers'] ?></div><div class="lbl">Testers</div></div>
					<div class="stat-card"><div class="num"><?= (int)$summary['total'] ?></div><div class="lbl">Reviews</div></div>
					<div class="stat-card"><div class="num"><?= e($summary['avg_rating']) ?>★</div><div class="lbl">Avg rating</div></div>
					<div class="stat-card"><div class="num"><?= (int)$summary['bugs'] ?></div><div class="lbl">Bug reports</div></div>
					<div class="stat-card"><div class="num"><?= e($summary['avg_time']) ?></div><div class="lbl">Avg playtime</div></div>
				</div>

				<div class="stats-grid">
					<div>
						<h3>BY GENDER</h3>
						<table class="data">
							<tbody>
							<?php foreach ($byGender as $r): ?>
								<tr><td><?= e($genderNames[$r['label']] ?? $r['label']) ?></td><td><?= (int)$r['c'] ?> (<?= round($r['c'] / $totalTesters * 100) ?>%)</td></tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<div>
						<h3>BY AGE</h3>
						<table class="data">
							<tbody>
							<?php foreach ($byAge as $r): ?>
								<tr><td><?= e($r['label']) ?></td><td><?= (int)$r['c'] ?> (<?= round($r['c'] / $totalTesters * 100) ?>%)</td></tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<div>
						<h3>TOP GENRES TESTERS PLAY</h3>
						<table class="data">
							<tbody>
							<?php foreach ($byGenre as $r): ?>
								<tr><td><?= e($r['label']) ?></td><td><?= (int)$r['c'] ?> (<?= round($r['c'] / $totalTesters * 100) ?>%)</td></tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			<?php endif; ?>
		</section>
	</main>
</body>
</html>