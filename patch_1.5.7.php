<?php
// ======================================================================================================
// Danneo CMS 1.5.5 / 1.5.6 — Универсальный пакет модернизации до PHP 8.x
//                            Код разработан gemini тестировщик Александр Махнев u38.ru декабрь 2026 года
//                            Before running the script, create a backup of the site and enable PHP 8.x
// ======================================================================================================

define('DNREAD', true);
set_time_limit(0);
header('Content-Type: text/html; charset=utf-8');

@ini_set('zlib.output_compression', 0);
@ini_set('implicit_flush', 1);
ob_implicit_flush(true);

$rootDir = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');
$cfgFile = $rootDir . '/core/config.php';

if (!is_file($cfgFile)) {
    die('<h3>Ошибка: файл /core/config.php не найден. Загрузите обновлятор в корень сайта на Danneo CMS.</h3>');
}

require $cfgFile;

$adminDirName = 'admin';
foreach (scandir($rootDir) as $item) {
    if ($item === '.' || $item === '..') continue;
    if (is_dir($rootDir . '/' . $item) && is_file($rootDir . '/' . $item . '/login.php') && is_dir($rootDir . '/' . $item . '/system')) {
        $adminDirName = $item;
        break;
    }
}

if (isset($_POST['self_delete']) && $_POST['self_delete'] === '1') {
    @unlink(__FILE__);
    echo '<div style="font-family:sans-serif;padding:30px;color:#2e7d32;"><h2>Файл обновления успешно удалён с сервера!</h2></div>';
    exit;
}

function patchCopyRecursive(string $src, string $dst): void
{
    if (is_dir($src)) {
        if (!is_dir($dst)) {
            @mkdir($dst, 0755, true);
        }
        foreach (scandir($src) as $item) {
            if ($item === '.' || $item === '..') continue;
            patchCopyRecursive($src . '/' . $item, $dst . '/' . $item);
        }
    } elseif (is_file($src)) {
        $dir = dirname($dst);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @copy($src, $dst);
    }
}

function patchDeleteRecursive(string $target): void
{
    if (is_dir($target)) {
        foreach (scandir($target) as $item) {
            if ($item === '.' || $item === '..') continue;
            patchDeleteRecursive($target . '/' . $item);
        }
        @rmdir($target);
    } elseif (is_file($target)) {
        @unlink($target);
    }
}

function patchBackup(string $relPath, string $rootDir, string $backupDir, bool $doBackup): void
{
    if (!$doBackup) return;
    $relPath = ltrim($relPath, '/\\');
    $src = $rootDir . '/' . $relPath;
    if (!file_exists($src)) return;
    $dst = $backupDir . '/' . $relPath;
    patchCopyRecursive($src, $dst);
}

function patchRemove(string $relPath, string $rootDir, string $backupDir, bool $doBackup): void
{
    $relPath = ltrim($relPath, '/\\');
    $full = $rootDir . '/' . $relPath;
    if (!file_exists($full)) return;
    patchBackup($relPath, $rootDir, $backupDir, $doBackup);
    patchDeleteRecursive($full);
    echo "  - Удалено: /{$relPath}\n";
}

$isRun = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_update']));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<title>Обновление Danneo CMS 1.5.5 / 1.5.6 под PHP 8.x</title>
<style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f6f9; color: #222; padding: 30px; line-height: 1.5; }
    .box { max-width: 780px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    h1 { margin-top: 0; font-size: 22px; color: #1a3b5c; border-bottom: 2px solid #eef2f6; padding-bottom: 12px; }
    .info { background: #eef6ff; border-left: 4px solid #1976d2; padding: 12px 16px; margin-bottom: 20px; font-size: 14px; }
    .opt { display: block; background: #f9fafb; border: 1px solid #e1e5eb; padding: 14px 16px; border-radius: 6px; margin-bottom: 12px; cursor: pointer; }
    .opt:hover { border-color: #1976d2; }
    .opt input { margin-right: 10px; transform: scale(1.2); }
    .opt strong { font-size: 15px; }
    .opt small { display: block; color: #555; margin-left: 24px; margin-top: 4px; }
    .btn { background: #2e7d32; color: #fff; border: none; padding: 12px 24px; font-size: 16px; border-radius: 5px; cursor: pointer; font-weight: bold; }
    .btn:hover { background: #1b5e20; }
    .btn-del { background: #c62828; color: #fff; border: none; padding: 10px 20px; font-size: 14px; border-radius: 5px; cursor: pointer; margin-top: 15px; }
    pre { background: #1e1e1e; color: #d4d4d4; padding: 16px; border-radius: 6px; overflow-x: auto; font-size: 13px; line-height: 1.45; }
</style>
</head>
<body>
<div class="box">
    <h1>Модернизация и защита Danneo CMS 1.5.5 / 1.5.6</h1>
    <div class="info">
        <strong>Окружение:</strong> PHP <?= PHP_VERSION ?> | БД: <code><?= htmlspecialchars($namebase) ?></code> (префикс: <code><?= htmlspecialchars($basepref) ?></code>) | Админка: <code>/<?= htmlspecialchars($adminDirName) ?>/</code>
    </div>

<?php if (!$isRun): ?>
    <form method="post">
        <label class="opt">
            <input type="checkbox" name="opt_security" value="1" checked>
            <strong>1. Безопасность и полная совместимость с PHP 8.1 – 8.3 (Рекомендуется)</strong>
            <small>Перевод паролей с md5 на <code>password_hash()</code> с плавной миграцией при входе, защита <code>unserialize</code> в куках, устранение всех ошибок и <code>Deprecated</code> в ядре и админке на PHP 8.3, HTTP-заголовки защиты.</small>
        </label>

        <label class="opt">
            <input type="checkbox" name="opt_breadcrumbs" value="1" checked>
            <strong>2. Современные хлебные крошки Schema.org (BreadcrumbList)</strong>
            <small>Замена устаревшей разметки <code>data-vocabulary.org</code> на актуальный стандарт <code>schema.org/BreadcrumbList</code>, автоматическое добавление названия текущей страницы в конец цепочки.</small>
        </label>

        <label class="opt">
            <input type="checkbox" name="opt_cleanup" value="1">
            <strong>3. Удаление коммерции, SMS и геопривязки (Опционально)</strong>
            <small>Удаление <code>/core/shop/</code>, <code>Offers.php</code>, SMS-шлюзов, справочника стран/регионов/городов из профиля пользователя, админки и базы данных.</small>
        </label>

        <label class="opt">
            <input type="checkbox" name="opt_backup" value="1" checked>
            <strong>Создать резервную копию изменяемых файлов перед запуском</strong>
            <small>Копии оригинальных файлов будут сохранены в папку <code>/backup_danneo_.../</code> в корне сайта.</small>
        </label>

        <br>
        <button type="submit" name="run_update" value="1" class="btn">Запустить обновление</button>
    </form>
<?php else: ?>
    <pre><?php
    while (ob_get_level() > 0) {
        ob_end_flush();
    }

    $doSecurity    = !empty($_POST['opt_security']);
    $doBreadcrumbs = !empty($_POST['opt_breadcrumbs']);
    $doCleanup     = !empty($_POST['opt_cleanup']);
    $doBackup      = !empty($_POST['opt_backup']);
    $backupDir     = $rootDir . '/backup_danneo_' . date('Y-m-d_H-i-s');

    if ($doBackup) {
        @mkdir($backupDir, 0755, true);
        echo "Резервные копии сохраняются в: /" . basename($backupDir) . "/\n\n";
    }

    // =====================================================================
    // МОДУЛЬ 1: БЕЗОПАСНОСТЬ И СОВМЕСТИМОСТЬ С PHP 8.x
    // =====================================================================
    if ($doSecurity) {
        echo "=== 1. БЕЗОПАСНОСТЬ И СОВМЕСТИМОСТЬ С PHP 8.x ===\n";

        try {
            $conn = @mysqli_connect($hostname, $nameuser, $password, $namebase);
        } catch (Throwable $e) {
            $conn = false;
            echo "  [Внимание] Не удалось подключиться к БД: " . $e->getMessage() . "\n";
        }

        if ($conn) {
            mysqli_set_charset($conn, 'utf8mb4');
            $passTargets = [
                'users' => 'upass',
                'user'  => 'upass',
                'admin' => 'adpwd',
            ];
            foreach ($passTargets as $tblSuffix => $colName) {
                $fullTable = "{$basepref}_{$tblSuffix}";
                try {
                    $chkTbl = mysqli_query($conn, "SHOW TABLES LIKE '{$fullTable}'");
                    if ($chkTbl && mysqli_num_rows($chkTbl) > 0) {
                        $chkCol = mysqli_query($conn, "SHOW COLUMNS FROM `{$fullTable}` LIKE '{$colName}'");
                        if ($chkCol && mysqli_num_rows($chkCol) > 0) {
                            mysqli_query($conn, "ALTER TABLE `{$fullTable}` MODIFY `{$colName}` VARCHAR(255) NOT NULL DEFAULT ''");
                            echo "  [ОК] Поле {$fullTable}.{$colName} расширено до VARCHAR(255)\n";
                        }
                    }
                } catch (Throwable $e) {
                    echo "  [Пропуск] {$fullTable}.{$colName}: " . $e->getMessage() . "\n";
                }
            }
            mysqli_close($conn);
        }

        // Объявление свойств в DB.php
        $dbFile = $rootDir . '/core/classes/DB.php';
        if (is_file($dbFile)) {
            $code = file_get_contents($dbFile);
            if (strpos($code, 'public $server;') === false) {
                patchBackup('core/classes/DB.php', $rootDir, $backupDir, $doBackup);
                $code = str_replace('public $connid = 0;', "public \$connid = 0;\n\tpublic \$server;\n\tpublic \$user;\n\tpublic \$password;\n\tpublic \$database;", $code);
                file_put_contents($dbFile, $code);
                echo "  [ОК] Объявлены свойства в /core/classes/DB.php\n";
            }
        }

        // Исправление сигнатуры в Calendar.php
        $calFile = $rootDir . '/core/classes/Calendar.php';
        if (is_file($calFile)) {
            $code = file_get_contents($calFile);
            if (strpos($code, 'function OutputCalendar($ifmod = FALSE, $sqlinq)') !== false) {
                patchBackup('core/classes/Calendar.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($calFile, str_replace('function OutputCalendar($ifmod = FALSE, $sqlinq)', 'function OutputCalendar($ifmod, $sqlinq)', $code));
                echo "  [ОК] Исправлена сигнатура OutputCalendar() в Calendar.php\n";
            }
        }

        // Исправление совместимости с PHP 8.x в /admin/system/menu/nod.function.php
        $nodFnFile = $rootDir . '/' . $adminDirName . '/system/menu/nod.function.php';
        if (is_file($nodFnFile)) {
            $code = file_get_contents($nodFnFile);
            $orig = $code;

            // 1. Универсальный фикс сигнатуры menu_cat() (для 1.5.5 и 1.5.6)
            $code = preg_replace(
                '/function\s+menu_cat\s*\([^)]*?(\$ignore_cats?)\s*\)/',
                'function menu_cat($cid = 0, $level = 0, $mod = 0, $1 = array())',
                $code,
                1
            );
            $code = preg_replace(
                '/global\s+\$selectcat\s*,\s*\$catid\s*,\s*\$ignore_cats?\s*,\s*\$option\s*;/',
                'global $selectcat, $catid, $option;',
                $code
            );
            $code = preg_replace(
                '/if\s*\(\s*!\s*empty\(\s*(\$ignore_cats?)\s*\)\s*(?:AND|&&)\s*in_array\(/i',
                'if ( ! empty($1) && is_array($1) && in_array(',
                $code
            );

            // 2. Защита str_replace() от null в print_menu()
            $code = str_replace(
                "str_replace('_self', '', \$in['target'])",
                "str_replace('_self', '', (string)(\$in['target'] ?? ''))",
                $code
            );

            // 3. Проверка массива $conf в cache_menu()
            $code = str_replace(
                "\$type = (\$conf['setval'] == 'yes') ? 'print' : 'array';",
                "\$type = (is_array(\$conf) && (\$conf['setval'] ?? '') === 'yes') ? 'print' : 'array';",
                $code
            );

            if ($code !== $orig) {
                patchBackup($adminDirName . '/system/menu/nod.function.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($nodFnFile, $code);
                echo "  [ОК] Исправлена совместимость с PHP 8.x в /{$adminDirName}/system/menu/nod.function.php\n";
            }
        }

        // Защита preparse() в function.php (ядро и админка)
        foreach (['core/function.php', $adminDirName . '/core/function.php'] as $fnRel) {
            $fnFull = $rootDir . '/' . $fnRel;
            if (!is_file($fnFull)) continue;
            $code = file_get_contents($fnFull);
            $orig = $code;
            $code = str_replace('return $resursing = mb_strlen($resursing);', 'return $resursing = mb_strlen((string)$resursing);', $code);
            $code = str_replace('return $resursing = trim($resursing);', 'return $resursing = trim((string)$resursing);', $code);
            $code = str_replace("function check_length(\$value = '', \$min, \$max)", "function check_length(\$value, \$min, \$max)", $code);
            if ($code !== $orig) {
                patchBackup($fnRel, $rootDir, $backupDir, $doBackup);
                file_put_contents($fnFull, $code);
                echo "  [ОК] Обновлены строковые функции PHP 8.x в /{$fnRel}\n";
            }
        }
        // Добавление password_hash / password_verify в /core/function.php
        $funcFile = $rootDir . '/core/function.php';
        if (is_file($funcFile)) {
            $code = file_get_contents($funcFile);
            if (strpos($code, 'function dn_verify_password') === false) {
                patchBackup('core/function.php', $rootDir, $backupDir, $doBackup);
                $helper = <<<'PHP'

function dn_hash_password(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

function dn_verify_password(string $plain, string $storedHash, int $userId, $db, string $table): bool
{
    if ($storedHash === '') return false;
    if (strpos($storedHash, '$') === 0) {
        if (password_verify($plain, $storedHash)) {
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT) && $userId > 0) {
                $newHash = dn_hash_password($plain);
                $db->query("UPDATE {$table} SET upass = '" . $db->escape($newHash) . "' WHERE userid = '" . intval($userId) . "'");
            }
            return true;
        }
        return false;
    }
    if (strlen($storedHash) === 32 && hash_equals(strtolower($storedHash), md5($plain))) {
        if ($userId > 0) {
            $newHash = dn_hash_password($plain);
            $db->query("UPDATE {$table} SET upass = '" . $db->escape($newHash) . "' WHERE userid = '" . intval($userId) . "'");
        }
        return true;
    }
    return false;
}
PHP;
                $code = rtrim($code);
                $code = (substr($code, -2) === '?>') ? substr($code, 0, -2) . $helper . "\n?>" : $code . $helper . "\n";
                file_put_contents($funcFile, $code);
                echo "  [ОК] Добавлены функции password_hash/password_verify в /core/function.php\n";
            }
        }

        // Добавление dn_verify_admin_password в /admin/core/function.php
        $admFuncFile = $rootDir . '/' . $adminDirName . '/core/function.php';
        if (is_file($admFuncFile)) {
            $code = file_get_contents($admFuncFile);
            if (strpos($code, 'function dn_verify_admin_password') === false) {
                patchBackup($adminDirName . '/core/function.php', $rootDir, $backupDir, $doBackup);
                $admHelper = <<<'PHP'

function dn_verify_admin_password(string $plain, string $storedHash, int $adminId, $db, string $table): bool
{
    if ($storedHash === '') return false;
    if (strpos($storedHash, '$') === 0) {
        if (password_verify($plain, $storedHash)) {
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT) && $adminId > 0) {
                $newHash = password_hash($plain, PASSWORD_DEFAULT);
                $db->query("UPDATE {$table} SET adpwd = '" . $db->escape($newHash) . "' WHERE admid = '" . intval($adminId) . "'");
            }
            return true;
        }
        return false;
    }
    if (strlen($storedHash) === 32 && hash_equals(strtolower($storedHash), md5($plain))) {
        if ($adminId > 0) {
            $newHash = password_hash($plain, PASSWORD_DEFAULT);
            $db->query("UPDATE {$table} SET adpwd = '" . $db->escape($newHash) . "' WHERE admid = '" . intval($adminId) . "'");
        }
        return true;
    }
    return false;
}
PHP;
                $code = rtrim($code);
                $code = (substr($code, -2) === '?>') ? substr($code, 0, -2) . $admHelper . "\n?>" : $code . $admHelper . "\n";
                file_put_contents($admFuncFile, $code);
                echo "  [ОК] Добавлена функция проверки пароля админа в /{$adminDirName}/core/function.php\n";
            }
        }

        // Обновление авторизации администраторов в /admin/core/classes/Session.php
        $sessFile = $rootDir . '/' . $adminDirName . '/core/classes/Session.php';
        if (is_file($sessFile)) {
            $code = file_get_contents($sessFile);
            $orig = $code;
            $code = str_replace("unserialize(\$_COOKIE[ACOOKIE])", "unserialize(\$_COOKIE[ACOOKIE], array('allowed_classes' => false))", $code);
            $code = preg_replace(
                '/if\s*\(\s*\$inquiry\[\'adpwd\'\]\s*==\s*\$pwd\s*AND\s*isset\(\$inquiry\[\'admid\'\]\)\s*\)\s*\{\s*\$lastsess/s',
                "if (isset(\$inquiry['admid']) AND dn_verify_admin_password(\$adpwd, \$inquiry['adpwd'], intval(\$inquiry['admid']), \$db, \$basepref.'_admin'))\n\t\t{\n\t\t\t\$lastsess",
                $code
            );
            $code = preg_replace(
                '/if\s*\(\s*\$inquiry\[\'adpwd\'\]\s*==\s*\$pwd\s*AND\s*isset\(\$inquiry\[\'admid\'\]\)\s*\)\s*\{\s*\$sesspwd\s*=\s*md5\(\$pwd\.SALT_ADMIN\);/s',
                "if (isset(\$inquiry['admid']) AND dn_verify_admin_password(\$adpwd, \$inquiry['adpwd'], intval(\$inquiry['admid']), \$db, \$basepref.'_admin'))\n\t\t{\n\t\t\t\$fresh = \$db->fetchrow(\$db->query(\"SELECT adpwd FROM \".\$basepref.\"_admin WHERE admid = '\".intval(\$inquiry['admid']).\"'\"));\n\t\t\t\$sesspwd = md5(\$fresh['adpwd'].SALT_ADMIN);",
                $code
            );
            if ($code !== $orig) {
                patchBackup($adminDirName . '/core/classes/Session.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($sessFile, $code);
                echo "  [ОК] Обновлена проверка паролей админов в /{$adminDirName}/core/classes/Session.php\n";
            }
        }

        // Защита unserialize и фикс $page_mod{0} в /admin/init.php
        $admInitFile = $rootDir . '/' . $adminDirName . '/init.php';
        if (is_file($admInitFile)) {
            $code = file_get_contents($admInitFile);
            $orig = $code;
            $code = str_replace("unserialize(\$_COOKIE[ACOOKIE])", "unserialize(\$_COOKIE[ACOOKIE], array('allowed_classes' => false))", $code);
            $code = str_replace("unserialize(\$_COOKIE[PCOOKIE])", "unserialize(\$_COOKIE[PCOOKIE], array('allowed_classes' => false))", $code);
            $code = str_replace('$page_mod{0}', '$page_mod[0]', $code);
            if ($code !== $orig) {
                patchBackup($adminDirName . '/init.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($admInitFile, $code);
                echo "  [ОК] Обновлена защита кук и PHP 8.x в /{$adminDirName}/init.php\n";
            }
        }

        // Обновление сохранения паролей при создании/редактировании админов в /admin/system/amanage/index.php
        $amanageFile = $rootDir . '/' . $adminDirName . '/system/amanage/index.php';
        if (is_file($amanageFile)) {
            $code = file_get_contents($amanageFile);
            $orig = $code;
            $code = preg_replace('/preparse\(\s*\$([a-zA-Z0-9_]+)\s*,\s*THIS_MD_5\s*\)/', 'password_hash($$1, PASSWORD_DEFAULT)', $code);
            if ($code !== $orig) {
                patchBackup($adminDirName . '/system/amanage/index.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($amanageFile, $code);
                echo "  [ОК] Обновлено создание/смена паролей админов в /{$adminDirName}/system/amanage/index.php\n";
            }
        }

        $ubFile = $rootDir . '/core/userbase/danneo/danneo.user.php';
        if (is_file($ubFile)) {
            $code = file_get_contents($ubFile);
            $orig = $code;
            $code = str_replace("unserialize(\$_COOKIE[\$this->data['cookie']])", "unserialize(\$_COOKIE[\$this->data['cookie']], array('allowed_classes' => false))", $code);
            $code = str_replace("if (md5(\$pass) == \$newuser['upass'] AND \$newuser['active'])", "if (\$newuser['active'] AND dn_verify_password(\$pass, \$newuser['upass'], intval(\$newuser['userid']), \$this->db, \$this->data['table']))", $code);
            $code = str_replace("SET upass = '\".md5(\$edit['pass']).\"'", "SET upass = '\".\$this->db->escape(dn_hash_password(\$edit['pass'])).\"'", $code);
            if ($code !== $orig) {
                patchBackup('core/userbase/danneo/danneo.user.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($ubFile, $code);
                echo "  [ОК] Обновлена авторизация и защита кук в danneo.user.php\n";
            }
        }

        $uIdx = $rootDir . '/mod/user/index.php';
        if (is_file($uIdx)) {
            $code = file_get_contents($uIdx);
            if (strpos($code, '$passw = md5($onepassw);') !== false) {
                patchBackup('mod/user/index.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($uIdx, str_replace('$passw = md5($onepassw);', '$passw = dn_hash_password($onepassw);', $code));
                echo "  [ОК] Обновлена смена пароля в /mod/user/index.php\n";
            }
        }

        $uReg = $rootDir . '/mod/user/register.php';
        if (is_file($uReg)) {
            $code = file_get_contents($uReg);
            if (strpos($code, 'md5($regpassw)') !== false) {
                patchBackup('mod/user/register.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($uReg, str_replace('md5($regpassw)', 'dn_hash_password($regpassw)', $code));
                echo "  [ОК] Обновлена регистрация в /mod/user/register.php\n";
            }
        }

        $admTpl = $rootDir . '/' . $adminDirName . '/core/classes/Template.php';
        if (is_file($admTpl)) {
            $code = file_get_contents($admTpl);
            if (strpos($code, 'parse_str(parse_url($url, PHP_URL_QUERY), $nod);') !== false) {
                patchBackup($adminDirName . '/core/classes/Template.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($admTpl, str_replace('parse_str(parse_url($url, PHP_URL_QUERY), $nod);', 'parse_str((string)parse_url($url, PHP_URL_QUERY), $nod);', $code));
                echo "  [ОК] Исправлен вызов parse_str() в /{$adminDirName}/core/classes/Template.php\n";
            }
        }
                // Замена фигурных скобок $str{0} на квадратные $str[0] в Markdown.php
        $mdFile = $rootDir . '/' . $adminDirName . '/core/classes/Markdown.php';
        if (is_file($mdFile)) {
            $code = file_get_contents($mdFile);
            $newCode = preg_replace('/(\$[a-zA-Z0-9_]+)\{([^\}]+)\}/', '$1[$2]', $code, -1, $cnt);
            if ($cnt > 0 && $newCode !== null) {
                patchBackup($adminDirName . '/core/classes/Markdown.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($mdFile, $newCode);
                echo "  [ОК] Исправлен синтаксис фигурных скобок в /{$adminDirName}/core/classes/Markdown.php\n";
            }
        }


        $vidAdm = $rootDir . '/' . $adminDirName . '/mod/video/index.php';
        if (is_file($vidAdm)) {
            $code = file_get_contents($vidAdm);
            $orig = $code;
			            $code = preg_replace('/reset\s*\(\s*(\$[a-zA-Z0-9_]+)\s*\)\s*;\s*while\s*\(\s*list\s*\(\s*(\$[a-zA-Z0-9_]+)\s*,\s*(\$[a-zA-Z0-9_]+)\s*\)\s*=\s*each\s*\(\s*\1\s*\)\s*\)/', 'foreach ($1 as $2 => $3)', $code);
            $code = preg_replace('/while\s*\(\s*list\s*\(\s*(\$[a-zA-Z0-9_]+)\s*\)\s*=\s*each\s*\(\s*(\$[a-zA-Z0-9_]+)\s*\)\s*\)/', 'foreach (array_keys($2) as $1)', $code);
            if ($code !== $orig) {
                patchBackup($adminDirName . '/mod/video/index.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($vidAdm, $code);
                echo "  [ОК] Устаревшие циклы each() заменены на foreach в /{$adminDirName}/mod/video/index.php\n";
            }
        }

        $protFile = $rootDir . '/core/includes/protect.php';
        if (is_file($protFile)) {
            $code = file_get_contents($protFile);
            if (strpos($code, 'X-Content-Type-Options') === false) {
                patchBackup('core/includes/protect.php', $rootDir, $backupDir, $doBackup);
                $hdr = "\nif (!headers_sent()) {\n    header('X-Frame-Options: SAMEORIGIN');\n    header('X-Content-Type-Options: nosniff');\n    header('Referrer-Policy: strict-origin-when-cross-origin');\n}\n";
                $code = preg_replace('/(defined\(\'DNREAD\'\)\s*OR\s*die\([^;]+;\s*)/i', "$1" . $hdr, $code, 1);
                file_put_contents($protFile, $code);
                echo "  [ОК] Добавлены HTTP-заголовки безопасности в /core/includes/protect.php\n";
            }
        }

        foreach ([$adminDirName . '/core/permission.php', $adminDirName . '/init.php', 'core/init.php'] as $verRel) {
            $verFull = $rootDir . '/' . $verRel;
            if (!is_file($verFull)) continue;
            $vCode = file_get_contents($verFull);
            if (preg_match('/define\(\s*[\'"]VERSION[\'"]\s*,\s*[\'"]1\.5\.[56][\'"]\s*\)/', $vCode)) {
                patchBackup($verRel, $rootDir, $backupDir, $doBackup);
                $vCode = preg_replace('/(define\(\s*[\'"]VERSION[\'"]\s*,\s*[\'"])1\.5\.[56]([\'"]\s*\))/', '${1}1.5.7${2}', $vCode);
                file_put_contents($verFull, $vCode);
                                echo "  [ОК] Версия движка обновлена до 1.5.7 в /{$verRel}\n";
            }
        }
        echo "\n";
    // =====================================================================
    // МОДУЛЬ 2: ХЛЕБНЫЕ КРОШКИ SCHEMA.ORG
    // =====================================================================
    if ($doBreadcrumbs) {
        echo "=== 2. ХЛЕБНЫЕ КРОШКИ SCHEMA.ORG (BreadcrumbList) ===\n";
        $tplClass = $rootDir . '/core/classes/Template.php';
        if (is_file($tplClass)) {
            $code = file_get_contents($tplClass);
            if (strpos($code, 'data-vocabulary.org') !== false) {
                patchBackup('core/classes/Template.php', $rootDir, $backupDir, $doBackup);
                $newBreadCode = <<<'PHP'
		if ( ! empty($global['insert']['breadcrumb']))
		{
			$raw_crumbs = is_array($global['insert']['breadcrumb'])
				? $global['insert']['breadcrumb']
				: array($global['insert']['breadcrumb']);

			if (!empty($global['insert']['current']))
			{
				$last_text = trim(strip_tags(end($raw_crumbs)));
				$curr_text = trim(strip_tags($global['insert']['current']));
				if ($curr_text !== '' && mb_strtolower($last_text, 'UTF-8') !== mb_strtolower($curr_text, 'UTF-8'))
				{
					$raw_crumbs[] = $curr_text;
				}
			}

			$pos = ($global['dn'] !== 'home') ? 2 : 1;
			$formatted_crumbs = array();
			$schemaItem = 'https://' . 'schema.org' . '/ListItem';

			foreach ($raw_crumbs as $crumb)
			{
				if (preg_match('%<a\s+href=["\'](.*?)["\'][^>]*>(.*?)</a>%is', $crumb, $m))
				{
					$formatted_crumbs[] = '<span itemprop="itemListElement" itemscope itemtype="' . $schemaItem . '">'
						. '<a href="' . $m[1] . '" itemprop="item"><span itemprop="name">' . $m[2] . '</span></a>'
						. '<meta itemprop="position" content="' . $pos . '">'
						. '</span>';
				}
				else
				{
					$formatted_crumbs[] = '<span itemprop="itemListElement" itemscope itemtype="' . $schemaItem . '">'
						. '<span itemprop="name">' . strip_tags($crumb) . '</span>'
						. '<meta itemprop="position" content="' . $pos . '">'
						. '</span>';
				}
				$pos++;
			}

			$global['insert']['breadcrumb'] = $this->parse(array
				(
					'url_root'  => DNROOT,
					'separate'  => $config['separate_crumb'],
					'current'   => $global['insert']['current'],
					'crumbs'    => implode($config['separate_crumb'], $formatted_crumbs),
					'lang_home' => $lang['home'],
					'mod'       => $global['dn']
				),
				$this->parsein($this->create('breadcrumb'))
			);
		}
PHP;
                $code = preg_replace('/\s*if\s*\(\s*!\s*empty\(\$global\[\'insert\'\]\[\'breadcrumb\'\]\)\s*\)\s*\{.*?\n\t\t\}/s', "\n" . $newBreadCode, $code, 1);
                file_put_contents($tplClass, $code);
                echo "  [ОК] Обновлён генератор крошек в /core/classes/Template.php\n";
            }
        }

        $schemaList = 'https://' . 'schema.org' . '/BreadcrumbList';
        $schemaItem = 'https://' . 'schema.org' . '/ListItem';
        $newBreadTpl = '<div id="{mod}" class="breadcrumb" itemscope itemtype="' . $schemaList . '">' . "\n"
                     . "\t<h1>{current}</h1>\n"
                     . "\t<!--if:parent:yes--><span itemprop=\"itemListElement\" itemscope itemtype=\"{$schemaItem}\"><a href=\"{url_root}\" itemprop=\"item\"><span itemprop=\"name\">{lang_home}</span></a><meta itemprop=\"position\" content=\"1\"></span>{separate}<!--if-->{crumbs}\n"
                     . "</div>\n";

        foreach (glob($rootDir . '/template/*/breadcrumb.tpl') as $bTpl) {
            $rel = ltrim(str_replace($rootDir, '', $bTpl), '/');
            if (strpos(file_get_contents($bTpl), 'data-vocabulary.org') !== false) {
                patchBackup($rel, $rootDir, $backupDir, $doBackup);
                file_put_contents($bTpl, $newBreadTpl);
                echo "  [ОК] Обновлён шаблон /{$rel}\n";
            }
        }
        echo "\n";
    }
    
            // Замена Twitter, Facebook и Google+ на MAX в настройках соцсетей
        $maxIconRel = 'up/social/big/max.png';
        $maxIconFull = $rootDir . '/' . $maxIconRel;
        if (!is_file($maxIconFull) && function_exists('imagecreatetruecolor')) {
            @mkdir(dirname($maxIconFull), 0755, true);
            $im = imagecreatetruecolor(32, 32);
            imagesavealpha($im, true);
            $bg = imagecolorallocate($im, 0, 119, 255);
            imagefill($im, 0, 0, $bg);
            $white = imagecolorallocate($im, 255, 255, 255);
            imagestring($im, 5, 3, 8, 'MAX', $white);
            @imagepng($im, $maxIconFull);
            imagedestroy($im);
            @mkdir($rootDir . '/up/social', 0755, true);
            @copy($maxIconFull, $rootDir . '/up/social/max.png');
        }

        $newSocialJson = json_encode([
            ['posit' => 0, 'link' => 'https://max.ru{link}&text={title}', 'icon' => 'up/social/big/max.png', 'alt' => 'MAX', 'act' => 'yes'],
            ['posit' => 1, 'link' => 'https://vk.com{link}&title={title}', 'icon' => 'up/social/big/vk.png', 'alt' => 'ВКонтакте', 'act' => 'yes'],
            ['posit' => 2, 'link' => 'https://ok.ru{link}&title={title}', 'icon' => 'up/social/big/odnoklassniki.png', 'alt' => 'Одноклассники', 'act' => 'yes'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $connSoc = @mysqli_connect($hostname, $nameuser, $password, $namebase);
            if ($connSoc) {
                mysqli_set_charset($connSoc, 'utf8mb4');
                $escJson = mysqli_real_escape_string($connSoc, $newSocialJson);
                mysqli_query($connSoc, "UPDATE `{$basepref}_settings` SET setval = '{$escJson}' WHERE setname = 'social'");
                mysqli_close($connSoc);
                echo "  [ОК] Соцсети в БД обновлены: добавлен MAX вместо Twitter/Facebook/Google+\n";
            }
        } catch (Throwable $e) {
            echo "  [Пропуск] Обновление соцсетей в БД: " . $e->getMessage() . "\n";
        }

        $cacheCfgFile = $rootDir . '/cache/cache.config.php';
        if (is_file($cacheCfgFile)) {
            $cCode = file_get_contents($cacheCfgFile);
            $newCCode = preg_replace("/'social'\s*=>\s*'.*?',/s", "'social'=>'" . str_replace("'", "\\'", $newSocialJson) . "',", $cCode, 1, $sCnt);
            if ($sCnt > 0 && $newCCode !== null) {
                patchBackup('cache/cache.config.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($cacheCfgFile, $newCCode);
                echo "  [ОК] Кеш настроек /cache/cache.config.php обновлён под MAX\n";
            }
        }

    // =====================================================================
    // МОДУЛЬ 3: УДАЛЕНИЕ КОММЕРЦИИ, SMS И ГЕОПРИВЯЗКИ
    // =====================================================================
    if ($doCleanup) {
        echo "=== 3. УДАЛЕНИЕ КОММЕРЦИИ, SMS И ГЕОПРИВЯЗКИ ===\n";

        foreach (['core/init.php', $adminDirName . '/init.php'] as $iniRel) {
            $iniFull = $rootDir . '/' . $iniRel;
            if (!is_file($iniFull)) continue;
            $code = file_get_contents($iniFull);
            $orig = $code;
            $code = preg_replace('/\/\*\*\s*\*\s*Service SMS\s*\*\/.*?elseif\s*\(\$(?:config|conf)\[\'service_sms\'\]\s*==\s*\'smsru\'\)\s*\{.*?\}\s*/s', '', $code, 1);
            $code = preg_replace('/\/\*\*\s*\*\s*currency\s*\*\/.*?if\s*\(isset\(\$config\[\'catalog\'\]\).*?\n\}\s*/s', '', $code, 1);
            if ($code !== $orig) {
                patchBackup($iniRel, $rootDir, $backupDir, $doBackup);
                file_put_contents($iniFull, $code);
                echo "  [ОК] Очищен /{$iniRel} от SMS и валют\n";
            }
        }

        $admIdx = $rootDir . '/' . $adminDirName . '/index.php';
        if (is_file($admIdx)) {
            $code = file_get_contents($admIdx);
            if (strpos($code, 'new CacheCountry') !== false) {
                patchBackup($adminDirName . '/index.php', $rootDir, $backupDir, $doBackup);
                $code = preg_replace('/\/\*\*\s*\*\s*Cache country\s*\*\/.*?\$ccountry->cachecountry\(\);\s*\}\s*/s', '', $code, 1);
                file_put_contents($admIdx, $code);
                echo "  [ОК] Удалён вызов CacheCountry из /{$adminDirName}/index.php\n";
            }
        }

        $tplClass = $rootDir . '/core/classes/Template.php';
        if (is_file($tplClass)) {
            $code = file_get_contents($tplClass);
            $newCode = preg_replace('/^\s*\$this->basket\(\);\s*$/m', '', $code, 1, $cnt);
            if ($cnt > 0) {
                patchBackup('core/classes/Template.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($tplClass, $newCode);
                echo "  [ОК] Отключён вызов basket() в /core/classes/Template.php\n";
            }
        }
        $ubFile = $rootDir . '/core/userbase/danneo/danneo.user.php';
        if (is_file($ubFile)) {
            $code = file_get_contents($ubFile);
            $orig = $code;
            $code = preg_replace('/<tr>\s*<td>\'\.\$lang\[\'country\'\].*?<td><input name="edit\[city\]".*?<\/tr>/s', '', $code, 1);
            $code = preg_replace('/\/\*\*\s*\*\s*Страна,\s*регион\s*\*\/.*?if\s*\(\$user\[\'countryid\'\]\s*>\s*0\)\s*\{\s*\$profile\.=.*?\$tm->manuale\[\'rows\'\]\);\s*\}/s', '', $code, 1);
            if ($code !== $orig) {
                patchBackup('core/userbase/danneo/danneo.user.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($ubFile, $code);
                echo "  [ОК] Удалена геопривязка из danneo.user.php\n";
            }
        }

        $uIdx = $rootDir . '/mod/user/index.php';
        if (is_file($uIdx)) {
            $code = file_get_contents($uIdx);
            $orig = $code;
            $code = preg_replace('/\$country\s*=\s*array\(\);\s*\$get_country\s*=\s*DNDIR\.\'cache\/cache\.country\.php\';.*?\$citysel\s*=\s*null;.*?(?=\$tm->parseprint)/s', "\$countrysel = \$statesel = \$citysel = '';\n\t\t", $code, 1);
            $code = preg_replace('/if\s*\(empty\(\$(?:country|region|city)\)\)\s*\{\s*\$tm->error\([^)]+\);\s*\}/s', '', $code);
            $code = preg_replace('/if\s*\(\$city\s*==\s*\'other\'\s*AND\s*\$edit\[\'city\'\]\s*==\s*\'\'\)\s*\{\s*\$tm->error\([^)]+\);\s*\}/s', '', $code);
            $code = str_replace(
                ["countryid = '\".\$db->escape(\$country).\"',", "regionid  = '\".\$db->escape(\$region).\"',", "cityid    = '\".\$db->escape(\$city).\"',"],
                ["countryid = '0',", "regionid  = '0',", "cityid    = '0',"],
                $code
            );
            if ($code !== $orig) {
                patchBackup('mod/user/index.php', $rootDir, $backupDir, $doBackup);
                file_put_contents($uIdx, $code);
                echo "  [ОК] Отключена геопривязка в /mod/user/index.php\n";
            }
        }

        $toRemove = [
            'core/shop',
            'core/classes/Offers.php',
            'core/classes/sms',
            $adminDirName . '/system/geo',
            $adminDirName . '/system/sms',
            $adminDirName . '/core/classes/cache/CacheCountry.php',
            'cache/cache.country.php',
        ];
        foreach ($toRemove as $target) {
            patchRemove($target, $rootDir, $backupDir, $doBackup);
        }

        try {
            $conn = @mysqli_connect($hostname, $nameuser, $password, $namebase);
        } catch (Throwable $e) {
            $conn = false;
        }

        if ($conn) {
            mysqli_set_charset($conn, 'utf8mb4');
            foreach (["{$basepref}_country", "{$basepref}_country_region", "{$basepref}_country_city", "{$basepref}_firms_photo", "{$basepref}_firms_video"] as $tbl) {
                try {
                    mysqli_query($conn, "DROP TABLE IF EXISTS `{$tbl}`");
                    echo "  - Удалена таблица БД: {$tbl}\n";
                } catch (Throwable $e) {
                    echo "  [Пропуск] Таблица {$tbl}: " . $e->getMessage() . "\n";
                }
            }
            try {
                mysqli_query($conn, "DELETE FROM `{$basepref}_settings` WHERE setopt = 'sms'");
            } catch (Throwable $e) {
            }
            mysqli_close($conn);
        }
        echo "\n";
    }
}
    echo "========================================\n";
    echo "ОБНОВЛЕНИЕ УСПЕШНО ЗАВЕРШЕНО!\n";
    ?></pre>
    <form method="post">
        <button type="submit" name="self_delete" value="1" class="btn-del">Удалить файл обновления с сервера</button>
    </form>
<?php endif; ?>
</div>
</body>
</html>
