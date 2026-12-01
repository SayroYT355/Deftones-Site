# TP 6 — Normalización de la base de datos del Blog

## Proyecto elegido

El proyecto integrador es el sitio de Deftones. Para este trabajo tomo el módulo del Blog: las cuentas publican entradas, las entradas pertenecen a una categoría y un estado, pueden tener etiquetas y reciben comentarios.

El esquema de este TP se crea en una base separada llamada `deftones_blog_tp6`. Así se puede probar sin modificar la base `deftones_blog` que usa el servidor local.

## 1. Ejemplo de una entidad sin normalizar

Supongamos que una exportación guarda la publicación, los datos de su autor y listas de etiquetas y comentarios en una sola fila:

| publicacion_id | titulo | autor | email_autor | roles_autor | categoria | estado | etiquetas | comentarios |
|---:|---|---|---|---|---|---|---|---|
| 501 | Capas y texturas de *White Pony* | Alex Ruiz | alex@example.test | autor, moderador | Discografía | publicada | White Pony, producción, Deftones | “Gran análisis” — Sam; “Me encantó” — Lee |

`roles_autor`, `etiquetas` y `comentarios` contienen listas; además, los datos del autor, la categoría y el estado se repetirían en cada publicación relacionada.

## 2. Proceso de normalización

### Primera forma normal (1FN)

Cada columna debe contener un solo valor. Las listas de roles, etiquetas y comentarios se separan en registros relacionados. Una primera descomposición deja, por ejemplo, una fila por combinación de publicación y etiqueta:

| publicacion_id | titulo | autor_id | categoria_id | estado_id | etiqueta_id | etiqueta |
|---:|---|---:|---:|---:|---:|---|
| 501 | Capas y texturas de *White Pony* | 12 | 3 | 2 | 4 | White Pony |
| 501 | Capas y texturas de *White Pony* | 12 | 3 | 2 | 7 | producción |
| 501 | Capas y texturas de *White Pony* | 12 | 3 | 2 | 9 | Deftones |

Los comentarios y roles también se representan en sus propias tablas de relación. No se guardan arreglos ni listas separadas por comas en una columna.

### Segunda forma normal (2FN)

Una tabla está en 2FN si está en 1FN y cada atributo no clave depende de toda la clave candidata, no solo de una parte.

En una tabla de etiquetas con clave compuesta `(publicacion_id, etiqueta_id)`, `titulo` depende solamente de `publicacion_id`, mientras que `nombre_etiqueta` depende solamente de `etiqueta_id`. Se separan entonces:

- `posts`: los datos propios de cada publicación.
- `tags`: el nombre y slug de cada etiqueta.
- `post_tags`: solo la relación entre una publicación y una etiqueta.

La misma regla se aplica a los roles: `users` y `roles` contienen sus propios datos, y `user_roles` representa la relación N:M. En las tablas de relación, una restricción `UNIQUE` sobre ambas claves impide duplicar el vínculo.

### Tercera forma normal (3FN)

Una tabla está en 3FN si está en 2FN y sus atributos no clave dependen directamente de la clave, no de otro atributo no clave.

En `posts` no se repiten el nombre de la categoría ni la etiqueta del estado. Se guardan `category_id` y `status_id`, y sus descripciones viven en `categories` y `post_statuses`. Los datos personales y el email están en `users`, y los nombres de roles en `roles`; la publicación conserva únicamente `author_id`.

Así se evitan dependencias transitivas como:

- `post_id → category_id → category_name`
- `post_id → status_id → status_name`
- `post_id → author_id → email / nombre del autor`

## 3. Esquema normalizado resultante

| Tabla | Propósito | Clave primaria (PK) | Claves foráneas (FK) |
|---|---|---|---|
| `users` | Cuenta, email, hash de contraseña y nombre personal | `id` | — |
| `roles` | Catálogo de roles | `id` | — |
| `user_roles` | Roles asignados a cuentas (N:M) | `id` | `user_id → users.id`, `role_id → roles.id` |
| `categories` | Catálogo de categorías del Blog | `id` | — |
| `post_statuses` | Catálogo de estados de publicación | `id` | — |
| `posts` | Entradas del Blog | `id` | `author_id → users.id`, `category_id → categories.id`, `status_id → post_statuses.id` |
| `tags` | Catálogo de etiquetas | `id` | — |
| `post_tags` | Etiquetas asignadas a publicaciones (N:M) | `id` | `post_id → posts.id`, `tag_id → tags.id` |
| `comments` | Comentarios asociados a una publicación y su autor | `id` | `post_id → posts.id`, `author_id → users.id` |

Las tablas tienen identificadores enteros autoincrementales. Las tablas de relación también tienen una restricción única sobre el par de claves foráneas. Las entidades principales incluyen `created_at` y `updated_at`.

## Ejecución

En phpMyAdmin, seleccioná **Importar**, elegí `schema.sql` y ejecutalo. El script crea la base `deftones_blog_tp6`; no elimina ni altera `deftones_blog`. Luego, con esa base seleccionada, importá `consultas.sql` para cargar los datos de demostración y probar las consultas CRUD.

Los usuarios y contenidos de `consultas.sql` son ficticios. La contraseña del ejemplo aparece como hash, nunca como texto plano.
