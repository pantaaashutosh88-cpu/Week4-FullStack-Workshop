<?php

require_once 'connect.php';
require_once 'upload.php';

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

$errors = [];

$title = $course['CourseTitle'];
$description = $course['CourseDescription'];
$level = $course['CourseLevel'];
$length = $course['CourseLength'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $length = trim($_POST['length'] ?? '');

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Enter a valid title.';
    }

    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Select a valid level.';
    }

    if (
        filter_var($length, FILTER_VALIDATE_INT) === false ||
        (int)$length < 1
    ) {
        $errors[] = 'Enter a valid duration.';
    }

    if (!$errors) {

        $image = uploadCourseImage($errors);

        if (!$errors) {

            try {

                $stmt = $pdo->prepare(
                    "UPDATE Courses
                     SET CourseTitle = :title,
                         CourseDescription = :description,
                         CourseLevel = :level,
                         CourseLength = :length,
                         CourseImage = COALESCE(:image, CourseImage)
                     WHERE CourseID = :id"
                );

                $stmt->execute([
                    'title' => $title,
                    'description' => $description,
                    'level' => $level,
                    'length' => $length,
                    'image' => $image,
                    'id' => $id
                ]);

                if (
                    $image !== null &&
                    !empty($course['CourseImage'])
                ) {

                    $old = __DIR__ . '/uploads/' .
                        basename($course['CourseImage']);

                    if (is_file($old)) {
                        unlink($old);
                    }
                }

                header('Location: index.php');
                exit;

            } catch (PDOException $e) {

                if ($image !== null) {
                    @unlink(__DIR__ . '/uploads/' . $image);
                }

                error_log($e->getMessage());

                $errors[] = 'Unable to update course.';
            }
        }
    }
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<main class="form-container">

    <h1>Edit Course</h1>

    <?php foreach ($errors as $error): ?>

        <p class="error">
            <?= e($error) ?>
        </p>

    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">

        <label for="title">Course Title</label>

        <input
            type="text"
            id="title"
            name="title"
            maxlength="150"
            value="<?= e($title) ?>"
            required
        >

        <label for="description">Description</label>

        <textarea
            id="description"
            name="description"
        ><?= e($description) ?></textarea>

        <label for="level">Level</label>

        <select id="level" name="level">

            <?php foreach (
                ['Beginner', 'Intermediate', 'Advanced'] as $option
            ): ?>

                <option
                    value="<?= e($option) ?>"
                    <?= $level === $option ? 'selected' : '' ?>
                >
                    <?= e($option) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label for="length">Duration (Weeks)</label>

        <input
            type="number"
            id="length"
            name="length"
            min="1"
            value="<?= e($length) ?>"
            required
        >

        <label for="file">Replace Course Image</label>

        <input
            type="file"
            id="file"
            name="file"
            accept="image/jpeg,image/png,image/webp"
        >

        <?php if (!empty($course['CourseImage'])): ?>

            <p>Current Course Image:</p>

            <img
                src="uploads/<?= e(rawurlencode($course['CourseImage'])) ?>"
                alt="Current course image"
                style="max-width: 200px; border-radius: 8px;"
            >

        <?php endif; ?>

        <button type="submit">
            Save Changes
        </button>

        <a href="index.php">
            Cancel
        </a>

    </form>

</main>

</body>
</html>