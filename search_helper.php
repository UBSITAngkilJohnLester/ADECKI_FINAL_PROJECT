<?php
const GAME_GENRES    = ['Adventure','Action','Metroid','RPG','Racing','Strategy','Sim','Horror','Puzzle','Sports'];
const GAME_PLATFORMS = ['PC','Xbox','PlayStation','Handheld Game Console','Mobile'];
const GAME_SORTS = [
	'title_asc'  => ['Title A-Z',    'GameTitle ASC'],
	'title_desc' => ['Title Z-A',    'GameTitle DESC'],
	'newest'     => ['Newest first', 'DateReleased DESC'],
	'oldest'     => ['Oldest first', 'DateReleased ASC'],
	'rating_desc'  => ['Top rated',     'avg_rating DESC'],
	'reviews_desc' => ['Most reviewed', 'review_count DESC'],
];

if (!function_exists('e')) {
	function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

function clean_date($v) {
	$d = DateTime::createFromFormat('Y-m-d', (string)$v);
	return ($d && $d->format('Y-m-d') === $v) ? $v : '';
}

// Reads the search boxes and builds the WHERE parts for the game list
function game_filter(array $in): array {
	$genre    = $in['genre'] ?? '';
	$platform = $in['platform'] ?? '';
	$sort     = $in['sort'] ?? '';

	$f = [
		'q'        => trim((string)($in['q'] ?? '')),
		'genre'    => in_array($genre, GAME_GENRES, true) ? $genre : '',
		'platform' => in_array($platform, GAME_PLATFORMS, true) ? $platform : '',
		'from'     => clean_date($in['from'] ?? ''),
		'to'       => clean_date($in['to'] ?? ''),
		'sort'     => isset(GAME_SORTS[$sort]) ? $sort : 'title_asc',
	];
	$f['active'] = ($f['q'] !== '' || $f['genre'] !== '' || $f['platform'] !== '' || $f['from'] !== '' || $f['to'] !== '');

	$where = [];
	$params = [];

	if ($f['q'] !== '') {
		// "starts with" search, so the idx_game_title index can be used
		$where[]  = "GameTitle LIKE ?";
		$params[] = addcslashes($f['q'], '%_\\') . '%';
	}
	if ($f['genre'] !== '')    { $where[] = "Genre = ?";          $params[] = $f['genre']; }
	if ($f['platform'] !== '') { $where[] = "Platform = ?";       $params[] = $f['platform']; }
	if ($f['from'] !== '')     { $where[] = "DateReleased >= ?";  $params[] = $f['from']; }
	if ($f['to'] !== '')       { $where[] = "DateReleased <= ?";  $params[] = $f['to']; }

	return [$f, $where, $params];
}

// Keeps other filters in the URL when a different form is submitted
function keep_params(array $skip): void {
	foreach ($_GET as $k => $v) {
		if (!in_array($k, $skip, true) && is_string($v)) {
			echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
		}
	}
}

// The search bar for the games table
function game_filter_form(array $f): void {
	?>
	<form method="get" class="filters">
		<?php keep_params(['q','genre','platform','from','to','sort']); ?>
		<input type="text" name="q" placeholder="Title starts with..." value="<?= e($f['q']) ?>">
		<select name="genre">
			<option value="">All genres</option>
			<?php foreach (GAME_GENRES as $g): ?>
				<option value="<?= e($g) ?>" <?= $f['genre'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
			<?php endforeach; ?>
		</select>
		<select name="platform">
			<option value="">All platforms</option>
			<?php foreach (GAME_PLATFORMS as $p): ?>
				<option value="<?= e($p) ?>" <?= $f['platform'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
			<?php endforeach; ?>
		</select>
		<label class="f">From <input type="date" name="from" value="<?= e($f['from']) ?>"></label>
		<label class="f">To <input type="date" name="to" value="<?= e($f['to']) ?>"></label>
		<select name="sort">
			<?php foreach (GAME_SORTS as $key => $s): ?>
				<option value="<?= e($key) ?>" <?= $f['sort'] === $key ? 'selected' : '' ?>><?= e($s[0]) ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit">Search</button>
		<a class="btn alt sm" href="index.php">Reset</a>
	</form>
	<?php
}