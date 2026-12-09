# ETHAN LM — Stack, organisation, vues, interactions et thème

Référence pour reproduire le socle technique et l'interface d'ETHAN LM dans un nouveau projet.

---

## 1. Stack

### Back-end
- **PHP 8.2+ sans framework**, autoload PSR-4 via Composer (`App\` → `app/`).
- **MariaDB / MySQL** via PDO ; migrations = fichiers SQL numérotés (`database/migrations/0001_….sql`) appliqués par `bin/migrate.php`.
- Dépendances Composer : `phpmailer/phpmailer` (e-mails), `smalot/pdfparser` (lecture PDF) ; `phpunit/phpunit` 11 en développement.
- Configuration `.env` lue par `App\Core\Env` : `APP_BASE_PATH`, `DB_*`, `COMPANY_*`, `APP_CURRENCY`, `APP_TIMEZONE`, `APP_DEBUG`…

### Front-end
Toutes les bibliothèques sont **auto-hébergées**, versions épinglées, récupérées par `bin/fetch-vendor-assets.sh` dans `public/assets/vendor/` :

| Bibliothèque | Version | Usage |
|---|---|---|
| jQuery | 3.7.1 | Événements, AJAX |
| DataTables | 2.1.8 | Tous les tableaux (client et serveur) |
| Chart.js | 4.4.7 | Graphiques du cockpit |
| SweetAlert2 | 11.14.5 | Modales, confirmations, toasts |
| Lucide | 0.460.0 | Icônes |
| ExcelJS | 4.4.0 | Export Excel |
| pdfmake | 0.2.14 | Export PDF |
| IBM Plex Sans | woff2 400 / 500 / 600 | Police unique |

### Tests
- `vendor/bin/phpunit` : règles métier (`tests/Unit`).
- `npm test` (`node --test`) : JS pur (`elm-core`, `elm-tables`, `elm-export`).

---

## 2. Organisation des fichiers

```
ETHAN-LM/
├── public/                    ← seule racine web
│   ├── index.php              ← front controller : Env → Session → Router → Response
│   └── assets/
│       ├── css/app.css        ← feuille unique (jetons + composants)
│       ├── css/print.css      ← documents A4 (PO, BL, factures, relevés)
│       ├── js/app.js          ← comportements, par blocs commentés
│       ├── js/elm-core.js     ← pur : échappement, traduction, formats (testé sous Node)
│       ├── js/elm-tables.js   ← pur : colonnes / rendus DataTables
│       ├── js/elm-export.js   ← pur : export Excel / PDF
│       ├── js/minimal.js, js/print.js
│       ├── fonts/  img/  vendor/
├── app/
│   ├── routes.php             ← toutes les routes ($r->get / $r->post)
│   ├── navigation.php         ← menu : sections, icônes, permission, pastille
│   ├── Core/                  ← Router, Request, Response, Session, Csrf, I18n, View, Validator,
│   │                            Database (transaction), Migrator, DataTable (serveur), helpers.php
│   ├── Security/              ← Auth, CurrentUser (can()), Role (enum → permissions), SiteScope
│   ├── Domain/                ← règles pures sans base (Cmup, Checklist, ImportGate, Statement…)
│   ├── Services/              ← écritures transactionnelles (StockService, OrderService, InvoiceService…)
│   ├── Repositories/          ← lectures SQL, toujours filtrées par SiteScope::clause()
│   └── Controllers/           ← HTTP : validation → service → redirection + flash
├── views/
│   ├── layouts/               ← app.php (sidebar + topbar), minimal.php (connexion), print.php (A4)
│   ├── partials/              ← page_header, status_badge, dossier_bar, ref_field, doc_company
│   └── <module>/              ← index.php, show.php, form.php, _partiel.php
├── lang/                      ← fr.php, en.php (commun) + fr.trade.php, en.trade.php (métier)
├── database/migrations/       ← *.sql numérotés
├── bin/                       ← migrate, create-admin, seed-demo, fetch-vendor-assets, purges
├── storage/                   ← uploads (hors web), logs
└── tests/Unit, tests/js
```

### Cycle d'une requête
1. `public/index.php` charge l'environnement et la session.
2. `Router` résout la route ; une session connectée est exigée sauf route déclarée avec `null`.
3. Le contrôleur vérifie la permission (`authorize('perm')`) et valide les entrées (`Validator`).
4. Un **service** écrit dans une transaction (`Database::transaction`, verrous `FOR UPDATE`) et trace l'action (`ActivityLogger`).
5. Réponse : redirection + message flash, ou JSON si la requête est en AJAX.

### Conventions
- `e()` sur toute sortie dans les vues.
- `t('clé', ['param' => …])` pour tous les libellés (FR / EN).
- `url()` / `asset()` respectent `APP_BASE_PATH`.
- `icon('nom')` pour les icônes Lucide.
- `fmt_money()`, `fmt_date()`, `fmt_qty()`, `fmt_number()` pour les formats.
- `json_script('id', $data)` pour passer des données au JS.
- `csrf_field()` dans chaque formulaire POST ; `old()` / `error_attr()` / `error_msg()` pour les erreurs de saisie.

---

## 3. Les vues

### Gabarit `app`
- **Sidebar** bleue (232 px), rétractable en mode mini (mémorisé) ; sections dans l'ordre du métier :
  Pilotage → Opérations → Stock → Référentiels (repliable) → Administration (repliable).
- **Pastilles** de comptage sur les entrées du menu ; clic = détail en modale.
- **Sélecteur de site de travail** en haut du menu.
- **Topbar** collante : langue FR / EN, utilisateur.

### Types de pages

| Type | Contenu |
|---|---|
| **Liste** (`index.php`) | `page_header` (icône, titre, compteur, actions) · filtres compacts · DataTable serveur (lignes cliquables, export Excel / PDF, colonnes au choix) |
| **Fiche** (`show.php`) | *hero* (code, badge de statut, tags, actions) · frise d'étapes · bandeau **Prochaine action** + alertes · indicateurs · **onglets** (Documents, Produits, Historique…) · `dossier_bar` (PO client → PO fournisseur → livraison → facture) |
| **Formulaire** | `form-grid` / `field`, références auto modifiables (↻), erreurs par champ, lignes éditables avec totaux en direct |
| **Modale** | `<template id="tpl-…">` ouvert par `data-open` dans SweetAlert |
| **Cockpit** | Tuiles KPI cliquables (détail en modale), graphiques Chart.js compacts, liste « à faire » |
| **Impression** | Gabarit `print` A4, en-tête société + logo, montant en lettres |
| **Portail** | Vue restreinte pour les transitaires |

---

## 4. Interactions

Comportements déclaratifs par attributs `data-*`, gérés dans `public/assets/js/app.js`.

### Formulaires
- **AJAX par défaut** : le serveur répond `{redirect, message, errors}` → toast ; si la page porte `[data-live-region]`, le contenu est rechargé et remplacé sur place (défilement et contexte conservés). `data-no-ajax` pour un envoi classique.
- Flash `next` : après une action, l'étape suivante du dossier est proposée.
- `data-confirm="…"` + `data-confirm-variant="danger"` : confirmation SweetAlert.
- `data-autosubmit` : envoi au changement de valeur.
- `data-fill-from="champ:attribut"` : champ pré-rempli depuis l'option choisie.
- `data-parent` : liste dépendante (ex. banque → agence).
- Références automatiques : proposition non consommée, bouton ↻, saisie manuelle possible.

### Modales, menus, navigation
- `data-open="#tpl-x"` + `data-title` : ouvre un gabarit en modale ; les formulaires reçoivent l'événement `elm:init`.
- `data-menu-toggle` / `data-menu` : menus déroulants.
- `data-tabs` : onglets ARIA, navigation clavier, onglet dans l'adresse (`#documents`).
- Sections repliables (état mémorisé), sommaire collant avec section active.

### Tableaux
- **Serveur** : `data-table="nom"` + `data-source="…/data"`, `data-row-link="…/{id}"`, `data-page-length`, `data-sync-url` (filtres dans l'URL), champs `data-filter="clé"` ; moteur `App\Core\DataTable`.
- **Statiques** : passés automatiquement en DataTables compacte — recherche dès 7 lignes, pagination au-delà de `data-dt-length` (10 par défaut), `data-dt-order` pour le tri initial ; `data-no-dt` pour exclure.
- **Tableau filtré par critères** : `table[data-rules-table]` + barre `[data-rules-filters]` ; chaque `<select data-rf="cle">` est comparé à `<tr data-cle="…">` (vide = tous, `__any` = sans condition), recherche `data-rf="q"`, bouton `data-rf-reset`.
- **Sélection en lot** : `[data-bulk]`, `[data-bulk-item]`, `[data-bulk-all]` (lignes filtrées, toutes pages), `[data-bulk-bar]` (compteur, confirmation), identifiants recopiés en `ids[]` cachés dans `[data-bulk-inputs]`.
- **Exports** Excel / PDF : tous les enregistrements filtrés et triés, pas seulement la page.
- **Colonnes sélectionnables** : préférence mémorisée par tableau dans le navigateur.

### Fichiers
- Glisser-déposer avec progression, aperçu local avant envoi (`data-file-drop`, `data-file-preview`).
- `preview_attrs()` : aperçu d'une pièce jointe en modale.

### Accessibilité
- Lien d'évitement, `aria-current`, `aria-live`, focus visible (`--focus`), cibles tactiles de 44 px, `prefers-reduced-motion` respecté.

---

## 5. Thème

Sobre et professionnel, à dominante bleu marine. Jetons définis dans `:root` en tête de `app.css`.

### Couleurs

| Jeton | Valeur | Usage |
|---|---|---|
| `--accent` | `#1F4E79` | Sidebar, boutons principaux, liens |
| `--accent-hover` | `#173B5C` | Survol |
| `--accent-soft` | `#E8EEF4` | Fonds de sélection, chips |
| `--bg` | `#F5F6F8` | Fond de page |
| `--surface` / `--surface-alt` | `#FFFFFF` / `#F9FAFB` | Cartes, rangées alternées |
| `--border` / `--border-strong` | `#DDE1E6` / `#C4CAD2` | Bordures |
| `--text` / `--text-muted` | `#1B2430` / `#5B6573` | Texte |
| `--st-available` sur `--bg-available` | `#1E7A4C` / `#E7F3EC` | OK : livré, validé, actif |
| `--st-breakdown` sur `--bg-breakdown` | `#B42318` / `#FBEAE8` | Erreur : bloqué, en retard, rejet |
| `--st-waiting-part` sur `--bg-waiting` | `#B54708` / `#FCEFE3` | Attente : à valider |
| `--st-immobilized` sur `--bg-immobilized` | `#8D9098` / `#EEEFF0` | Neutre : annulé, inactif |
| `--focus` | `0 0 0 3px rgba(31,78,121,.35)` | Anneau de focus |

### Typographie et mesures

| Élément | Valeur |
|---|---|
| Police | IBM Plex Sans (repli system-ui), 15 px, interligne 1.5 |
| Titres | h1 22 px · h2 18 px · h3 16 px, graisse 600 |
| Rayons | `--radius` 6 px · `--radius-lg` 10 px |
| Espacements | `--space-1` à `--space-6` : 4 / 8 / 12 / 16 / 24 / 32 px |
| Ombre | `0 1px 2px rgba(16,24,40,.06), 0 1px 3px rgba(16,24,40,.08)` |
| Sidebar | `--sidebar-w` 232 px |
| Cible tactile | `--touch` 44 px |
| Icônes | 18 × 18 px |

### Composants CSS (nommage proche de BEM)
- Boutons : `btn` (`--primary`, `--danger`, `--ghost`, `--sm`, `--lg`, `--block`), `icon-btn`, `segmented`.
- Étiquettes : `badge--*` (statuts), `chip` (`--warn`, `--c-blue`, `--c-green`…), `tag`, `mode-tag`.
- Structure : `card` / `card__title`, `hero`, `stepper`, `dossier-bar`, `grid--2-1`.
- Formulaires : `filters` / `filters--compact`, `field`, `form-grid`, `date-range`.
- Tableaux : `table` / `table--compact`, `check-col`, `actions-col`, `num`, `bulk-bar`.
- Retours : `alert--success` / `--error` / `--info`, `empty-state`, `checklist-doc`, `cockpit-*`.

### Responsive et impression
- `≤ 1100 px` : grilles sur une colonne.
- `≤ 860 px` : sidebar en tiroir, topbar avec bouton menu.
- `≤ 560 px` : boutons et filtres pleine largeur.
- Impression : sidebar, topbar, filtres et actions masqués ; `print.css` pour les documents A4.

### Mode sombre
Non implémenté : il suffirait de redéfinir les jetons de `:root` sous `@media (prefers-color-scheme: dark)`.
