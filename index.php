<?php

require_once 'functions.php';
require_once 'connect.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'course_title LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if (in_array($filter, ['Beginner', 'Intermediate', 'Advanced'], true)) {
    $where[] = 'level = :filter';
    $params['filter'] = $filter;
} else {
    $filter = '';
}

$whereSql = $where
    ? ' WHERE ' . implode(' AND ', $where)
    : '';

$count = $pdo->prepare(
    'SELECT COUNT(*) FROM courses' . $whereSql
);

$count->execute($params);

$totalRecords = (int)$count->fetchColumn();

$totalPages = max(1, (int)ceil($totalRecords / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

$sql = 'SELECT * FROM courses'
    . $whereSql
    . ' ORDER BY course_id DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$rows = $stmt->fetchAll();

$featuredCourses = [];

foreach ($rows as $row) {

    $featuredCourses[] = [
        'id' => $row['course_id'],
        'title' => $row['course_title'],
        'description' => $row['description'],
        'image' => $row['image_url'] ?? '',
        'alt' => $row['course_title'],
        'category' => [
            'Label' => 'PROGRAMMING',
            'Level' => $row['level'],
            'Length' => (int)$row['duration_weeks']
        ]
    ];
}

$beginnerCourses = getCoursesByLevel($featuredCourses, 'Beginner');
$courseSummaries = getCourseSummaries($featuredCourses);
$totalWeeks = getTotalWeeks($featuredCourses);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="EduSpace Student Learning Hub">
    <title>EduSpace | Student Learning Hub</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="site-header" id="home">
    <div class="header-inner">

        <a class="brand" href="#home">
            <span class="brand-mark">E</span>

            <span>
                <strong>EduSpace<span class="brand-dot">.</span></strong>
                <small>STUDENT LEARNING HUB</small>
            </span>
        </a>

        <p class="header-message">
            Learn today. Build your tomorrow.
        </p>

    </div>
</header>

<nav class="navbar">
    <div class="nav-inner">

        <a href="#home">Home</a>
        <a href="#courses">Courses</a>
        <a href="add.php">Add Course</a>
        <a href="#resources">Resources</a>
        <a href="#tutorials">Tutorials</a>
        <a href="#about">About</a>
        <a href="#contact">Contact</a>

    </div>
</nav>

<main class="page-layout">

<div class="main-content">

<section class="hero">

    <div class="hero-copy">

        <p class="eyebrow">
            YOUR LEARNING JOURNEY STARTS HERE
        </p>

        <h1>
            Make learning a <span>daily habit.</span>
        </h1>

        <p class="hero-description">
            Explore useful courses, practical tutorials and study resources
            in one friendly place. Learn at your own pace and keep moving forward.
        </p>

        <a class="button" href="#courses">
            Explore courses &rarr;
        </a>

        <div class="hero-note">
            <span class="note-dot"></span>
            Small steps today. Big progress tomorrow.
        </div>

    </div>

    <figure class="hero-figure">

        <img
            src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1100&q=85"
            alt="Learning together"
        >

        <figcaption>
            Learn together, grow together.
        </figcaption>

    </figure>

</section>

<section class="section" id="courses">

    <div class="section-heading">

        <div>
            <p class="eyebrow">START LEARNING</p>
            <h2>Popular courses</h2>
        </div>

        <p>
            Build practical skills with these beginner-friendly topics.
        </p>

    </div>

    <form method="GET" action="index.php" class="search-form">

        <input
            type="search"
            name="q"
            placeholder="Search courses"
            value="<?= e($search) ?>"
        >

        <select name="filter">

            <option value="">All Levels</option>

            <option value="Beginner"
                <?= $filter === 'Beginner' ? 'selected' : '' ?>>
                Beginner
            </option>

            <option value="Intermediate"
                <?= $filter === 'Intermediate' ? 'selected' : '' ?>>
                Intermediate
            </option>

            <option value="Advanced"
                <?= $filter === 'Advanced' ? 'selected' : '' ?>>
                Advanced
            </option>

        </select>

        <button type="submit">
            Search
        </button>

        <a href="index.php">
            Reset
        </a>

    </form>

    <div class="course-grid">

        <?php if (!$featuredCourses): ?>

            <p>No records found.</p>

        <?php endif; ?>

        <?php foreach ($featuredCourses as $course): ?>

        <article class="course-card">

            <?php if ($course['image']): ?>

                <img
                    src="<?= e($course['image']) ?>"
                    alt="<?= e($course['alt']) ?>"
                >

            <?php endif; ?>

            <div class="card-body">

                <span class="tag">
                    <?= e($course['category']['Level']) ?>
                </span>

                <h3>
                    <?= e($course['title']) ?>
                </h3>

                <p>
                    <?= e($course['description']) ?>
                </p>

                <p>
                    Duration:
                    <?= (int)$course['category']['Length'] ?>
                    weeks
                </p>

                <a href="edit.php?id=<?= (int)$course['id'] ?>">
                    Edit
                </a>

                <a href="delete.php?id=<?= (int)$course['id'] ?>">
                    Delete
                </a>

            </div>

        </article>

        <?php endforeach; ?>

    </div>

    <div class="pagination">

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

            <?php

            $url = 'index.php?' . http_build_query([
                'page' => $i,
                'q' => $search,
                'filter' => $filter
            ]);

            ?>

            <a
                href="<?= e($url) ?>"
                class="<?= $page === $i ? 'active' : '' ?>"
            >
                <?= $i ?>
            </a>

        <?php endfor; ?>

    </div>

</section>

<section class="section" id="beginner-courses">

    <div class="section-heading">

        <div>
            <p class="eyebrow">FILTER WITH ARRAY_FILTER</p>
            <h2>Beginner courses</h2>
        </div>

        <p>
            Only the courses at Beginner level are shown here.
        </p>

    </div>

    <div class="course-grid">

        <?php if (!$beginnerCourses): ?>

            <p>No records found.</p>

        <?php endif; ?>

        <?php foreach ($beginnerCourses as $course): ?>

        <article class="course-card">

            <?php if ($course['image']): ?>

                <img
                    src="<?= e($course['image']) ?>"
                    alt="<?= e($course['alt']) ?>"
                >

            <?php endif; ?>

            <div class="card-body">

                <span class="tag">
                    <?= e($course['category']['Level']) ?>
                </span>

                <h3>
                    <?= e($course['title']) ?>
                </h3>

                <p>
                    <?= e($course['description']) ?>
                </p>

                <p>
                    Duration:
                    <?= (int)$course['category']['Length'] ?>
                    weeks
                </p>

            </div>

        </article>

        <?php endforeach; ?>

    </div>

</section>

<section class="section" id="at-a-glance">

    <div class="section-heading">

        <div>
            <p class="eyebrow">MAP WITH ARRAY_MAP</p>
            <h2>Course at a glance</h2>
        </div>

        <p>
            Every course summarised in one short line.
        </p>

    </div>

    <ul class="glance-list">

        <?php foreach ($courseSummaries as $summary): ?>

            <li>
                <?= e($summary) ?>
            </li>

        <?php endforeach; ?>

    </ul>

    <p class="total-time">

        Total study time:
        <?= e(formatDuration($totalWeeks)) ?>

    </p>

</section>

<section class="section" id="resources">

    <div class="section-heading">

        <div>
            <p class="eyebrow">STUDY SMARTER</p>
            <h2>Learning resources</h2>
        </div>

        <p>
            Helpful places to practise and revise your knowledge.
        </p>

    </div>

    <div class="resource-grid">

        <article class="resource-card">

            <span class="resource-icon">&#9642;</span>

            <div>
                <h3>Study notes</h3>

                <p>
                    Read explanations and reference guides for computing topics.
                </p>

                <a href="https://www.geeksforgeeks.org/" target="_blank" rel="noopener">
                    Browse resources &rarr;
                </a>
            </div>

        </article>

        <article class="resource-card">

            <span class="resource-icon">&#8984;</span>

            <div>
                <h3>Practice coding</h3>

                <p>
                    Strengthen your skills by solving small programming challenges.
                </p>

                <a href="https://www.freecodecamp.org/learn/" target="_blank" rel="noopener">
                    Start practising &rarr;
                </a>
            </div>

        </article>

        <article class="resource-card">

            <span class="resource-icon">&#9678;</span>

            <div>
                <h3>Web documentation</h3>

                <p>
                    Use trusted documentation to understand web technologies.
                </p>

                <a href="https://developer.mozilla.org/" target="_blank" rel="noopener">
                    Visit MDN &rarr;
                </a>
            </div>

        </article>

    </div>

</section>

<section class="section" id="tutorials">

    <div class="section-heading">

        <div>
            <p class="eyebrow">LEARN WITH MULTIMEDIA</p>
            <h2>Video and audio lessons</h2>
        </div>

        <p>
            Use the media controls to play the sample content.
        </p>

    </div>

    <div class="media-grid">

        <article class="media-card">

            <div class="media-title">

                <span class="media-icon">&#9654;</span>

                <div>
                    <h3>Video lesson sample</h3>
                    <p>HTML5 video element with controls</p>
                </div>

            </div>

            <video controls preload="metadata"
                poster="https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1000&q=80">

                <source
                    src="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4"
                    type="video/mp4"
                >

                Your browser does not support HTML5 video.

            </video>

            <p class="media-caption">
                Sample demonstration video.
            </p>

        </article>

        <article class="media-card">

            <div class="media-title">

                <span class="media-icon">&#9834;</span>

                <div>
                    <h3>Audio lesson sample</h3>
                    <p>HTML5 audio element with controls</p>
                </div>

            </div>

            <div class="audio-panel">

                <span class="audio-art">&#9834;</span>

                <p>Listen to the sample audio</p>

                <audio controls preload="metadata">

                    <source
                        src="https://interactive-examples.mdn.mozilla.net/media/cc0-audio/t-rex-roar.mp3"
                        type="audio/mpeg"
                    >

                    Your browser does not support HTML5 audio.

                </audio>

            </div>

            <p class="media-caption">
                Sample audio used to demonstrate the audio player.
            </p>

        </article>

    </div>

</section>

<section class="about-section" id="about">

    <img
        src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1000&q=85"
        alt="Online learning workspace"
    >

    <div>

        <p class="eyebrow">ABOUT THE PLATFORM</p>

        <h2>A simple space for curious minds.</h2>

        <p>
            EduSpace is a student-focused learning resource platform.
            It brings together learning links, course introductions and multimedia
            examples to make independent study easier and more organised.
        </p>

        <p>
            Our aim is to encourage students to explore,
            practise and keep developing their skills.
        </p>

    </div>

</section>

</div>

<aside class="sidebar" aria-label="Additional information">

    <section class="sidebar-card announcement">

        <p class="eyebrow">STAY UPDATED</p>

        <h2>Announcements</h2>

        <ul class="announcement-list">

            <li>
                <span class="list-dot"></span>
                <div>
                    <strong>Welcome to EduSpace</strong>
                    <small>Explore the learning sections and useful links.</small>
                </div>
            </li>

            <li>
                <span class="list-dot"></span>
                <div>
                    <strong>Build a study routine</strong>
                    <small>Set aside time each day to practise.</small>
                </div>
            </li>

            <li>
                <span class="list-dot"></span>
                <div>
                    <strong>Keep exploring</strong>
                    <small>Check back for more learning materials.</small>
                </div>
            </li>

        </ul>

    </section>

    <section class="sidebar-card">

        <p class="eyebrow">USEFUL WEBSITES</p>

        <h2>Quick links</h2>

        <ul class="quick-links">

            <li>
                <a href="https://www.w3schools.com/" target="_blank" rel="noopener">
                    W3Schools <span>&#8599;</span>
                </a>
            </li>

            <li>
                <a href="https://developer.mozilla.org/" target="_blank" rel="noopener">
                    MDN Web Docs <span>&#8599;</span>
                </a>
            </li>

            <li>
                <a href="https://www.freecodecamp.org/" target="_blank" rel="noopener">
                    freeCodeCamp <span>&#8599;</span>
                </a>
            </li>

            <li>
                <a href="https://www.python.org/" target="_blank" rel="noopener">
                    Python.org <span>&#8599;</span>
                </a>
            </li>

        </ul>

    </section>

    <section class="sidebar-card tips-card">

        <p class="eyebrow">A LITTLE REMINDER</p>

        <h2>Study tips</h2>

        <ol>
            <li>Set a clear daily goal.</li>
            <li>Practise what you learn.</li>
            <li>Take short breaks.</li>
            <li>Review your notes regularly.</li>
        </ol>

    </section>

    <blockquote class="quote-card">

        &ldquo;The beautiful thing about learning is that nobody can take it away from you.&rdquo;

        <cite>&mdash; B. B. King</cite>

    </blockquote>

</aside>

</main>

<footer class="site-footer" id="contact">

    <div class="footer-inner">

        <div class="footer-brand">

            <a class="brand footer-logo" href="#home">

                <span class="brand-mark">E</span>

                <span>
                    <strong>EduSpace<span class="brand-dot">.</span></strong>
                    <small>STUDENT LEARNING HUB</small>
                </span>

            </a>

            <p>
                A friendly place to discover resources,
                practise skills and keep learning.
            </p>

        </div>

        <div>

            <h2>Explore</h2>

            <ul>
                <li><a href="#courses">Courses</a></li>
                <li><a href="add.php">Add Course</a></li>
                <li><a href="#resources">Resources</a></li>
                <li><a href="#tutorials">Tutorials</a></li>
            </ul>

        </div>

        <div>

            <h2>Contact</h2>

            <p>Student Learning Platform</p>

            <a href="mailto:info@eduspace.example">
                info@eduspace.example
            </a>

        </div>

    </div>

    <div class="copyright">

        <p>
            &copy; 2026 EduSpace.
            Created for the 5CS045 Week 4 Workshop.
        </p>

    </div>

</footer>

</body>
</html>