USE deftones_blog_tp6;

-- Datos ficticios: hash bcrypt de ejemplo; no es una credencial real.
INSERT INTO users (username, email, password_hash, full_name) VALUES
    ('alex_rock', 'alex@example.test', '$2y$12$Jr0KygIjduhUOlUSQE4PjOJ7QSVieD32cywte3kIql2Cbjw9KlkEa', 'Alex Ruiz'),
    ('sam_music', 'sam@example.test', '$2y$12$Jr0KygIjduhUOlUSQE4PjOJ7QSVieD32cywte3kIql2Cbjw9KlkEa', 'Sam Torres');

INSERT INTO roles (name) VALUES
    ('admin'),
    ('miembro');

INSERT INTO categories (name, slug, description) VALUES
    ('Discografía', 'discografia', 'Análisis y comentarios sobre los álbumes.'),
    ('Noticias', 'noticias', 'Novedades y actualidad de la banda.');

INSERT INTO post_statuses (name, slug) VALUES
    ('Publicada', 'publicada'),
    ('Borrador', 'borrador');

INSERT INTO tags (name, slug) VALUES
    ('White Pony', 'white-pony'),
    ('Producción', 'produccion');

INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users AS u
INNER JOIN roles AS r ON r.name = 'miembro'
WHERE u.username IN ('alex_rock', 'sam_music');

INSERT INTO posts (author_id, category_id, status_id, title, slug, content)
SELECT u.id, c.id, s.id, 'Capas y texturas de White Pony', 'capas-white-pony',
       'Una mirada a las texturas, los contrastes y la producción del álbum.'
FROM users AS u
CROSS JOIN categories AS c
CROSS JOIN post_statuses AS s
WHERE u.username = 'alex_rock'
  AND c.slug = 'discografia'
  AND s.slug = 'publicada';

INSERT INTO posts (author_id, category_id, status_id, title, slug, content)
SELECT u.id, c.id, s.id, 'Novedades para escuchar', 'novedades-para-escuchar',
       'Una selección de noticias y canciones para repasar esta semana.'
FROM users AS u
CROSS JOIN categories AS c
CROSS JOIN post_statuses AS s
WHERE u.username = 'sam_music'
  AND c.slug = 'noticias'
  AND s.slug = 'publicada';

INSERT INTO post_tags (post_id, tag_id)
SELECT p.id, t.id
FROM posts AS p
INNER JOIN tags AS t ON t.slug = 'white-pony'
WHERE p.slug = 'capas-white-pony';

INSERT INTO post_tags (post_id, tag_id)
SELECT p.id, t.id
FROM posts AS p
INNER JOIN tags AS t ON t.slug = 'produccion'
WHERE p.slug = 'capas-white-pony';

INSERT INTO comments (post_id, author_id, content)
SELECT p.id, u.id, 'Me gustó el análisis de las capas de producción.'
FROM posts AS p
CROSS JOIN users AS u
WHERE p.slug = 'capas-white-pony'
  AND u.username = 'sam_music';

-- READ: filtrar por categoría y estado, y ordenar por fecha.
SELECT p.title, p.slug, p.created_at
FROM posts AS p
INNER JOIN categories AS c ON c.id = p.category_id
INNER JOIN post_statuses AS s ON s.id = p.status_id
WHERE c.slug = 'discografia'
  AND s.slug = 'publicada'
ORDER BY p.created_at DESC;

-- READ: mostrar cada entrada junto con su autor, categoría y estado.
SELECT p.title, u.full_name AS autor, c.name AS categoria, s.name AS estado
FROM posts AS p
INNER JOIN users AS u ON u.id = p.author_id
INNER JOIN categories AS c ON c.id = p.category_id
INNER JOIN post_statuses AS s ON s.id = p.status_id
ORDER BY p.created_at DESC, p.id DESC;

-- READ: mostrar las etiquetas asociadas a cada publicación.
SELECT p.title, t.name AS etiqueta
FROM posts AS p
INNER JOIN post_tags AS pt ON pt.post_id = p.id
INNER JOIN tags AS t ON t.id = pt.tag_id
WHERE p.slug = 'capas-white-pony'
ORDER BY t.name;

-- UPDATE: actualizar una publicación identificada por su slug único.
UPDATE posts
SET title = 'Capas, texturas y producción de White Pony'
WHERE slug = 'capas-white-pony';

-- DELETE: eliminar solamente el comentario de demostración indicado.
DELETE FROM comments
WHERE content = 'Me gustó el análisis de las capas de producción.'
  AND post_id = (SELECT id FROM posts WHERE slug = 'capas-white-pony')
  AND author_id = (SELECT id FROM users WHERE username = 'sam_music');
