<?php

require_once 'connect.php';
require_once 'upload.php';

$errors = [];

$title = '';
$description = '';
$level = 'Beginner';
$length = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $length = trim($_POST['length'] ?? '');

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Enter a valid course title.';
    }

    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Select a valid level.';
    }

    if (filter_var($length, FILTER_VALIDATE_INT) === false || (int)$length < 1) {
        $errors[] = 'Enter a valid course duration.';
    }

    if (!$errors) {

        $stmt = $pdo->prepare(
            "INSERT INTO Courses
            (CourseTitle, CourseDescription, CourseLevel, CourseLength)
            VALUES (:title, :description, :level, :length)"
        );

        $stmt->execute([
            'title' => $title,
            'description' => $description,
            'level' => $level,
            'length' => $length
        ]);

        header('Location: index.php');
        exit;
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<main class="form-container">

<h1>Add New Course</h1>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= e($error) ?></p>
<?php endforeach; ?>

<form method="POST" enctype="multipart/form-data">

<label>Course Title</label>
<input type="text" name="title" maxlength="150"
       value="<?= e($title) ?>" required>

<label>Description</label>
<textarea name="description"><?= e($description) ?></textarea>

<label>Level</label>

<select name="level">

<?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $option): ?>
    <option value="<?= e($option) ?>"
        <?= $level === $option ? 'selected' : '' ?>>
        <?= e($option) ?>
    </option>
<?php endforeach; ?>

</select>

<label>Duration (Weeks)</label>
<input type="number" name="length" min="1"
       value="<?= e($length) ?>" required>

<label for="file">Course Image</label>
<input
    type="file"
    id="file"
    name="file"
    accept="image/jpeg,image/png,image/webp"
>

<button type="submit">Add Course</button>

<a href="index.php">Back</a>

</form>

</main>

</body>
</html>