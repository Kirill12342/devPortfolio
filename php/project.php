<?php

session_start();
require_once('db.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: ../front/pages/login.html');
    exit;
}

function collectProjectFiles($baseDir, $baseDirLength, &$files)
{
    $items = scandir($baseDir);
    if ($items === false) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $fullPath = $baseDir . DIRECTORY_SEPARATOR . $item;

        if (is_dir($fullPath)) {
            collectProjectFiles($fullPath, $baseDirLength, $files);
        } else {
            $relativePath = str_replace('\\', '/', substr($fullPath, $baseDirLength + 1));
            $files[] = $relativePath;
        }
    }
}

function deleteDirectoryRecursively($dir)
{
    if (!is_dir($dir)) {
        return;
    }

    $items = scandir($dir);
    if ($items === false) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $fullPath = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($fullPath)) {
            deleteDirectoryRecursively($fullPath);
        } else {
            @unlink($fullPath);
        }
    }

    @rmdir($dir);
}

function detectLanguageByFile($filePath)
{
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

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

function detectLineLanguage($line, $defaultLanguage)
{
    $trimmed = trim($line);
    if ($trimmed === '') {
        return $defaultLanguage;
    }

    if (strpos($trimmed, '<?php') !== false || strpos($trimmed, '?>') !== false || preg_match('/\$[A-Za-z_]/', $trimmed)) {
        return 'php';
    }
    if (preg_match('/<\/?[a-zA-Z][^>]*>/', $trimmed)) {
        return 'html';
    }
    if (preg_match('/\b(function|const|let|var|=>|console\.log)\b/', $trimmed)) {
        return 'javascript';
    }
    if (preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|FROM|WHERE|JOIN|CREATE TABLE)\b/i', $trimmed)) {
        return 'sql';
    }
    if (preg_match('/[\{\}]|:[^;]+;/', $trimmed) && strpos($trimmed, '<') === false) {
        return 'css';
    }
    return $defaultLanguage;
}

function maskPattern($text, $pattern, $className, &$store)
{
    return preg_replace_callback($pattern, function ($matches) use ($className, &$store) {
        $key = '__TOK' . count($store) . '__';
        $store[$key] = '<span class="tok ' . $className . '">' . htmlspecialchars($matches[0], ENT_QUOTES, 'UTF-8') . '</span>';
        return $key;
    }, $text);
}

function renderHighlightedLine($line, $language)
{
    $tokens = [];
    $work = $line;

    $work = maskPattern($work, '/\/\/.*$/', 'token-comment', $tokens);
    $work = maskPattern($work, '/#.*$/', 'token-comment', $tokens);
    $work = maskPattern($work, '/\/\*.*\*\//', 'token-comment', $tokens);
    $work = maskPattern($work, '/<!--.*-->/', 'token-comment', $tokens);
    $work = maskPattern($work, '/"([^"\\\\]|\\\\.)*"/', 'token-string', $tokens);
    $work = maskPattern($work, "/'([^'\\\\]|\\\\.)*'/", 'token-string', $tokens);

    $escaped = htmlspecialchars($work, ENT_QUOTES, 'UTF-8');

    $keywords = [
        'php' => ['if', 'else', 'elseif', 'function', 'return', 'echo', 'foreach', 'while', 'for', 'class', 'public', 'private', 'protected', 'new', 'require_once', 'include', 'isset'],
        'html' => ['html', 'head', 'body', 'div', 'span', 'section', 'main', 'a', 'form', 'input', 'button', 'img', 'script', 'style', 'meta', 'link'],
        'css' => ['display', 'position', 'color', 'background', 'border', 'padding', 'margin', 'grid', 'flex', 'width', 'height', 'font-size'],
        'javascript' => ['function', 'const', 'let', 'var', 'return', 'if', 'else', 'for', 'while', 'new', 'class', 'import', 'from'],
        'typescript' => ['function', 'const', 'let', 'var', 'return', 'if', 'else', 'for', 'while', 'new', 'class', 'interface', 'type'],
        'sql' => ['select', 'insert', 'update', 'delete', 'from', 'where', 'join', 'left', 'right', 'order', 'group', 'by', 'limit', 'create', 'table'],
        'python' => ['def', 'class', 'return', 'if', 'elif', 'else', 'for', 'while', 'import', 'from', 'as', 'with', 'try', 'except'],
        'java' => ['public', 'private', 'protected', 'class', 'static', 'void', 'new', 'if', 'else', 'for', 'while', 'return', 'import'],
        'json' => [],
        'other' => []
    ];

    if ($language === 'html') {
        $escaped = preg_replace('/(&lt;\/?)([a-zA-Z][a-zA-Z0-9:-]*)/', '$1<span class="tok token-keyword">$2</span>', $escaped);
        $escaped = preg_replace('/\b([a-zA-Z-:]+)(=)/', '<span class="tok token-keyword">$1</span>$2', $escaped);
    }

    if (isset($keywords[$language]) && count($keywords[$language]) > 0) {
        $escapedKeywords = array_map(function ($item) {
            return preg_quote($item, '/');
        }, $keywords[$language]);
        $pattern = '/\b(' . implode('|', $escapedKeywords) . ')\b/i';
        $escaped = preg_replace($pattern, '<span class="tok token-keyword">$1</span>', $escaped);
    }

    $escaped = preg_replace('/\b([0-9]+(?:\.[0-9]+)?)\b/', '<span class="tok token-number">$1</span>', $escaped);

    return strtr($escaped, $tokens);
}

$userId = (int)$_SESSION['user_id'];
$projectId = (int)($_GET['id'] ?? 0);
$selectedFile = $_GET['file'] ?? '';
$highlightMode = $_GET['hl'] ?? '1';
$highlightEnabled = $highlightMode !== '0';
$message = '';
$error = '';
$project = null;
$projectFiles = [];
$selectedFileCode = '';
$selectedFileLabel = '';
$selectedFileLines = [];
$selectedFileLanguage = 'other';
$languageStats = [];
$totalLanguageLines = 0;

if ($projectId <= 0) {
    header('Location: portfolio.php?section=my_projects');
    exit;
}

$ownerQuickSql = "SELECT user_id FROM `user_projects` WHERE id = $projectId LIMIT 1";
$ownerQuickResult = $conn->query($ownerQuickSql);
$ownerQuickId = 0;
if ($ownerQuickResult && $ownerQuickResult->num_rows === 1) {
    $ownerQuickRow = $ownerQuickResult->fetch_assoc();
    $ownerQuickId = (int)$ownerQuickRow['user_id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postedProjectId = (int)($_POST['project_id'] ?? 0);

    if ($postedProjectId === $projectId) {
        if ($action === 'edit_project') {
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $siteUrl = trim($_POST['site_url'] ?? '');

            if (function_exists('mb_substr')) {
                $description = mb_substr($description, 0, 220);
            } else {
                $description = substr($description, 0, 220);
            }

            if ($title === '') {
                $error = 'Заполните название проекта';
            } else {
                $ownerCheckSql = "SELECT user_id, image_file FROM `user_projects` WHERE id = $projectId LIMIT 1";
                $ownerCheckResult = $conn->query($ownerCheckSql);

                if ($ownerCheckResult && $ownerCheckResult->num_rows === 1) {
                    $ownerData = $ownerCheckResult->fetch_assoc();
                    $ownerId = (int)$ownerData['user_id'];

                    if ($ownerId !== $userId) {
                        $error = 'Вы не можете редактировать этот проект';
                    } else {
                        $uploadDir = __DIR__ . '/../uploads/projects/';
                        $projectRootDir = $uploadDir . 'user_' . $userId . '_project_' . $projectId . '/';
                        if (!is_dir($projectRootDir)) {
                            mkdir($projectRootDir, 0777, true);
                        }

                        $oldImageFile = $ownerData['image_file'] ?? '';
                        $newImageFileName = $oldImageFile;

                        if (isset($_FILES['preview_image']) && $_FILES['preview_image']['error'] === UPLOAD_ERR_OK) {
                            $rawImageName = basename($_FILES['preview_image']['name']);
                            $safeImageName = preg_replace('/[^A-Za-z0-9_.-]/', '_', $rawImageName);
                            $newImageFileName = time() . '_image_' . $safeImageName;
                            move_uploaded_file($_FILES['preview_image']['tmp_name'], $uploadDir . $newImageFileName);

                            if ($oldImageFile !== '') {
                                $oldImagePath = $uploadDir . $oldImageFile;
                                if (is_file($oldImagePath)) {
                                    @unlink($oldImagePath);
                                }
                            }
                        }

                        $projectFileNameForDb = '';
                        if (isset($_FILES['project_file']) && $_FILES['project_file']['error'] === UPLOAD_ERR_OK) {
                            $rawProjectName = basename($_FILES['project_file']['name']);
                            $safeProjectName = preg_replace('/[^A-Za-z0-9_.-]/', '_', $rawProjectName);
                            $projectFileNameForDb = time() . '_project_' . $safeProjectName;
                            $savedArchivePath = $projectRootDir . $projectFileNameForDb;
                            move_uploaded_file($_FILES['project_file']['tmp_name'], $savedArchivePath);

                            $ext = strtolower(pathinfo($projectFileNameForDb, PATHINFO_EXTENSION));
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

                        $safeTitle = $conn->real_escape_string($title);
                        $safeDescription = $conn->real_escape_string($description);
                        $safeSiteUrl = $conn->real_escape_string($siteUrl);
                        $safeImageFile = $conn->real_escape_string($newImageFileName);
                        $safeProjectFile = $conn->real_escape_string($projectFileNameForDb);

                        if ($projectFileNameForDb !== '') {
                            $updateSql = "UPDATE `user_projects` SET title = '$safeTitle', description = '$safeDescription', site_url = '$safeSiteUrl', image_file = '$safeImageFile', project_file = '$safeProjectFile' WHERE id = $projectId AND user_id = $userId LIMIT 1";
                        } else {
                            $updateSql = "UPDATE `user_projects` SET title = '$safeTitle', description = '$safeDescription', site_url = '$safeSiteUrl', image_file = '$safeImageFile' WHERE id = $projectId AND user_id = $userId LIMIT 1";
                        }

                        if ($conn->query($updateSql) === TRUE) {
                            $message = 'Проект обновлен';
                        } else {
                            $error = 'Ошибка: ' . $conn->error;
                        }
                    }
                }
            }
        }

        if ($action === 'delete_project') {
            $findSql = "SELECT user_id, image_file FROM `user_projects` WHERE id = $projectId LIMIT 1";
            $findResult = $conn->query($findSql);

            if ($findResult && $findResult->num_rows === 1) {
                $projectRow = $findResult->fetch_assoc();
                $ownerId = (int)$projectRow['user_id'];

                if ($ownerId !== $userId) {
                    $error = 'Вы не можете удалить этот проект';
                } else {
                    $deleteSql = "DELETE FROM `user_projects` WHERE id = $projectId AND user_id = $userId LIMIT 1";
                    if ($conn->query($deleteSql) === TRUE) {
                        $projectDir = __DIR__ . '/../uploads/projects/user_' . $userId . '_project_' . $projectId;
                        deleteDirectoryRecursively($projectDir);

                        if (!empty($projectRow['image_file'])) {
                            $imagePath = __DIR__ . '/../uploads/projects/' . $projectRow['image_file'];
                            if (is_file($imagePath)) {
                                @unlink($imagePath);
                            }
                        }

                        header('Location: portfolio.php?section=my_projects');
                        exit;
                    } else {
                        $error = 'Ошибка: ' . $conn->error;
                    }
                }
            }
        }

        if ($action === 'delete_file') {
            $filePath = str_replace('\\', '/', trim($_POST['file_path'] ?? ''));
            $filePath = ltrim($filePath, '/');

            if ($ownerQuickId !== $userId) {
                $error = 'Вы не можете удалять файлы этого проекта';
            } elseif ($filePath === '') {
                $error = 'Файл не выбран';
            } else {
                $projectRootDir = realpath(__DIR__ . '/../uploads/projects/user_' . $ownerQuickId . '_project_' . $projectId);
                if ($projectRootDir !== false) {
                    $targetRealPath = realpath($projectRootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $filePath));

                    if ($targetRealPath !== false && strpos($targetRealPath, $projectRootDir) === 0 && is_file($targetRealPath)) {
                        if (@unlink($targetRealPath)) {
                            $message = 'Файл удален';
                            if ($selectedFile === $filePath) {
                                $selectedFile = '';
                            }
                        } else {
                            $error = 'Не удалось удалить файл';
                        }
                    } else {
                        $error = 'Файл не найден';
                    }
                }
            }
        }

        if ($action === 'save_code') {
            $filePath = str_replace('\\', '/', trim($_POST['file_path'] ?? ''));
            $filePath = ltrim($filePath, '/');
            $codeContent = $_POST['code_content'] ?? '';

            if ($ownerQuickId !== $userId) {
                $error = 'Вы не можете редактировать файлы этого проекта';
            } elseif ($filePath === '') {
                $error = 'Файл не выбран';
            } else {
                $projectRootDir = realpath(__DIR__ . '/../uploads/projects/user_' . $ownerQuickId . '_project_' . $projectId);
                if ($projectRootDir !== false) {
                    $targetRealPath = realpath($projectRootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $filePath));

                    if ($targetRealPath !== false && strpos($targetRealPath, $projectRootDir) === 0 && is_file($targetRealPath)) {
                        if (file_put_contents($targetRealPath, $codeContent) !== false) {
                            $message = 'Код файла сохранен';
                            $selectedFile = $filePath;
                        } else {
                            $error = 'Не удалось сохранить файл';
                        }
                    } else {
                        $error = 'Файл не найден';
                    }
                }
            }
        }
    }
}

$projectSql = "SELECT p.id, p.user_id, p.title, p.description, p.site_url, p.project_file, p.image_file, p.created_at, u.login, u.fullname
FROM `user_projects` p
LEFT JOIN `users` u ON u.id = p.user_id
WHERE p.id = $projectId LIMIT 1";
$projectResult = $conn->query($projectSql);

if ($projectResult && $projectResult->num_rows === 1) {
    $project = $projectResult->fetch_assoc();
} else {
    header('Location: portfolio.php?section=my_projects');
    exit;
}

$ownerId = (int)$project['user_id'];
$isOwner = $ownerId === $userId;
$projectFolderPath = realpath(__DIR__ . '/../uploads/projects/user_' . $ownerId . '_project_' . $projectId);

if ($projectFolderPath !== false && is_dir($projectFolderPath)) {
    collectProjectFiles($projectFolderPath, strlen($projectFolderPath), $projectFiles);
    sort($projectFiles);

    foreach ($projectFiles as $projectFilePath) {
        $language = detectLanguageByFile($projectFilePath);
        $absoluteFilePath = $projectFolderPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $projectFilePath);

        $lineCount = 0;
        if (is_file($absoluteFilePath)) {
            $allLines = @file($absoluteFilePath);
            if ($allLines !== false) {
                foreach ($allLines as $oneLine) {
                    if (trim($oneLine) !== '') {
                        $lineCount++;
                    }
                }
            }
        }

        if ($lineCount === 0) {
            $lineCount = 1;
        }

        if (!isset($languageStats[$language])) {
            $languageStats[$language] = 0;
        }

        $languageStats[$language] += $lineCount;
        $totalLanguageLines += $lineCount;
    }

    if ($selectedFile !== '') {
        $selectedFile = str_replace('\\', '/', $selectedFile);
        $selectedFile = ltrim($selectedFile, '/');
        $selectedRealPath = realpath($projectFolderPath . DIRECTORY_SEPARATOR . $selectedFile);

        if ($selectedRealPath !== false && strpos($selectedRealPath, $projectFolderPath) === 0 && is_file($selectedRealPath)) {
            $selectedFileLabel = str_replace('\\', '/', substr($selectedRealPath, strlen($projectFolderPath) + 1));
            $selectedFileLanguage = detectLanguageByFile($selectedFileLabel);

            if (filesize($selectedRealPath) <= 1024 * 1024) {
                $rawCode = file_get_contents($selectedRealPath);
                if ($rawCode !== false) {
                    $selectedFileCode = $rawCode;
                    $selectedFileLines = preg_split('/\R/', $rawCode);
                }
            } else {
                $selectedFileCode = 'Файл слишком большой для просмотра (больше 1 MB).';
                $selectedFileLines = [$selectedFileCode];
            }
        }
    }
}

arsort($languageStats);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?> — DevPortfolio</title>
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
                    <h1><?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p>Автор: <?php echo htmlspecialchars($project['fullname'] ?: $project['login'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <div class="cabinet-header-actions">
                    <a class="btn btn-outline" href="portfolio.php?section=my_projects">К проектам</a>
                    <a class="btn btn-outline" href="userhome.php">Личный кабинет</a>
                    <a class="btn btn-primary" href="logout.php">Выйти</a>
                </div>
            </header>

            <?php if ($error !== ''): ?>
                <div class="cabinet-message cabinet-message-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
                <div class="cabinet-message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <section class="cabinet-section project-page-main">
                <?php if (!empty($project['image_file'])): ?>
                    <img class="project-page-image" src="../uploads/projects/<?php echo htmlspecialchars($project['image_file'], ENT_QUOTES, 'UTF-8'); ?>" alt="Превью проекта">
                <?php else: ?>
                    <div class="project-page-image project-image-empty">Без изображения</div>
                <?php endif; ?>

                <p class="project-page-desc"><?php echo nl2br(htmlspecialchars($project['description'] ?? '', ENT_QUOTES, 'UTF-8')); ?></p>

                <?php if (!empty($project['site_url'])): ?>
                    <a class="btn btn-primary btn-project-open" href="<?php echo htmlspecialchars($project['site_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank">Перейти к проекту</a>
                <?php endif; ?>

                <?php if (count($languageStats) > 0 && $totalLanguageLines > 0): ?>
                    <section class="language-stats">
                        <h3>Языки в проекте</h3>

                        <?php foreach ($languageStats as $langName => $langLines): ?>
                            <?php $percent = round(($langLines / $totalLanguageLines) * 100, 1); ?>
                            <div class="lang-row">
                                <div class="lang-row-head">
                                    <span class="lang-tag lang-<?php echo htmlspecialchars($langName, ENT_QUOTES, 'UTF-8'); ?>"><?php echo strtoupper(htmlspecialchars($langName, ENT_QUOTES, 'UTF-8')); ?></span>
                                    <span><?php echo $percent; ?>%</span>
                                </div>
                                <div class="lang-progress">
                                    <div class="lang-progress-fill lang-<?php echo htmlspecialchars($langName, ENT_QUOTES, 'UTF-8'); ?>" style="width: <?php echo $percent; ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
            </section>

            <?php if ($isOwner): ?>
                <details class="project-edit-panel">
                    <summary>Редактировать проект</summary>

                    <form class="cabinet-form project-edit-form" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="edit_project">
                        <input type="hidden" name="project_id" value="<?php echo (int)$project['id']; ?>">
                        <div class="cabinet-form-grid">
                            <label>
                                Название
                                <input type="text" name="title" value="<?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?>" required>
                            </label>
                            <label>
                                Ссылка
                                <input type="url" name="site_url" value="<?php echo htmlspecialchars($project['site_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://example.com">
                            </label>
                            <label>
                                Новый архив проекта
                                <input type="file" name="project_file">
                            </label>
                            <label>
                                Добавить файлы проекта
                                <input type="file" name="project_files[]" multiple>
                            </label>
                            <label>
                                Новая картинка
                                <input type="file" name="preview_image" accept="image/*">
                            </label>
                        </div>
                        <label>
                            Краткое описание (до 220 символов)
                            <textarea name="description" rows="3" maxlength="220"><?php echo htmlspecialchars($project['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </label>
                        <div class="project-actions-row">
                            <button class="btn btn-primary" type="submit">Сохранить</button>
                        </div>
                    </form>

                    <form method="POST" onsubmit="return confirm('Удалить проект?');">
                        <input type="hidden" name="action" value="delete_project">
                        <input type="hidden" name="project_id" value="<?php echo (int)$project['id']; ?>">
                        <button class="btn btn-outline btn-danger" type="submit">Удалить проект</button>
                    </form>
                </details>
            <?php endif; ?>

            <section class="project-viewer">
                <div class="project-viewer-head">
                    <h3>Файлы проекта</h3>
                    <div class="code-toggle">
                        <span>Подсветка:</span>
                        <a class="toggle-btn <?php echo $highlightEnabled ? 'toggle-btn-active' : ''; ?>" href="project.php?id=<?php echo (int)$project['id']; ?>&file=<?php echo urlencode($selectedFileLabel); ?>&hl=1">Вкл</a>
                        <a class="toggle-btn <?php echo !$highlightEnabled ? 'toggle-btn-active' : ''; ?>" href="project.php?id=<?php echo (int)$project['id']; ?>&file=<?php echo urlencode($selectedFileLabel); ?>&hl=0">Выкл</a>
                    </div>
                </div>

                <?php if (count($projectFiles) === 0): ?>
                    <div class="portfolio-empty">В проекте пока нет загруженных файлов.</div>
                <?php else: ?>
                    <div class="project-viewer-grid">
                        <div class="project-files-list">
                            <?php foreach ($projectFiles as $filePath): ?>
                                <div class="project-file-item <?php echo $selectedFileLabel === $filePath ? 'project-file-item-active' : ''; ?>">
                                    <a class="project-file-link <?php echo $selectedFileLabel === $filePath ? 'project-file-link-active' : ''; ?>" href="project.php?id=<?php echo (int)$project['id']; ?>&file=<?php echo urlencode($filePath); ?>&hl=<?php echo $highlightEnabled ? '1' : '0'; ?>">
                                        <?php echo htmlspecialchars($filePath, ENT_QUOTES, 'UTF-8'); ?>
                                    </a>

                                    <?php if ($isOwner): ?>
                                        <form method="POST" class="file-inline-form" onsubmit="return confirm('Удалить этот файл?');">
                                            <input type="hidden" name="action" value="delete_file">
                                            <input type="hidden" name="project_id" value="<?php echo (int)$project['id']; ?>">
                                            <input type="hidden" name="file_path" value="<?php echo htmlspecialchars($filePath, ENT_QUOTES, 'UTF-8'); ?>">
                                            <button class="file-delete-btn" type="submit" title="Удалить файл">x</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="project-code-box">
                            <?php if (count($selectedFileLines) > 0): ?>
                                <div class="project-code-title"><?php echo htmlspecialchars($selectedFileLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                                <pre><code>
<?php foreach ($selectedFileLines as $lineNumber => $lineText): ?>
<?php $lineLang = detectLineLanguage($lineText, $selectedFileLanguage); ?>
<span class="code-line lang-<?php echo htmlspecialchars($lineLang, ENT_QUOTES, 'UTF-8'); ?>"><span class="line-num"><?php echo $lineNumber + 1; ?></span><span class="line-content"><?php echo $highlightEnabled ? renderHighlightedLine($lineText, $lineLang) : htmlspecialchars($lineText, ENT_QUOTES, 'UTF-8'); ?></span></span>
<?php endforeach; ?>
                                </code></pre>

                                <?php if ($isOwner && $selectedFileLabel !== ''): ?>
                                    <form class="code-editor-form" method="POST">
                                        <input type="hidden" name="action" value="save_code">
                                        <input type="hidden" name="project_id" value="<?php echo (int)$project['id']; ?>">
                                        <input type="hidden" name="file_path" value="<?php echo htmlspecialchars($selectedFileLabel, ENT_QUOTES, 'UTF-8'); ?>">
                                        <label>
                                            Редактирование кода
                                            <textarea name="code_content" rows="16"><?php echo htmlspecialchars($selectedFileCode, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                        </label>
                                        <button class="btn btn-primary" type="submit">Сохранить файл</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="portfolio-empty">Нажмите на файл слева, чтобы посмотреть код.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </section>
    </main>
</body>
</html>
