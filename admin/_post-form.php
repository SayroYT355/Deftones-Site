<?php
$token = tp7Escape(currentCsrfToken());
?>
<form class="blog-form tp7-post-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= $token ?>">
    <?php foreach ($errors as $error): ?>
        <p class="tp7-message tp7-message-error" role="alert"><?= tp7Escape($error) ?></p>
    <?php endforeach; ?>

    <label for="post-title">Título
        <input id="post-title" name="title" type="text" minlength="4" maxlength="120" required value="<?= tp7Escape($values['title']) ?>">
    </label>

    <label for="post-content">Contenido
        <textarea id="post-content" name="content" rows="10" minlength="20" maxlength="10000" required><?= tp7Escape($values['content']) ?></textarea>
    </label>

    <label for="post-category">Categoría
        <select id="post-category" name="category_id" required>
            <option value="">Elegí una categoría</option>
            <?php foreach ($options['categories'] as $category): ?>
                <option value="<?= tp7Escape($category['id']) ?>"<?= (string)$values['category_id'] === (string)$category['id'] ? ' selected' : '' ?>><?= tp7Escape($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label for="post-status">Estado
        <select id="post-status" name="status_id" required>
            <option value="">Elegí un estado</option>
            <?php foreach ($options['statuses'] as $status): ?>
                <option value="<?= tp7Escape($status['id']) ?>"<?= (string)$values['status_id'] === (string)$status['id'] ? ' selected' : '' ?>><?= tp7Escape($status['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label for="post-author">Autor
        <select id="post-author" name="author_id" required>
            <option value="">Elegí un autor</option>
            <?php foreach ($options['users'] as $user): ?>
                <option value="<?= tp7Escape($user['id']) ?>"<?= (string)$values['author_id'] === (string)$user['id'] ? ' selected' : '' ?>><?= tp7Escape($user['full_name']) ?> (@<?= tp7Escape($user['username']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>

    <div class="tp7-form-actions">
        <button class="btn" type="submit"><?= tp7Escape($submitLabel) ?></button>
        <a class="btn btn-secondary" href="index.php">Cancelar</a>
    </div>
</form>
