# Devis

Application PHP pour composer un devis à partir d’un catalogue, puis l’ouvrir en PDF. Le catalogue est organisé en catégories, sous-catégories et zones. Le nom, l’adresse et le logo de l’entreprise ne sont pas fixés : ils se règlent dans `entreprise.php`.

Les pages sont des scripts PHP, sans framework ni Composer. L’affichage utilise Bootstrap 3. Le PDF est produit avec FPDF, dans `facturePDF/`.

## Mise en route

1. Renseigner `entreprise.php`.
2. Renseigner la base dans `database.php` et `facturePDF/database.php`. Les deux fichiers doivent viser la même base.
3. Créer les tables.
4. Lancer le site sous le chemin `/ajout`.

## Votre entreprise

`entreprise.php` contient ce qui est imprimé comme émetteur du devis.

| Clé | Rôle |
| --- | --- |
| `nom` | Nom en haut du PDF |
| `rue` | Rue |
| `code_postal` | Code postal |
| `ville` | Ville, aussi utilisée dans la date (`Ville le jj.mm.aa`) |
| `email` | E-mail |
| `telephone` | Téléphone |
| `logo` | Chemin d’un JPEG ou d’un PNG, ou une chaîne vide |

Exemple de logo : placez `logo.jpg` dans `facturePDF/`, puis mettez `'logo' => 'facturePDF/logo.jpg'`. Une chaîne vide donne un PDF sans image.

## Base de données

PHP 8 avec `pdo_mysql`, et MySQL joignable en TCP sur le port `3306`. Le port n’est pas écrit dans le code.

Dans `database.php` et `facturePDF/database.php`, modifiez les quatre valeurs :

- `$dbHost`
- `$dbName`
- `$dbUsername`
- `$dbUserPassword`

`database.php` sert au catalogue, à l’ajout, à la modification, à la suppression et au total. `facturePDF/database.php` sert au PDF. Si les deux fichiers ne pointent pas au même endroit, les lignes cochées ne se retrouvent pas sur le devis.

Créez ensuite la base, l’utilisateur et les tables. Le nom de base et le mot de passe doivent être les mêmes que dans les deux fichiers PHP. L’exemple ci-dessous utilise `devis` / `devis`.

```sql
CREATE DATABASE IF NOT EXISTS devis CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'devis'@'localhost' IDENTIFIED BY 'devis';
GRANT ALL PRIVILEGES ON devis.* TO 'devis'@'localhost';
FLUSH PRIVILEGES;

USE devis;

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

`prestation.zone` reste `NULL` quand la prestation n’a pas de zone. `prix` est le montant HT enregistré. `prixttc` est calculé à l’ajout : HT, plus le supplément de la zone s’il y en a un, plus la TVA saisie dans le formulaire. `zone.prix` est ce supplément.

Si la connexion se fait par une adresse IP, MySQL peut voir le client comme `localhost`. Le compte SQL doit alors exister pour `localhost`.

## Lancer le site

Le formulaire du catalogue envoie le devis vers `/ajout/facturePDF/index.php`. Le projet doit être servi sous `/ajout`.

Depuis le dossier qui contient le projet :

```bash
mkdir -p /tmp/devis-www
ln -sfn "$PWD" /tmp/devis-www/ajout
php -S 127.0.0.1:8080 -t /tmp/devis-www
```

Puis ouvrir :

- Catalogue et devis : http://127.0.0.1:8080/ajout/index.php
- Ajout : http://127.0.0.1:8080/ajout/ajout.php
- Modification et suppression : http://127.0.0.1:8080/ajout/supression.php

Le PDF s’ouvre dans un nouvel onglet. Il n’est pas enregistré sur le disque. Ajoutez `?download=1` à l’adresse du générateur pour proposer le téléchargement.

## Utilisation

Sur le catalogue, cochez des prestations. Le total HT se met à jour. Indiquez le nom, l’adresse et un contact du client, puis envoyez le formulaire.

Le PDF contient l’entreprise, le client, une ligne par prestation (type, zone, prix HT), le total HT et le total TTC. Le numéro de facture est tiré au hasard à chaque envoi.

Pour alimenter le catalogue, ouvrez `ajout.php` : prestation, catégorie, sous-catégorie ou zone. `supression.php` liste les prestations et permet de les modifier ou de les supprimer, ainsi qu’une catégorie, une sous-catégorie ou une zone.

Une prestation a un libellé, un prix HT, un taux de TVA, une catégorie, une sous-catégorie, et éventuellement une zone.

## Fichiers

| Fichier | Rôle |
| --- | --- |
| `entreprise.php` | Identité imprimée sur le devis |
| `database.php` | Connexion MySQL du catalogue |
| `index.php` | Catalogue, cases à cocher, formulaire client |
| `script_ajax.php` | Total HT des cases cochées |
| `ajout.php` | Formulaires d’ajout |
| `ajout_sql.php` | Enregistrement de ces formulaires |
| `supression.php` | Liste, accès modification et suppression |
| `update.php` | Modification d’une prestation |
| `delete.php` | Suppression d’une prestation |
| `delete_categorie.php` | Suppression d’une catégorie, sous-catégorie ou zone |
| `facturePDF/index.php` | Construction du PDF |
| `facturePDF/database.php` | Connexion MySQL du PDF |
| `facturePDF/facturePDF.php` | Mise en page, au-dessus de FPDF |
| `facturePDF/gabarit0.php` | Gabarit utilisé par défaut |
| `facturePDF/gabarit1.php` | Autre gabarit, avec `?id=1` |
| `teste.php` | Ancien essai, non utilisé par le site |

## Limites

- Les pages d’ajout, de modification et de suppression ne demandent pas de mot de passe.
- Une partie des requêtes du catalogue colle encore les identifiants dans le SQL.
- Le supplément de zone est ajouté au prix HT à chaque enregistrement et à chaque modification.
- Le catalogue parcourt les catégories du plus petit identifiant au plus grand. Un trou dans la numérotation n’affiche rien pour cet identifiant.
- `teste.php` interroge des colonnes qui ne correspondent plus aux tables.
