# Plan de developpement

## Etat des phases

### Phase 0 - Environnement et architecture: realisee

- Application Laravel 13 existante, environnements PHP/Composer/Node identifies.
- Architecture, schemas et plan valides.
- MySQL WAMP configure pour le developpement; SQLite utilise par les tests.

### Phase 1 - Socle technique: realisee

- Migrations du socle et des contenus.
- Authentification, roles `admin`/`editor`, middleware administrateur et commande interactive de provisioning.
- Routes publiques localisees FR/EN et routes d'administration protegees.
- Structure MVC, Form Requests et service de gestion de contenu.

### Phase 2 - Frontend public: realisee

- Pages publiques FR/EN, presentation responsive, composants Blade, styles et animations.
- Contenus affiches depuis la base lorsqu'ils sont disponibles.
- Build Vite valide.

### Phase 3 - Backend de contenu: realisee

- CRUD des projets, posts, services, creations graphiques, categories, competences, categories de competences et tags.
- Traductions, slugs localises, metadonnees SEO, medias, technologies et statuts.
- Pages detaillees de projets/articles, galerie graphique filtree avec lightbox, articles Markdown securises et recommandations connexes.
- Gestion du profil, parametres generaux et messages de contact.
- Compatibilite des donnees historiques lors du renommage des modeles et tables.

### Phase 4 - Verification et durcissement: en cours

- Suite de tests feature pour l'authentification, les pages publiques, le contenu bilingue et les operations d'administration.
- Migrations verifiees sur les connexions de developpement et de test.
- A completer: test de migration depuis une base contenant des contenus historiques, revue de la politique de sauvegarde et controles de securite avant mise en production.

### Phase 5 - SEO et preparation production: en cours

1. Implementer les titres/descriptions, canonical, hreflang, breadcrumbs et JSON-LD, ainsi que les endpoints sitemap et robots.
2. Administrer le nom du site et la balise de validation Google; completer la validation de domaine DNS dans Search Console au deploiement.
3. Valider les metadonnees de chaque type de contenu et chaque locale; soumettre le sitemap a Search Console.
4. Mesurer les performances, l'accessibilite et le responsive sur les pages reelles.
5. Choisir l'hebergement (Hostinger ou LWS), configurer DNS, HTTPS, sauvegardes et monitoring.
6. Executer une recette de deploiement avec `APP_DEBUG=false` et les secrets dans l'environnement d'execution.

## Verification locale

```powershell
php artisan migrate:status
php artisan test --compact
npm run build
vendor/bin/pint --dirty --format agent
```

Pour une installation neuve, installer Composer/npm, configurer `.env`, executer les migrations et compiler les assets. Creer ensuite l'administrateur avec `php artisan portfolio:admin:create` dans un terminal interactif. Voir [README.md](README.md) pour les commandes et la configuration locale.
