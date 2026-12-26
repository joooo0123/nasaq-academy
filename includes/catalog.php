<?php
declare(strict_types=1);

function catalog_script(PDO $pdo): string
{
    $instructors = $pdo->query(
        'SELECT id, name, specialty FROM instructors ORDER BY id'
    )->fetchAll();
    $courses = $pdo->query(
        'SELECT c.id, c.title, c.category, c.instructor_id, c.price, c.level, c.hours,
                c.rating, c.student_count AS students, c.video_url,
                i.name AS instructor_name
         FROM courses c JOIN instructors i ON i.id = c.instructor_id
         ORDER BY c.id'
    )->fetchAll();
    $articles = $pdo->query(
        'SELECT id, title, summary, body FROM articles ORDER BY id DESC'
    )->fetchAll();

    foreach ($courses as &$course) {
        $course['id'] = (int) $course['id'];
        $course['t'] = $course['title'];
        $course['c'] = $course['category'];
        $course['i'] = (int) $course['instructor_id'];
        $course['p'] = (float) $course['price'];
        $course['l'] = $course['level'];
        $course['h'] = (int) $course['hours'];
        $course['r'] = (float) $course['rating'];
        $course['k'] = (int) $course['students'];
        $course['instructor'] = $course['instructor_name'];
        unset($course['title'], $course['category'], $course['instructor_id'], $course['instructor_name'], $course['price'], $course['level'], $course['hours'], $course['rating'], $course['students']);
    }
    unset($course);

    foreach ($instructors as &$instructor) {
        $instructor['id'] = (int) $instructor['id'];
        $instructor['n'] = $instructor['name'];
        $instructor['r'] = $instructor['specialty'];
        unset($instructor['name'], $instructor['specialty']);
    }
    unset($instructor);

    foreach ($articles as &$article) {
        $article['id'] = (int) $article['id'];
        $article['t'] = $article['title'];
        $article['d'] = $article['summary'];
        $article['b'] = $article['body'];
        unset($article['title'], $article['summary'], $article['body']);
    }
    unset($article);

    $json = json_encode(
        ['courses' => $courses, 'instructors' => $instructors, 'articles' => $articles],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    );

    return '<script>window.NASAQ_CATALOG = ' . $json . ';</script>';
}

function video_embed_url(?string $url): ?string
{
    if ($url === null || $url === '') {
        return null;
    }

    $parts = parse_url($url);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https') {
        return null;
    }

    $host = strtolower($parts['host'] ?? '');
    $path = $parts['path'] ?? '';
    if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
        parse_str($parts['query'] ?? '', $query);
        $id = $query['v'] ?? '';
        return preg_match('/\A[\w-]{11}\z/', $id) ? 'https://www.youtube-nocookie.com/embed/' . $id : null;
    }

    if ($host === 'youtu.be') {
        $id = trim($path, '/');
        return preg_match('/\A[\w-]{11}\z/', $id) ? 'https://www.youtube-nocookie.com/embed/' . $id : null;
    }

    if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true)) {
        $id = trim($path, '/');
        return preg_match('/\A[0-9]+\z/', $id) ? 'https://player.vimeo.com/video/' . $id : null;
    }

    if (preg_match('/\.mp4\z/i', $path) && filter_var($url, FILTER_VALIDATE_URL)) {
        return $url;
    }

    return null;
}
