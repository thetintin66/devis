# Devis Valbrume

Application PHP pour composer un devis à partir d’un catalogue de prestations, puis l’ouvrir en PDF. Le catalogue est rangé en catégories, sous-catégories et zones. L’entreprise affichée sur le PDF est fictive : Valbrume, 8 place du Marché, 12345 Valbrume.

Il n’y a pas de framework ni de Composer. Les pages sont des scripts PHP, le style vient de Bootstrap 3, le PDF est produit avec FPDF (`facturePDF/`).

## Prérequis

- PHP 8.3 avec les extensions `pdo` et `pdo_mysql`
- MySQL 8, joignable en TCP

Le MySQL déjà installé sur la machine écoute souvent sur `127.0.0.1:3306`. Cette application est réglée sur **`127.0.0.2`**, port **3306**, pour pouvoir tourner à côté sans prendre ce port.

## Connexion

Les deux fichiers suivants doivent viser la même base, sinon le catalogue et le PDF ne lisent pas les mêmes prestations.

| Fichier | Rôle |
| --- | --- |
| `database.php` | Catalogue, ajout, modification, suppression, total AJAX |
| `facturePDF/database.php` | Génération du PDF |

Valeurs actuelles :

- Hôte : `127.0.0.2`
- Port : `3306` (non écrit dans le DSN, c’est le port par défaut)
- Base : `humblot`
- Utilisateur : `humblot`
- Mot de passe : `humblot`

## Base de données

Créer l’utilisateur, la base et les tables :

```sql
CREATE DATABASE IF NOT EXISTS humblot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'humblot'@'localhost' IDENTIFIED BY 'humblot';
GRANT ALL PRIVILEGES ON humblot.* TO 'humblot'@'localhost';
FLUSH PRIVILEGES;

USE humblot;

CREATE TABLE categorie (
  id_categorie INT NOT NULL AUTO_INCREMENT,
  categorie VARCHAR(255) NOT NULL,
  PRIMARY KEY (id_categorie)
) ENGINE=InnoDB;

CREATE TABLE sous_categorie (
  id_sous_categorie INT NOT NULL AUTO_INCREMENT,
  sous_categorie VARCHAR(255) NOT NULL,
  PRIMARY KEY (id_sous_categorie)
) ENGINE=InnoDB;

CREATE TABLE zone (
  id_zone INT NOT NULL AUTO_INCREMENT,
  zone VARCHAR(255) NOT NULL,
  prix DECIMAL(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_zone)
) ENGINE=InnoDB;

CREATE TABLE prestation (
  id_ajout INT NOT NULL AUTO_INCREMENT,
  type VARCHAR(255) NOT NULL,
  prix DECIMAL(10,2) NOT NULL,
  zone INT NULL,
  sous_categorie INT NOT NULL,
  categorie INT NOT NULL,
  prixttc DECIMAL(10,2) NULL,
  PRIMARY KEY (id_ajout)
) ENGINE=InnoDB;
```

`prestation.zone` vaut `NULL` quand la prestation n’a pas de zone. `prix` est le montant HT enregistré. `prixttc` est calculé à l’ajout : HT, plus le supplément de la zone s’il y en a un, plus la TVA saisie dans le formulaire.

MySQL résout `127.0.0.2` en `localhost`. Le compte doit donc exister pour l’hôte `localhost`, pas seulement pour l’adresse IP.

## Lancer le site

Le formulaire du catalogue envoie le devis vers `/ajout/facturePDF/index.php`. Le projet doit donc être servi sous le chemin `/ajout`.

Depuis le dossier parent du projet :

```bash
mkdir -p /tmp/devis-www
ln -sfn /chemin/vers/devis /tmp/devis-www/ajout
php -S 127.0.0.1:8080 -t /tmp/devis-www
```

Puis ouvrir :

- Catalogue et devis : http://127.0.0.1:8080/ajout/index.php
- Ajout : http://127.0.0.1:8080/ajout/ajout.php
- Modification et suppression : http://127.0.0.1:8080/ajout/supression.php

Le PDF s’ouvre dans un nouvel onglet. Il n’est pas enregistré sur le disque.

## Pages

| Fichier | Rôle |
| --- | --- |
| `index.php` | Catalogue par catégorie, sous-catégorie et zone. Cases à cocher, total HT, formulaire client |
| `script_ajax.php` | Recalcule le total HT des cases cochées, toutes les 750 ms |
| `ajout.php` | Formulaires : prestation, catégorie ou sous-catégorie, zone |
| `ajout_sql.php` | Enregistre ces formulaires |
| `supression.php` | Liste les prestations, liens modifier / supprimer, suppression d’une catégorie, sous-catégorie ou zone |
| `update.php` | Modifie une prestation |
| `delete.php` | Supprime une prestation après confirmation |
| `delete_categorie.php` | Supprime une catégorie, une sous-catégorie ou une zone |
| `facturePDF/index.php` | Reçoit le formulaire et construit le PDF |
| `facturePDF/facturePDF.php` | Classe PDF, au-dessus de FPDF |
| `facturePDF/gabarit0.php` | Mise en page utilisée par défaut |
| `facturePDF/gabarit1.php` | Autre mise en page, si l’URL contient `?id=1` |
| `teste.php` | Ancien script d’essai, non utilisé par le site |

## Devis PDF

Le client remplit le nom, l’adresse et un contact, coche des prestations, puis envoie le formulaire. Le PDF affiche l’en-tête Valbrume, le logo, le client, les lignes (type, zone, prix HT) et les totaux HT et TTC.

Le numéro de facture est tiré au hasard à chaque génération. La date est celle du jour, au format `Valbrume le jj.mm.aa`.

Le logo est `facturePDF/logo-valbrume.jpg`. S’il est absent, le PDF sort quand même, sans image.

`?download=1` sur `facturePDF/index.php` propose le téléchargement au lieu de l’affichage.

## Arborescence utile

```
database.php
index.php
ajout.php
ajout_sql.php
update.php
delete.php
delete_categorie.php
supression.php
script_ajax.php
teste.php
css/                  Bootstrap 3
js/                   jQuery et Bootstrap
facturePDF/
  database.php
  index.php
  facturePDF.php
  fpdf.php
  gabarit0.php
  gabarit1.php
  logo-valbrume.jpg
  font/               Polices FPDF
```

## Limites connues

- Aucune authentification sur les pages d’ajout, de modification et de suppression.
- Plusieurs requêtes du catalogue concatènent encore des identifiants dans le SQL.
- Le supplément de zone est ajouté au prix HT à chaque enregistrement et à chaque modification d’une prestation.
- `delete_categorie.php` compare le bouton à des constantes PHP non quotées (`supprimer_la_categorie`, etc.).
- Le catalogue parcourt les catégories de l’identifiant minimum à l’identifiant maximum. Un trou dans les identifiants produit une requête vide, sans ligne affichée.
- `teste.php` interroge des colonnes qui ne correspondent plus au schéma.
