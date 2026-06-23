<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Lean & QMS Platform') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { teal: { 400: '#2dd4bf', 500: '#14b8a6', 600: '#0d9488' } }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
    <meta name="csrf-token" content="<?= htmlspecialchars((new Csrf())->getToken(), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="h-full bg-slate-950 text-slate-200 antialiased">
<div class="min-h-screen flex flex-col">
<?php require_once __DIR__ . '/nav.php'; ?>
<main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full">