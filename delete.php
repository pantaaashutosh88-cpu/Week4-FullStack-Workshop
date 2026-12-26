<?php

require_once 'connect.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT * FROM Courses WHERE CourseID = :id"
);

$stmt->execute(['id' => $id]);

$course = $stmt->fetch();

if (!$course) {
    exit('Course not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        $stmt = $pdo->prepare(
            "DELETE FROM Courses WHERE CourseID = :id"
        );

        $stmt->execute(['id' => $id]);
        if (!empty($course['CourseImage'])) {

    $path = __DIR__ . '/uploads/' . basename($course['CourseImage']);

    if (is_file($path)) {
        unlink($path);
    }
}

        header('Location: index.php');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'Could not delete the course.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<main class="form-container">

<h1>Delete Course</h1>

<?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<p>
    Are you sure you want to delete
    <strong>
        <?= htmlspecialchars($course['CourseTitle'], ENT_QUOTES, 'UTF-8') ?>
    </strong>?
</p>

<form method="POST">

<button type="submit">Yes, Delete</button>

<a href="index.php">Cancel</a>

</form>

</main>

</body>
</html>