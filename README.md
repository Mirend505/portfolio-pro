# Personal Portfolio

Portfolio Laravel bilingue FR/EN pour presenter une activite de Full-Stack Developer & Graphic Designer. L'application comprend les pages publiques, l'authentification d'administration, la gestion des contenus et des medias, ainsi que les formulaires de profil, parametres et messages.

## Direction artistique

- Fond principal: `#071426`
- Surface secondaire: `#0B1F3A`
- Bleu electrique: `#2563EB`
- Bleu lumineux: `#38BDF8`
- Texte principal: `#FFFFFF`
- Texte secondaire: `#94A3B8`

## Stack

- Laravel 13 / PHP 8.6
- MySQL pour l'application; SQLite pour les tests
- Blade, Vite et JavaScript
- GSAP pour les animations du site public
- Tailwind CSS selon les styles existants; Bootstrap n'est pas installe

## Documentation

- [Architecture technique](ARCHITECTURE.md)
- [Schema de base de donnees](DATABASE_SCHEMA.md)
- [Plan de developpement](DEVELOPMENT_PLAN.md)

## Installation locale

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Configurer les valeurs locales de `.env` sans versionner de secrets. Exemple de configuration MySQL WAMP:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=portfolio
DB_USERNAME=root
DB_PASSWORD=
APP_URL=http://localhost:8000
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr
```

Puis:

```powershell
php artisan config:clear
php artisan migrate
php artisan storage:link
npm run build
php artisan test --compact
php artisan serve
```

Pour preparer un compte administrateur, executer `php artisan portfolio:admin:create` dans un terminal interactif. Le nom, l'adresse email et le mot de passe sont demandes de maniere interactive; ne pas passer de mot de passe comme argument de commande.

L'administration est disponible sur `/admin`. Les liens de reinitialisation de mot de passe utilisent le broker Laravel: en local, `MAIL_MAILER=log` ecrit les courriels dans les logs; en production, configurer un transport mail SMTP fonctionnel (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` et `MAIL_FROM_NAME`) avant d'activer la recuperation par courriel.

La mediatheque accepte jusqu'a trois images par envoi, 2 Mo maximum par fichier et 6000 x 6000 pixels. Lorsque GD/WebP et le budget memoire le permettent, l'application genere des versions WebP et conserve l'original; sinon, l'image reste dans son format source et l'administration affiche un avertissement. Les galeries utilisent la miniature lorsqu'elle existe, et les images hors ecran sont chargees de maniere differee. Les fichiers publics utilisent le disque Laravel `public` et necessitent le lien cree par `storage:link`.

## SEO et Google Search Console

Les pages publiques exposent des metadonnees FR/EN, des URLs canoniques, hreflang, donnees structurees et fil d'Ariane. Le sitemap et `robots.txt` sont generes aux routes `/sitemap.xml` et `/robots.txt`; configurer `APP_URL` avec l'origine canonique HTTPS en production. Sous Apache/WAMP, la regle `.htaccess` transmet `robots.txt` a Laravel pour produire l'URL absolue du sitemap.

Dans `/admin` → Parametres du site, renseigner la valeur `content` fournie par la validation Google par balise HTML. Pour une propriete de type Domaine, ajouter plutot l'enregistrement TXT fourni dans la zone DNS du domaine. Ensuite, ajouter `https://votre-domaine/sitemap.xml` dans Search Console et utiliser l'inspection d'URL pour les pages importantes. La validation DNS et les actions dans Google sont manuelles; l'application n'accède pas au compte Search Console.

Le serveur integre `php artisan serve` sert les fichiers existants de `public/` directement; pour tester la reponse dynamique de `robots.txt`, utiliser le virtual host Apache de WAMP. En production, Apache doit autoriser les regles `.htaccess`, comme pour les routes Laravel habituelles.

## Commandes utiles

```powershell
php artisan route:list
php artisan migrate:status
php artisan test --compact
npm run dev
npm run build
vendor/bin/pint --dirty --format agent
```

## Conventions

- Le contenu editorial est bilingue et gere depuis l'administration.
- Aucun projet n'est marque comme termine par defaut.
- Ne pas inventer de donnees personnelles, de diplomes, de certifications ou de statistiques.
- Ne jamais versionner de secrets.
- Valider les migrations et les parcours publics/admin par des tests.
- Respecter les preferences de mouvement reduit.
- N'ajouter une dependance que pour un besoin concret.
