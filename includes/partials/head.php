<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'EduCare CRM';
$bodyClass = $bodyClass ?? '';
$extraStyles = $extraStyles ?? [];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link href="assets/vendor/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <?php foreach ($extraStyles as $style): ?>
        <link href="<?= e($style) ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
