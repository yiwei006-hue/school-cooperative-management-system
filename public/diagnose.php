<?php
/**
 * 部署诊断页（临时用，确认正常后请删除）
 *
 * 用法：
 * 1) 上传到服务器后访问：/public/diagnose.php
 * 2) 看输出里的红色错误项来定位 HTTP 500 原因
 *
 * 兼容性说明：为尽量兼容较旧的 PHP（例如 5.6 / 7.0 / 7.3），本文件避免使用：
 * - strict_types / 标量类型声明 / 返回类型
 * - Throwable（PHP 7+）/ ??（PHP 7+）
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: text/plain; charset=utf-8');

function ok($label, $value = 'OK') {
    echo "[OK] {$label}: {$value}\n";
}

function bad($label, $value) {
    echo "[ERR] {$label}: {$value}\n";
}

echo "=== School Cooperative Diagnose ===\n";
echo "Time: " . date('c') . "\n";
echo "PHP: " . PHP_VERSION . "\n";
echo "SAPI: " . PHP_SAPI . "\n";
echo "DocumentRoot: " . (isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : '(unknown)') . "\n";
echo "Script: " . (__FILE__) . "\n\n";

// 1) PHP 扩展检查
if (class_exists('PDO')) {
    ok('PDO class', 'loaded');
} else {
    bad('PDO class', 'NOT loaded（去 cPanel -> Select PHP Version/Extensions 打开 PDO）');
}

if (extension_loaded('pdo_mysql')) {
    ok('pdo_mysql', 'loaded');
} else {
    bad('pdo_mysql', 'NOT loaded（需要开启 PDO MySQL / pdo_mysql 扩展）');
}

echo "\n";

// 2) 项目结构检查（相对 public 目录）
$root = realpath(__DIR__ . '/..');
if ($root === false) {
    bad('Project root', '无法定位（public 的上级目录不存在？）');
    exit;
}
ok('Project root', $root);

$mustFiles = [
    $root . '/app/config/database.php',
    $root . '/app/core/Database.php',
    $root . '/app/core/Auth.php',
    $root . '/public/login.php',
];

foreach ($mustFiles as $f) {
    if (is_file($f)) {
        ok('File exists', $f);
    } else {
        bad('File missing', $f);
    }
}

echo "\n";

// 3) database.php 是否能加载（不打印密码）
$dbConfigFile = $root . '/app/config/database.php';
if (!is_file($dbConfigFile)) {
    bad('DB config', 'app/config/database.php 不存在');
    exit;
}

// 捕获包含错误（例如文件开头被改成 k?php / BOM 等）
try {
    require_once $dbConfigFile;
    ok('DB config include', 'loaded');
} catch (Exception $e) {
    bad('DB config include', $e->getMessage());
    exit;
}

// 检查常量是否定义
$required = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_CHARSET'];
foreach ($required as $c) {
    if (defined($c)) {
        if ($c === 'DB_PASS') {
            ok($c, '(hidden)');
        } else {
            ok($c, (string)constant($c));
        }
    } else {
        bad($c, 'NOT defined（检查 app/config/database.php 是否正确）');
    }
}

echo "\n";

// 4) 尝试数据库连接（失败会给出明确报错）
if (!class_exists('PDO') || !extension_loaded('pdo_mysql')) {
    bad('DB connect', '跳过（PDO 或 pdo_mysql 未启用）');
    exit;
}

if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER') || !defined('DB_PASS') || !defined('DB_CHARSET')) {
    bad('DB connect', '跳过（数据库配置常量缺失）');
    exit;
}

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));
    ok('DB connect', 'success');
    $ver = $pdo->query('SELECT VERSION() AS v')->fetch();
    ok('MySQL version', isset($ver['v']) ? (string)$ver['v'] : 'unknown');
} catch (Exception $e) {
    bad('DB connect', $e->getMessage());
}

echo "\n=== END ===\n";

