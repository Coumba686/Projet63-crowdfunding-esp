# Plateforme de Gestion du Contentieux et des Procedures Judiciaires

Projet N63 - Master CCA (Comptabilite, Controle, Audit) - Ecole Superieure Polytechnique de Dakar
Stack : XAMPP (Apache + MySQL + PHP 8+) - PHP oriente objet - PDO - Bootstrap 5

## 1. Prerequis

- XAMPP avec PHP 8.0 ou superieur
- Composer (pour l'export PDF via DOMPDF) - https://getcomposer.org
- Un navigateur recent

## 2. Installation

### Etape 1 - Copier le projet
Copiez le dossier `contentieux-app` dans `C:\xampp\htdocs\` (Windows) ou `/opt/lampp/htdocs/` (Linux).

### Etape 2 - Creer la base de donnees
1. Demarrez Apache et MySQL depuis le panneau de controle XAMPP.
2. Ouvrez phpMyAdmin : http://localhost/phpmyadmin
3. Allez dans l'onglet **SQL** et importez le fichier `sql/schema.sql`
   (ou utilisez le bouton **Importer** en selectionnant ce fichier).
4. Cela cree automatiquement la base `contentieux_db`, les 11 tables (dont `provisions_mouvements`) et les donnees de demonstration.

### Etape 3 - Configurer la connexion a la base
Ouvrez `config/database.php` et verifiez les identifiants (par defaut sur XAMPP : utilisateur `root`, mot de passe vide) :

```php
private const DB_HOST = '127.0.0.1';
private const DB_NAME = 'contentieux_db';
private const DB_USER = 'root';
private const DB_PASS = '';
```

### Etape 4 - Installer les dependances (export PDF)
Depuis un terminal, a la racine du projet :

```bash
composer install
```

Cela installe la librairie DOMPDF utilisee pour l'export PDF des dossiers.
Si vous ne pouvez pas utiliser Composer, l'export PDF sera indisponible mais le
reste de l'application (y compris l'export Excel/CSV) fonctionne normalement.

### Etape 5 - Acceder a l'application
Ouvrez votre navigateur : **http://localhost/contentieux-app/public/**

## 3. Comptes de test

Mot de passe identique pour tous les comptes de demonstration : **Password@123**

| Role                  | Email                          |
|------------------------|--------------------------------|
| Administrateur         | admin@cabinet-cd.sn            |
| Avocat (utilisateur avance) | avocat@cabinet-cd.sn      |
| Collaborateur (utilisateur standard) | collaborateur@cabinet-cd.sn |

## 4. Structure du projet

```
contentieux-app/
├── config/           Connexion PDO + configuration generale (acces direct bloque)
├── includes/         Authentification, fonctions utilitaires, header/footer/sidebar
├── modules/
│   ├── dossiers/     CRUD complet de l'entite principale (list, create, edit, view, delete, exports)
│   ├── parties/      (a completer sur le meme modele que dossiers/)
│   ├── actes/
│   ├── audiences/
│   ├── pieces/
│   ├── jugements/
│   ├── honoraires/
│   ├── jurisprudences/
│   └── utilisateurs/
├── public/           Point d'entree : index.php (login), dashboard.php, logout.php
├── assets/           CSS, JS, images (charte graphique)
├── sql/schema.sql    Script de creation de la base + donnees de demonstration
├── uploads/pieces/   Fichiers uploades (pieces jointes)
└── vendor/           Dependances Composer (genere par composer install)
```

## 5ter. Suite de la livraison (provisions comptables et export du dossier de plaidoirie)

- **Provisions comptables** (`modules/provisions/`) : module complet de suivi des
  mouvements de provisions pour litige, avec deux types de mouvement : **dotation**
  (constitution/augmentation) et **reprise** (annulation/reduction, plafonnee au solde
  existant). Chaque mouvement met a jour automatiquement `dossiers.provision_litige`
  dans une transaction PDO (insertion du mouvement + mise a jour du solde, ou rollback
  en cas d'erreur). Reserve a admin/avocat (`require_role`). L'historique complet est
  visible depuis la fiche dossier (`dossiers/view.php`) et depuis la liste globale
  (`provisions/list.php`) avec KPI (total dotations, total reprises, solde global).
  Nouvelle table `provisions_mouvements` dans `sql/schema.sql`.
- **Export PDF du dossier de plaidoirie** (`modules/dossiers/export_pdf_dossier.php`) :
  a la difference de l'export PDF existant (qui n'exportait qu'une liste filtree de
  dossiers), ce nouvel export produit le **dossier de plaidoirie complet** d'une seule
  affaire : informations generales, parties, chronologie des actes de procedure,
  audiences, bordereau des pieces, jugements et voies de recours, honoraires factures -
  pret a etre imprime et emporte a l'audience. Accessible via le bouton
  "Export dossier de plaidoirie" sur la fiche du dossier.
- **Important** : `sql/schema.sql` a de nouveau change (table `provisions_mouvements`
  + donnees de demonstration). **Reimportez le script** avant de tester ces
  fonctionnalites, sinon `provisions/list.php` et `provisions/create.php` renverront
  une erreur SQL (table inexistante).

## 5bis. Nouveautes de cette livraison (suite du projet)

Cette version complete le livrable precedent avec les briques restantes du cahier des
charges N63 :

- **Calendrier procedural** (`modules/calendrier/index.php`) : vue mensuelle avec
  navigation (mois precedent/suivant, retour a aujourd'hui) regroupant automatiquement
  les audiences, les delais de recours des actes de procedure et des jugements. Une
  liste chronologique (agenda) complete la vue grille pour une lecture rapide.
- **Bordereaux de communication de pieces** (`modules/bordereaux/`) : selection d'un
  dossier puis generation automatique (PDF, DOMPDF) du bordereau officiel listant les
  pieces numerotees communiquees a la partie adverse, avec demandeur/defendeur, avocat
  responsable et bloc de signature.
- **Statistiques / Reporting comite juridique** (`modules/statistiques/`) : tableau de
  bord dedie avec taux de succes (base sur le nouveau champ `issue_dossier`), repartition
  des dossiers par juridiction et par type de procedure, provisions en cours, honoraires
  impayes, filtrable par annee d'ouverture, et export PDF pret a diffuser au comite
  juridique.
- **Champ `issue_dossier`** ajoute a la table `dossiers` (favorable / defavorable /
  transaction / en cours), modifiable depuis la creation/modification d'un dossier,
  qui alimente le calcul du taux de succes.
- Le fichier `sql/schema.sql` a ete mis a jour en consequence (nouvelle colonne +
  donnees de demonstration enrichies). **Il faut reimporter `sql/schema.sql`** si vous
  utilisiez deja la base d'une version anterieure (le script fait un `DROP DATABASE`
  puis recree tout, donc un simple reimport suffit).
- La barre laterale (`includes/sidebar.php`) a ete mise a jour avec les liens vers ces
  trois nouveaux modules.

## 5. Ce qui est deja fonctionnel dans ce livrable

- Connexion PDO securisee (requetes preparees, PDO::ATTR_EMULATE_PREPARES = false)
- Authentification avec mots de passe haches (`password_hash` / `password_verify`)
- Gestion de 3 roles : administrateur, avocat, collaborateur (fonction `require_role()`)
- Protection CSRF sur tous les formulaires (`csrf_field()` / `verify_csrf()`)
- Protection XSS systematique (fonction `e()` = `htmlspecialchars`)
- Sessions securisees avec expiration automatique apres 30 minutes d'inactivite
- Journal d'audit horodate (table `audit_log`, fonction `audit_log()`)
- **9 modules CRUD complets** (liste avec recherche/filtres/pagination, creation,
  modification, suppression) :
  - **Dossiers** (entite principale) : + fiche detaillee, export PDF (DOMPDF), export Excel/CSV
  - **Parties** au litige (rattachees a un dossier)
  - **Actes de procedure** (avec calcul automatique de la date limite de recours)
  - **Audiences** (avec alerte visuelle sur les delais proches)
  - **Pieces** (avec upload de fichiers securise : extension, taille, nom aleatoire)
  - **Jugements** (avec montant de condamnation et voie de recours)
  - **Honoraires** (avec KPI de facturation totale et impayes)
  - **Jurisprudences** (bibliotheque independante, recherche par mots-cles)
  - **Utilisateurs** (reserve a l'administrateur, creation/modification avec mot de passe hache)
- Tableau de bord avec 4 indicateurs cles, 2 graphiques dynamiques (Chart.js), audiences
  a venir et alertes de delais de recours sous 15 jours
- Interface responsive (Bootstrap 5) avec charte graphique sobre (bleu marine / or)

## 6. Points d'attention avant la soutenance

- Bien comprendre et savoir expliquer chaque requete SQL preparee (aucune n'est a copier
  sans la relire : c'est ce qui sera demande en soutenance)
- Verifier que les permissions par role restent coherentes avec le metier du contentieux
  (ex : seul l'administrateur supprime ; la creation de jugements et honoraires est
  reservee a admin/avocat, un collaborateur ne peut pas les creer)
- Tester systematiquement chaque module en local avant de livrer (creer, modifier,
  supprimer un enregistrement de chaque entite)
- Completer les fiches de detail des entites secondaires si vous le souhaitez (aujourd'hui
  la fiche `dossiers/view.php` centralise l'affichage des parties, actes, audiences et
  pieces d'un dossier ; c'est le choix d'ergonomie retenu pour eviter la navigation eclatee)
- Preparer la demonstration video (8-15 minutes) avec authentification, CRUD, dashboard,
  exports, comme demande dans le cahier des charges

## 7. Securite implementee (a verifier/tester avant rendu)

- [x] Requetes preparees PDO partout (aucune concatenation SQL directe)
- [x] Mots de passe haches avec bcrypt
- [x] Echappement HTML systematique (anti-XSS)
- [x] Jeton CSRF sur les formulaires POST
- [x] Fichiers de configuration proteges par `.htaccess` (`Require all denied`)
- [x] Sessions avec `httponly`, regeneration d'ID a la connexion
- [x] `uploads/pieces/.htaccess` interdit l'execution de scripts (.php, .cgi, etc.) dans
      le dossier des pieces jointes, en complement du controle d'extension applicatif
      deja present dans `modules/pieces/create.php`
- [ ] A activer en production : `session.cookie_secure` (necessite HTTPS)

## 8. Verification effectuee sur cette livraison

Relecture statique complete du code (`config/`, `includes/`, les 11 modules, `sql/schema.sql`) :
correspondance des colonnes utilisees dans les requetes PDO avec le schema, coherence des
liens de la barre laterale avec les fichiers reellement presents, verification des jointures,
transactions (`provisions/create.php`) et generation des exports PDF (DOMPDF). Un seul point
d'amelioration a ete identifie et corrige : absence de `.htaccess` dans `uploads/pieces/`
(desormais ajoute). Aucune anomalie bloquante detectee. Comme cet environnement ne dispose pas
d'un interpreteur PHP, aucune execution reelle n'a ete effectuee : testez chaque module en
local (`php -l` sur chaque fichier, puis parcours fonctionnel complet) avant la soutenance.
