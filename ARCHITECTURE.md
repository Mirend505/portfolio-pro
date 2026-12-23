# Architecture technique

## Objectif

Application Laravel bilingue (francais/anglais) pour un portfolio de Full-Stack Developer & Graphic Designer. L'interface publique est rendue par Blade; les contenus sont administrables et stockes dans MySQL. La direction visuelle reste dark premium / electric blue, avec priorite a la lisibilite, l'accessibilite et la performance.

## Socle verifie

- Laravel 13.49 et PHP 8.6.
- Composer 2.11, Node.js/npm et Vite.
- MySQL WAMP pour le developpement local; SQLite pour les tests.
- Blade, CSS, JavaScript et GSAP; Bootstrap n'est pas installe.
- Les migrations creent le schema applicatif et alignent les anciens noms de contenus sans supprimer leurs donnees.

## Organisation actuelle

```text
app/
  Console/Commands/             provisioning interactif de l'administrateur
  Http/Controllers/
    Admin/                      CRUD et outils de gestion
    Auth/                       authentification
    Public/                     pages publiques et formulaires
  Http/Middleware/              locale et acces administrateur
  Http/Requests/
    Admin/                      validation des operations admin
    Auth/
    Public/
  Models/
    Concerns/                   traductions, slugs localises, publication
  Services/                     synchronisation transactionnelle des contenus
database/
  migrations/
  seeders/
resources/views/
  admin/                        contenus, profil, medias, parametres, messages
  auth/
  public/                       pages publiques FR/EN
  layouts/ et components/
routes/
  web.php
```

Les controleurs deleguent la validation aux Form Requests. `ContentManagementService` synchronise dans une transaction les champs traduits, slugs, metadonnees SEO, tags, technologies et medias. Les contenus sont relies a leurs vues et relations par Eloquent; aucun acces a la base n'est effectue depuis les vues Blade.

## Routes et acces

- `/` redirige vers la locale par defaut.
- Les pages publiques sont prefixees par `/fr` ou `/en`.
- Les routes `/admin` exigent une session authentifiee et le role `admin`; un compte `editor` n'obtient pas cet acces.
- Les formulaires de contact et de connexion sont limites en frequence.
- La recuperation de mot de passe utilise le broker Laravel; elle requiert un transport mail configure hors environnement local.
- La commande `portfolio:admin:create` cree ou promeut un compte de facon interactive, sans mot de passe en argument.

## Multilingue

- Les vues et routes sont communes, avec la locale activee par middleware.
- Les valeurs traduites sont stockees dans `translations`, une ligne par entite, locale et champ.
- Les URLs traduites sont stockees separement dans `localized_slugs`.
- Les locales prises en charge sont `fr` et `en`; les contenus publics sont filtres sur la locale demandee. Aucun fallback ne doit masquer une traduction publiee manquante.
- Un projet, un post ou une creation graphique ne peut etre publie sans titre et slug dans les deux langues.

## Donnees et relations

- Les categories de projets, posts et creations graphiques sont reliees par une cle etrangere `category_id`.
- Les tags et medias partages utilisent des pivots polymorphiques.
- Les technologies de projet ont une table dediee; les competences sont des entites distinctes.
- Le profil principal est identifie par une cle unique `profile_key`.
- Les statuts restent configurables par contenu; aucune realisation n'est supposee terminee.
- Les relations et contraintes completes sont detaillees dans [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md).

## Publication editoriale

- Les projets stockent leur presentation, contexte, objectifs, problematiques et solutions dans les traductions FR/EN; dates, URLs, technologies et categorie restent des donnees structurees.
- L'association media/contenu distingue une image `cover` de la galerie ordonnee. Les medias sont partages et ne sont pas supprimes lorsqu'ils restent references.
- La galerie graphique et les actualites sont filtrees cote serveur par categorie et tag, paginees, puis ameliorables sans JavaScript; le filtrage texte est debounced.
- Les articles sont saisis en Markdown avec une barre d'outils legere. Le rendu Laravel CommonMark neutralise le HTML brut et les liens dangereux; aucune nouvelle dependance applicative n'est ajoutee.
- Les pages de detail proposent des contenus similaires bases sur les categories/tags, un partage social et les metadonnees SEO localisees. La galerie et les images projet utilisent une lightbox accessible.

## Fichiers et securite

- Les fichiers sont stockes via les disques Laravel; la base contient un chemin relatif.
- La mediatheque accepte JPEG, PNG et WebP, jusqu'a trois fichiers de 2 Mo maximum par envoi, et limite les dimensions a 6000 x 6000 pixels.
- GD re-encode les images compatibles en WebP, avec une miniature et conservation du fichier original; l'application conserve le format source si GD/WebP ou le budget memoire ne permettent pas cette optimisation.
- Le role `cover` est choisi explicitement dans l'association media/contenu; les suppressions de medias references sont refusees et les fichiers derives sont egalement retires du stockage.
- Les routes admin et les Form Requests controlent l'autorisation; CSRF, validation serveur et echappement Blade restent actifs.
- Les secrets sont fournis par l'environnement et ne doivent pas etre versionnes.

## SEO, performances et extensions

- Les metadonnees SEO sont stockees par contenu et par locale.
- Les routes publiques filtrent les statuts, traductions et dates de publication.
- `PublicSeoComposer` centralise les titres, descriptions, URLs canoniques, hreflang, fil d'Ariane et donnees JSON-LD des pages publiques.
- `/sitemap.xml` expose les pages publiques indexables et les contenus publies avec des slugs localises; `/robots.txt` publie les regles d'exploration et l'URL du sitemap.
- La verification Google par balise HTML est configurable dans les parametres admin; la validation DNS TXT et l'enregistrement de la propriete restent a effectuer chez le fournisseur DNS et dans Search Console.
- `APP_URL` doit correspondre a l'origine canonique de production. Apache transmet les requetes `robots.txt` a Laravel afin d'y generer l'URL absolue du sitemap.
- La mediatheque sert les miniatures WebP existantes dans les galeries, reporte les dimensions pour limiter le CLS et differe le chargement des images hors ecran; les assets versionnes recoivent un cache long et les types texte sont compresses si les modules Apache sont actifs.
- Vite produit les assets; les animations GSAP doivent rester limitees et respecter `prefers-reduced-motion`.
- Ne pas ajouter de CMS ou de dependance de traitement media avant qu'un besoin mesure le justifie.

## Verification

- Tests feature couvrant les routes publiques, authentification, roles, CRUD de contenu, traductions, medias, profil, parametres et messages.
- Suite de tests: `php artisan test --compact`.
- Formatage PHP: `vendor/bin/pint --dirty --format agent`.
- Compilation assets: `npm run build`.
