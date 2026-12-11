<?php
    require_once "../auth.php";
    require_once "../dbconn.php";

    require_tester();

    $testerID = $_SESSION['TESTER_ID'];
    $reviewID = (int)($_POST['reviewID'] ?? $_GET['id'] ?? 0);

    // Load the review only if it belongs to this tester
    $stmt = $pdo->prepare(
        "SELECT r.*, g.GameTitle
         FROM review r
         JOIN game g ON g.GameID = r.GameID
         WHERE r.reviewID = ? AND r.TesterID = ?");
    $stmt->execute([$reviewID, $testerID]);
    $review = $stmt->fetch();

    if (!$review) {
        header("Location: index.php");
        exit;
    }

    // split the saved time (HH:MM:SS) into three boxes
    $parts = array_map('intval', explode(':', $review['playtime']));
    $hours = $parts[0] ?? 0;
    $minutes = $parts[1] ?? 0;
    $seconds = $parts[2] ?? 0;

    $rating    = (int)$review['rating'];
    $feedback  = $review['feedback'];
    $bugreport = $review['Bugreport'];
    $message   = "";

    if (isset($_POST['save'])) {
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
                    "UPDATE review
                     SET rating = ?, feedback = ?, playtime = ?, Bugreport = ?
                     WHERE reviewID = ? AND TesterID = ?");
                $stmt->execute([$rating, $feedback, $playtime, $bugreport, $reviewID, $testerID]);
                header("Location: index.php");
                exit;
            } catch (PDOException $ex) {
                $message = "Could not update the review.";
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Review</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jersey+10&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../Dev/dev_style.css">
</head>
<body>
    <main class="card wide">
        <h1>Edit Review</h1>
        <p style="text-align:center; margin-top:-12px;"><?= e($review['GameTitle']) ?></p>

        <?php if ($message): ?><p class="message error"><?= e($message) ?></p><?php endif; ?>

        <form method="post">
            <input type="hidden" name="reviewID" value="<?= $reviewID ?>">

            <div class="row">
                <label for="rating">Rating</label>
                <select id="rating" name="rating" required>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?>★</option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="row">
                <label for="feedback">Feedback</label>
                <textarea id="feedback" name="feedback" rows="4" maxlength="5000" required><?= e($feedback) ?></textarea>
            </div>

            <div class="row">
                <label>Playtime</label>
                <div class="time-inputs">
                    <input type="number" name="playtime_hours" min="0" placeholder="Hrs" value="<?= $hours ?>">
                    :
                    <input type="number" name="playtime_minutes" min="0" max="59" placeholder="Min" value="<?= $minutes ?>">
                    :
                    <input type="number" name="playtime_seconds" min="0" max="59" placeholder="Sec" value="<?= $seconds ?>">
                </div>
            </div>

            <div class="row">
                <label for="bugreport">Bug Report</label>
                <textarea id="bugreport" name="bugreport" rows="3" maxlength="5000" placeholder="Leave blank if none"><?= e($bugreport) ?></textarea>
            </div>

            <div class="actions">
                <button type="submit" name="save">Save</button>
                <a href="index.php" class="btn alt">Cancel</a>
            </div>
        </form>
    </main>
</body>
</html>