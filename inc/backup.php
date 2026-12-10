<?php
/* النسخ الاحتياطي لقاعدة البيانات (SQLite أو MySQL) */
function backup_dir(): string
{
    $d = ROOT . '/data/backups';
    if (!is_dir($d)) mkdir($d, 0775, true);
    if (!is_file("$d/.htaccess")) file_put_contents("$d/.htaccess", "Require all denied\n");
    return $d;
}

function run_backup(): array
{
    $dir = backup_dir();
    $stamp = date('Y-m-d_His');
    try {
        if (is_mysql()) {
            $file = "$dir/backup-$stamp.sql";
            $fh = fopen($file, 'w');
            fwrite($fh, "-- نسخة احتياطية لمتجر " . setting('store_name', 'بن ياسين') . " " . now() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
            foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
                $create = db()->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
                fwrite($fh, "\nDROP TABLE IF EXISTS `$t`;\n$create;\n");
                $st = db()->query("SELECT * FROM `$t`");
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $vals = array_map(fn($v) => $v === null ? 'NULL' : db()->quote((string)$v), array_values($r));
                    fwrite($fh, "INSERT INTO `$t` VALUES (" . implode(',', $vals) . ");\n");
                }
            }
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($fh);
        } else {
            $file = "$dir/backup-$stamp.sqlite";
            db()->exec('VACUUM INTO ' . db()->quote($file));
        }
    } catch (Throwable $e) {
        return [false, 'تعذر إنشاء النسخة: ' . $e->getMessage()];
    }
    if (function_exists('gzencode') && is_file($file)) {
        file_put_contents("$file.gz", gzencode((string)file_get_contents($file), 6));
        unlink($file);
        $file .= '.gz';
    }
    $keep = max(3, (int)setting('backup_keep', '14'));
    $all = glob("$dir/backup-*") ?: [];
    rsort($all);
    foreach (array_slice($all, $keep) as $old) @unlink($old);
    set_setting('backup_last', now());
    return [true, basename($file)];
}

function list_backups(): array
{
    $all = glob(backup_dir() . '/backup-*') ?: [];
    rsort($all);
    return array_map(fn($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => date('Y-m-d H:i', filemtime($f))], $all);
}
