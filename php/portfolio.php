<?php

session_start();
require_once('db.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: ../front/pages/login.html');
    exit;
}

$createProjectsTableSql = "CREATE TABLE IF NOT EXISTS `user_projects` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `site_url` VARCHAR(255) NULL,
    `project_file` VARCHAR(255) NULL,
    `image_file` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
)";
$conn->query($createProjectsTableSql);

$userId = (int)$_SESSION['user_id'];
$fullName = htmlspecialchars($_SESSION['user_fullname'] ?? '', ENT_QUOTES, 'UTF-8');
$section = $_GET['section'] ?? 'my_projects';
$search = trim($_GET['q'] ?? '');
$ownerFilter = $_GET['owner'] ?? ($section === 'other_projects' ? 'other' : 'my');
$languageFilter = $_GET['lang'] ?? 'all';
$page = (int)($_GET['page'] ?? 1);
$perPage = 8;

if ($page < 1) {
    $page = 1;
}
$message = '';
$error = '';

if ($section !== 'add_project' && $section !== 'my_projects' && $section !== 'other_projects') {
    $section = 'my_projects';
}

if ($ownerFilter !== 'my' && $ownerFilter !== 'other' && $ownerFilter !== 'all') {
    $ownerFilter = 'my';
}

if ($section === 'my_projects' && $ownerFilter === 'other') {
    $ownerFilter = 'my';
}

if ($section === 'other_projects' && $ownerFilter === 'my') {
    $ownerFilter = 'other';
}

$allowedLangs = ['all', 'php', 'html', 'css', 'javascript', 'typescript', 'sql', 'json', 'python', 'java', 'other'];
if (!in_array($languageFilter, $allowedLangs, true)) {
    $languageFilter = 'all';
}

function getLanguageByProjectFile($projectFile)
{
    $ext = strtolower(pathinfo((string)$projectFile, PATHINFO_EXTENSION));
    if ($ext === 'php' || $ext === 'phtml') {
        return 'php';
    }
    if ($ext === 'html' || $ext === 'htm') {
        return 'html';
    }
    if ($ext === 'css') {
        return 'css';
    }
    if ($ext === 'js' || $ext === 'mjs' || $ext === 'cjs') {
        return 'javascript';
    }
    if ($ext === 'ts') {
        return 'typescript';
    }
    if ($ext === 'sql') {
        return 'sql';
    }
    if ($ext === 'json') {
        return 'json';
    }
    if ($ext === 'py') {
        return 'python';
    }
    if ($ext === 'java') {
        return 'java';
    }
    return 'other';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_project') {
        $section = 'my_projects';
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $siteUrl = trim($_POST['site_url'] ?? '');

        if (function_exists('mb_substr')) {
            $description = mb_substr($description, 0, 220);
        } else {
            $description = substr($description, 0, 220);
        }

        if ($title === '') {
            $error = 'Введите название проекта';
        } else {
            $uploadDir = __DIR__ . '/../uploads/projects/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $projectFileName = '';
            $imageFileName = '';

            if (isset($_FILES['preview_image']) && $_FILES['preview_image']['error'] === UPLOAD_ERR_OK) {
                $rawImageName = basename($_FILES['preview_image']['name']);
                $safeImageName = preg_replace('/[^A-Za-z0-9_.-]/', '_', $rawImageName);
                $imageFileName = time() . '_image_' . $safeImageName;
                move_uploaded_file($_FILES['preview_image']['tmp_name'], $uploadDir . $imageFileName);
            }

            $safeTitle = $conn->real_escape_string($title);
            $safeDescription = $conn->real_escape_string($description);
            $safeSiteUrl = $conn->real_escape_string($siteUrl);
            $safeImageFile = $conn->real_escape_string($imageFileName);

            $insertProjectSql = "INSERT INTO `user_projects` (user_id, title, description, site_url, project_file, image_file)
            VALUES ($userId, '$safeTitle', '$safeDescription', '$safeSiteUrl', '', '$safeImageFile')";

            if ($conn->query($insertProjectSql) === TRUE) {
                $newProjectId = (int)$conn->insert_id;
                $projectRootDir = $uploadDir . 'user_' . $userId . '_project_' . $newProjectId . '/';

                if (!is_dir($projectRootDir)) {
                    mkdir($projectRootDir, 0777, true);
                }

                if (isset($_FILES['project_file']) && $_FILES['project_file']['error'] === UPLOAD_ERR_OK) {
                    $rawProjectName = basename($_FILES['project_file']['name']);
                    $safeProjectName = preg_replace('/[^A-Za-z0-9_.-]/', '_', $rawProjectName);
                    $projectFileName = time() . '_project_' . $safeProjectName;
                    $savedArchivePath = $projectRootDir . $projectFileName;
                    move_uploaded_file($_FILES['project_file']['tmp_name'], $savedArchivePath);

                    $ext = strtolower(pathinfo($projectFileName, PATHINFO_EXTENSION));
                    if ($ext === 'zip') {
                        $zip = new ZipArchive();
                        if ($zip->open($savedArchivePath) === TRUE) {
                            $zip->extractTo($projectRootDir);
                            $zip->close();
                        }
                    }
                }

                if (isset($_FILES['project_files']) && isset($_FILES['project_files']['name']) && is_array($_FILES['project_files']['name'])) {
                    $countFiles = count($_FILES['project_files']['name']);

                    for ($i = 0; $i < $countFiles; $i++) {
                        if ((int)$_FILES['project_files']['error'][$i] === UPLOAD_ERR_OK) {
                            $oneRawName = basename($_FILES['project_files']['name'][$i]);
                            $oneSafeName = preg_replace('/[^A-Za-z0-9_.-]/', '_', $oneRawName);
                            $oneFileName = time() . '_' . $i . '_' . $oneSafeName;
                            move_uploaded_file($_FILES['project_files']['tmp_name'][$i], $projectRootDir . $oneFileName);
                        }
                    }
                }

                $safeProjectFile = $conn->real_escape_string($projectFileName);
                $conn->query("UPDATE `user_projects` SET project_file = '$safeProjectFile' WHERE id = $newProjectId LIMIT 1");

                $message = 'Проект добавлен';
            } else {
                $error = 'Ошибка: ' . $conn->error;
            }
        }
    }
}

$projects = [];
$totalProjects = 0;
$totalPages = 1;

if ($section !== 'add_project') {
    $whereParts = [];

    if ($ownerFilter === 'my') {
        $whereParts[] = "p.user_id = $userId";
    } elseif ($ownerFilter === 'other') {
        $whereParts[] = "p.user_id <> $userId";
    }

    if ($search !== '') {
        $safeSearch = $conn->real_escape_string($search);
        $whereParts[] = "(p.title LIKE '%$safeSearch%' OR p.description LIKE '%$safeSearch%')";
    }

    if ($languageFilter !== 'all') {
        $languageSqlParts = [
            'php' => "(LOWER(p.project_file) LIKE '%.php' OR LOWER(p.project_file) LIKE '%.phtml')",
            'html' => "(LOWER(p.project_file) LIKE '%.html' OR LOWER(p.project_file) LIKE '%.htm')",
            'css' => "LOWER(p.project_file) LIKE '%.css'",
            'javascript' => "(LOWER(p.project_file) LIKE '%.js' OR LOWER(p.project_file) LIKE '%.mjs' OR LOWER(p.project_file) LIKE '%.cjs')",
            'typescript' => "LOWER(p.project_file) LIKE '%.ts'",
            'sql' => "LOWER(p.project_file) LIKE '%.sql'",
            'json' => "LOWER(p.project_file) LIKE '%.json'",
            'python' => "LOWER(p.project_file) LIKE '%.py'",
            'java' => "LOWER(p.project_file) LIKE '%.java'",
            'other' => "(p.project_file = '' OR p.project_file IS NULL)"
        ];

        if (isset($languageSqlParts[$languageFilter])) {
            $whereParts[] = $languageSqlParts[$languageFilter];
        }
    }

    $whereSql = '';
    if (count($whereParts) > 0) {
        $whereSql = 'WHERE ' . implode(' AND ', $whereParts);
    }

    $countSql = "SELECT COUNT(*) AS total_count FROM `user_projects` p $whereSql";
    $countResult = $conn->query($countSql);
    if ($countResult && $countResult->num_rows === 1) {
        $countRow = $countResult->fetch_assoc();
        $totalProjects = (int)$countRow['total_count'];
    }

    $totalPages = max(1, (int)ceil($totalProjects / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $perPage;
    $listSql = "SELECT p.id, p.user_id, p.title, p.description, p.site_url, p.project_file, p.image_file, p.created_at, u.login, u.fullname
    FROM `user_projects` p
    LEFT JOIN `users` u ON u.id = p.user_id
    $whereSql
    ORDER BY p.id DESC
    LIMIT $perPage OFFSET $offset";
    $listResult = $conn->query($listSql);

    if ($listResult && $listResult->num_rows > 0) {
        while ($row = $listResult->fetch_assoc()) {
            $row['language'] = getLanguageByProjectFile($row['project_file'] ?? '');
            $projects[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Портфолио — DevPortfolio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../front/css/cabinet.css">
</head>
<body class="cabinet-page">
    <main class="cabinet-wrapper">
        <section class="cabinet-card">
            <header class="cabinet-header">
                <div class="cabinet-header-main">
                    <h1>Портфолио</h1>
                    <p><?php echo $fullName; ?>, управляйте проектами здесь.</p>
                </div>

                <div class="cabinet-header-actions">
                    <a class="btn btn-outline" href="userhome.php">Личный кабинет</a>
                    <a class="btn btn-outline" href="../index.html">На главную</a>
                    <a class="btn btn-primary" href="logout.php">Выйти</a>
                </div>
            </header>

            <div class="cabinet-top-nav">
                <a class="tab-btn <?php echo $section === 'add_project' ? 'tab-btn-active' : ''; ?>" href="portfolio.php?section=add_project">Добавить проект</a>
                <a class="tab-btn <?php echo $section === 'my_projects' ? 'tab-btn-active' : ''; ?>" href="portfolio.php?section=my_projects">Мои проекты</a>
                <a class="tab-btn <?php echo $section === 'other_projects' ? 'tab-btn-active' : ''; ?>" href="portfolio.php?section=other_projects">Проекты других пользователей</a>
            </div>

            <?php if ($section !== 'add_project'): ?>
                <form class="portfolio-controls" method="GET">
                    <input type="hidden" name="section" value="<?php echo htmlspecialchars($section, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="text" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Поиск по названию или описанию">
                    <select name="owner">
                        <option value="my" <?php echo $ownerFilter === 'my' ? 'selected' : ''; ?>>Мои</option>
                        <option value="other" <?php echo $ownerFilter === 'other' ? 'selected' : ''; ?>>Чужие</option>
                        <option value="all" <?php echo $ownerFilter === 'all' ? 'selected' : ''; ?>>Все</option>
                    </select>
                    <select name="lang">
                        <option value="all" <?php echo $languageFilter === 'all' ? 'selected' : ''; ?>>Все языки</option>
                        <option value="php" <?php echo $languageFilter === 'php' ? 'selected' : ''; ?>>PHP</option>
                        <option value="html" <?php echo $languageFilter === 'html' ? 'selected' : ''; ?>>HTML</option>
                        <option value="css" <?php echo $languageFilter === 'css' ? 'selected' : ''; ?>>CSS</option>
                        <option value="javascript" <?php echo $languageFilter === 'javascript' ? 'selected' : ''; ?>>JavaScript</option>
                        <option value="typescript" <?php echo $languageFilter === 'typescript' ? 'selected' : ''; ?>>TypeScript</option>
                        <option value="sql" <?php echo $languageFilter === 'sql' ? 'selected' : ''; ?>>SQL</option>
                        <option value="json" <?php echo $languageFilter === 'json' ? 'selected' : ''; ?>>JSON</option>
                        <option value="python" <?php echo $languageFilter === 'python' ? 'selected' : ''; ?>>Python</option>
                        <option value="java" <?php echo $languageFilter === 'java' ? 'selected' : ''; ?>>Java</option>
                        <option value="other" <?php echo $languageFilter === 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                    <button class="btn btn-primary" type="submit">Применить</button>
                </form>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="cabinet-message cabinet-message-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
                <div class="cabinet-message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($section === 'add_project'): ?>
                <section class="cabinet-section">
                    <h2>Добавить проект</h2>

                    <form class="cabinet-form" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="add_project">
                        <div class="cabinet-form-grid">
                            <label>
                                Название проекта
                                <input type="text" name="title" placeholder="Например: Интернет-магазин" required>
                            </label>
                            <label>
                                Ссылка на сайт
                                <input type="url" name="site_url" placeholder="https://example.com">
                            </label>
                            <label>
                                Файл проекта (архив)
                                <input type="file" name="project_file">
                            </label>
                            <label>
                                Файлы проекта (можно несколько)
                                <input type="file" name="project_files[]" multiple>
                            </label>
                            <label>
                                Изображение проекта
                                <input type="file" name="preview_image" accept="image/*">
                            </label>
                        </div>
                        <label>
                            Краткое описание (до 220 символов)
                            <textarea name="description" rows="3" maxlength="220" placeholder="Коротко о проекте"></textarea>
                        </label>
                        <button class="btn btn-primary" type="submit">Сохранить проект</button>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($section === 'my_projects'): ?>
                <section class="cabinet-section">
                    <h2>Мои проекты</h2>

                    <div class="portfolio-list portfolio-list-compact">
                        <?php if (count($projects) === 0): ?>
                            <div class="portfolio-empty">У вас пока нет проектов.</div>
                        <?php endif; ?>

                        <?php foreach ($projects as $project): ?>
                            <article class="project-card project-card-compact">
                                <?php if (!empty($project['image_file'])): ?>
                                    <img class="project-image" src="../uploads/projects/<?php echo htmlspecialchars($project['image_file'], ENT_QUOTES, 'UTF-8'); ?>" alt="Превью проекта">
                                <?php else: ?>
                                    <div class="project-image project-image-empty">Без изображения</div>
                                <?php endif; ?>

                                <h3><?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <span class="lang-pill"><?php echo strtoupper(htmlspecialchars($project['language'], ENT_QUOTES, 'UTF-8')); ?></span>
                                <p class="project-meta"><?php echo htmlspecialchars($project['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>

                                <a class="btn btn-primary btn-project-open" href="project.php?id=<?php echo (int)$project['id']; ?>">К проекту</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($section === 'other_projects'): ?>
                <section class="cabinet-section">
                    <h2>Проекты других пользователей</h2>

                    <div class="portfolio-list portfolio-list-compact">
                        <?php if (count($projects) === 0): ?>
                            <div class="portfolio-empty">Пока нет проектов других пользователей.</div>
                        <?php endif; ?>

                        <?php foreach ($projects as $project): ?>
                            <article class="project-card project-card-compact">
                                <?php if (!empty($project['image_file'])): ?>
                                    <img class="project-image" src="../uploads/projects/<?php echo htmlspecialchars($project['image_file'], ENT_QUOTES, 'UTF-8'); ?>" alt="Превью проекта">
                                <?php else: ?>
                                    <div class="project-image project-image-empty">Без изображения</div>
                                <?php endif; ?>

                                <h3><?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <span class="lang-pill"><?php echo strtoupper(htmlspecialchars($project['language'], ENT_QUOTES, 'UTF-8')); ?></span>
                                <p class="project-meta">Автор: <?php echo htmlspecialchars($project['fullname'] ?: $project['login'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="project-meta"><?php echo htmlspecialchars($project['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>

                                <a class="btn btn-primary btn-project-open" href="project.php?id=<?php echo (int)$project['id']; ?>">К проекту</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($section !== 'add_project' && $totalPages > 1): ?>
                <nav class="pagination-wrap">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a class="page-btn <?php echo $i === $page ? 'page-btn-active' : ''; ?>" href="portfolio.php?section=<?php echo urlencode($section); ?>&q=<?php echo urlencode($search); ?>&owner=<?php echo urlencode($ownerFilter); ?>&lang=<?php echo urlencode($languageFilter); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
