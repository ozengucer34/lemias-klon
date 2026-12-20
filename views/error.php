<section class="error-page">
    <p class="eyebrow"><?= h($status) ?></p>
    <h1><?= h($title) ?></h1>
    <p><?= h($message) ?></p>
    <a class="button button-outline" href="<?= ($user['role'] ?? '') === 'admin' ? ADMIN_PATH : '/' ?>"><?= ($user['role'] ?? '') === 'admin' ? 'Yönetim paneli' : 'Ana sayfa' ?></a>
</section>
