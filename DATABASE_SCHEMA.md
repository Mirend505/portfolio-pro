# Schema de la base de donnees

Ce document decrit le schema effectivement implemente par les migrations. MySQL est la cible locale/production; SQLite est utilise par la suite de tests.

## Conventions

- Identifiants `bigint` non signes et timestamps Laravel.
- Slugs traduits dans `localized_slugs`, uniques pour chaque locale.
- Textes traduits dans `translations`, une ligne par champ et par locale.
- Les contenus ont des statuts explicites; leur publication publique exige les traductions necessaires.
- Les relations d'images, de tags et de traductions sont polymorphiques lorsque plusieurs types de contenus partagent le meme comportement.
- Les suppressions de contenu public sont logiques lorsque le modele utilise `SoftDeletes`.

## Tables

### `users`

`name`, `email` (unique), `email_verified_at`, `password`, `role` (`admin` ou `editor`, valeur par defaut `editor`), `remember_token`, timestamps.

### `personal_profiles`

Profil principal (`profile_key`, unique, valeur `primary`), `full_name`, `headline_key`, `availability_status`, `email`, `phone`, `location`, `photo_media_id`, `cv_media_id`, timestamps. Les deux references vers `media` deviennent nulles lorsque le media est supprime. Les textes localises sont dans `translations`.

### `categories`

`slug`, `type` (`project`, `post`, `design` ou `service` selon l'usage), `sort_order`, timestamps. Contrainte unique `(type, slug)`. Les projets, posts et creations graphiques ont une cle etrangere `category_id`; les services n'en ont pas actuellement.

### `projects`

`category_id`, `slug` (unique, valeur FR de compatibilite), `status`, `featured`, `project_url`, `repository_url`, `started_at`, `completed_at`, `sort_order`, timestamps et `deleted_at`.

### `project_technologies`

`project_id`, `name`, `icon`, `sort_order`, timestamps. Suppression en cascade avec le projet; unicite `(project_id, name)`.

### `posts`

`category_id`, `author_id`, `slug` (unique, valeur FR de compatibilite), `status`, `published_at`, `featured`, timestamps et `deleted_at`. `category_id` et `author_id` deviennent nuls si leur cible est supprimee.

### `services`

`slug` (unique), `icon`, `featured`, `status`, `sort_order`, timestamps et `deleted_at`.

### `design_works`

`category_id`, `slug` (unique, valeur FR de compatibilite), `format`, `client_name`, `year`, `status`, `featured`, `sort_order`, timestamps et `deleted_at`.

### `skills` et `skill_categories`

Une competence a un `slug` unique, une categorie optionnelle, `icon`, `level`, `featured` et `sort_order`. La categorie a un `slug` unique et un ordre. La categorie est mise a null lors de sa suppression.

### `media`

`disk`, `path`, `original_name`, `mime_type`, `size`, `width`, `height`, `variants` JSON et timestamps. Le fichier est stocke via le systeme `Storage`; le chemin relatif, jamais un chemin serveur absolu, est conserve en base.

### `mediaables`

Pivot polymorphique image/contenu: `media_id`, `mediaable_id`, `mediaable_type`, `role` (`cover` ou `gallery`), `sort_order`. La suppression du media supprime ses liens. Les photos et CV du profil utilisent plutot les deux cles etrangeres de `personal_profiles`.

### `translations`

`translatable_type`, `translatable_id`, `locale`, `field`, `value`, timestamps. Contrainte unique `(translatable_type, translatable_id, locale, field)`. Les locales prises en charge sont `fr` et `en`.

Les projets utilisent notamment les champs `title`, `summary`, `description`, `context`, `objectives`, `problems` et `solutions`. Le corps des articles (`content`) est conserve en Markdown dans cette meme table; aucun HTML de l'editeur n'est stocke.

### `localized_slugs`

`sluggable_type`, `sluggable_id`, `locale`, `slug`, timestamps. Le slug est unique globalement par locale; un contenu ne peut avoir qu'un slug par locale.

### `seo_metadata`

Metadonnees localisees associees a un contenu: `seoable_type`, `seoable_id`, `locale`, `title`, `description`, `canonical_url`, `robots`, `og_title`, `og_description`, `og_image_media_id`, timestamps. Contrainte unique par contenu et locale.

### `tags` et `taggables`

Tag avec `slug` unique; pivot polymorphique `(tag_id, taggable_id, taggable_type)`, utilise par projets, posts et creations graphiques.

### `site_settings`

`group`, `key`, `value` JSON, timestamps. Contrainte unique `(group, key)`. Les valeurs traduisibles peuvent contenir les cles `fr` et `en`.
Le groupe `seo` comprend le nom localise du site (`site_name`) et le jeton de verification Google HTML (`google_site_verification`). Le jeton est du contenu de balise, jamais du HTML arbitraire. Sitemap, robots et donnees JSON-LD sont calcules a partir des routes et contenus publies; aucune table SEO supplementaire n'est necessaire.

### `contact_messages`

`name`, `email`, `phone`, `subject`, `message`, `locale`, `status`, `ip_hash`, `user_agent`, timestamps. Index `(status, created_at)`. Les statuts utilises sont `new`, `read`, `processed` et `spam`.

Les tables Laravel de cache, de queue et d'authentification restent celles des migrations standard du squelette.

## Relations principales

- `Category` 1-N `Project`, `Post` et `DesignWork`.
- `SkillCategory` 1-N `Skill`.
- `Project` 1-N `ProjectTechnology`.
- `Project`, `Post` et `DesignWork` N-N `Tag`.
- Les contenus et `Media` partagent `mediaables`; le profil reference son portrait et son CV directement.
- Contenus, profil, categories, skills, tags et medias peuvent porter des `translations` et des `localized_slugs` via leurs relations polymorphiques.
- Les contenus possedent des `seo_metadata` par locale lorsqu'ils exposent cette relation.
- `ContactMessage` est independant des contenus.

## Publication et coherence

- Le contenu public est filtre par statut, locale et slug localise.
- La publication d'un projet, d'un post ou d'une creation exige un titre et un slug en francais et en anglais.
- Un post n'est visible qu'a partir de `published_at`.
- Les articles utilisent Markdown; le HTML brut est retire au rendu et les liens dangereux sont refuses.
- Les metadonnees SEO localisees alimentent les balises de detail et les partages sociaux.
- Le sitemap exclut les brouillons, les publications futures, les locales sans slug et les traductions marquees `noindex`; les pages statiques publiques sont incluses avec leurs alternates de langue.
- Les slugs localises sont controles par le service de gestion de contenu avant l'ecriture; les contraintes uniques de la base restent la protection finale contre les doublons concurrents.
- Les migrations d'alignement preservent les lignes de contenu existantes et normalisent les anciens types de modeles polymorphiques et types de categories.
