<?php
    require_once "../auth.php";
    require_once "../dbconn.php";

    require_developer();

    $genres    = ['Adventure','Action','Metroid','RPG','Racing','Strategy','Sim','Horror','Puzzle','Sports'];
    $platforms = ['PC','Xbox','PlayStation','Handheld Game Console','Mobile'];
    $devID     = $_SESSION['DEVELOPER_ID'];
    $gameID    = (int)($_POST['GameID'] ?? $_GET['id'] ?? 0);

    // Load the game only if it belongs to this developer
    $stmt = $pdo->prepare("SELECT * FROM game WHERE GameID = ? AND DeveloperID = ?");
    $stmt->execute([$gameID, $devID]);
    $game = $stmt->fetch();

    if (!$game) {
        header("Location: index.php");
        exit;
    }

    $message = "";

    if (isset($_POST['save'])) {
        $title    = trim($_POST['GameTitle'] ?? '');
        $genre    = $_POST['Genre'] ?? '';
        $platform = $_POST['Platform'] ?? '';
        $released = $_POST['DateReleased'] ?? '';

        // keep what they typed in the form if something is wrong
        $game['GameTitle']    = $title;
        $game['Genre']        = $genre;
        $game['Platform']     = $platform;
        $game['DateReleased'] = $released;

        $d = DateTime::createFromFormat('Y-m-d', $released);
        $dateOk = $d && $d->format('Y-m-d') === $released;

        if ($title === '' || mb_strlen($title) > 50) {
            $message = "Title is required (50 characters max).";
        } else if (!in_array($genre, $genres, true) || !in_array($platform, $platforms, true)) {
            $message = "Pick a valid genre and platform.";
        } else if (!$dateOk) {
            $message = "Enter a valid release date.";
        } else {
            try {
                $stmt = $pdo->prepare(
                    "UPDATE game
                     SET GameTitle = ?, Genre = ?, DateReleased = ?, Platform = ?
                     WHERE GameID = ? AND DeveloperID = ?");
                $stmt->execute([$title, $genre, $released, $platform, $gameID, $devID]);
                header("Location: index.php");
                exit;
            } catch (PDOException $ex) {
                $message = "Could not update the game.";
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Game</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jersey+10&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dev_style.css">
</head>
<body>
    <main class="card">
        <h1>Edit Game</h1>
        <?php if ($message): ?><p class="message error"><?= e($message) ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="GameID" value="<?= $gameID ?>">

            <div class="row">
                <label for="GameTitle">Game Title</label>
                <input type="text" id="GameTitle" name="GameTitle" maxlength="50" value="<?= e($game['GameTitle']) ?>" required>
            </div>
            <div class="row">
                <label for="Genre">Game Genre</label>
                <select id="Genre" name="Genre" required>
                    <?php foreach ($genres as $g): ?>
                        <option value="<?= e($g) ?>" <?= $game['Genre'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row">
                <label for="Platform">Platform</label>
                <select id="Platform" name="Platform" required>
                    <?php foreach ($platforms as $p): ?>
                        <option value="<?= e($p) ?>" <?= $game['Platform'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row">
                <label for="DateReleased">Released</label>
                <input type="date" id="DateReleased" name="DateReleased" value="<?= e($game['DateReleased']) ?>" required>
            </div>
            <div class="actions">
                <button type="submit" name="save">Save</button>
                <a href="index.php" class="btn alt">Cancel</a>
            </div>
        </form>
    </main>
</body>
</html>