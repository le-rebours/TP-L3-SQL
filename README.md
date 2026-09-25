![separe](https://github.com/studoo-app/.github/blob/main/profile/studoo-banner-logo.png)
# TP SQL pour les L3 STS

> [!CAUTION]
> Ce TP demande des prérequis : **Docker** et un administrateur SQL comme **DataGrip** (JetBrains) ou tout autre client compatible MariaDB.

---

## 📌 Introduction
Ce TP a pour objectif de vous familiariser avec la manipulation d'une base de données SQL dans un environnement Docker. Vous allez travailler avec une base de données complète de **bibliothèque**, contenant des tables liées pour représenter des auteurs, des livres, des utilisateurs, des emprunts, des commandes et des catégories.

---

## 📚 Rappel des commandes SQL

Voici un schéma récapitulatif des principales catégories de commandes SQL :

```mermaid
mindmap
  root((SQL))
    DDL
      CREATE
      DROP
      ALTER
      TRUNCATE
    DML
      INSERT
      UPDATE
      DELETE
    DCL
      GRANT
      REVOKE
    TCL
      COMMIT
      ROLLBACK
    DQL
      SELECT
```

**Légende** :
- **DDL** (Data Definition Language) : Définition du schéma de la base de données.
- **DML** (Data Manipulation Language) : Manipulation des données.
- **DCL** (Data Control Language) : Gestion des droits d'accès.
- **TCL** (Transaction Control Language) : Gestion des transactions.
- **DQL** (Data Query Language) : Requêtage des données.

---

## 📊 Structure de la base de données

La base de données `bibliotheque` contient les tables suivantes :

```mermaid
erDiagram
    auteur ||--o{ livre : "écrit"
    livre ||--o{ livre_categorie : "appartient à"
    categorie ||--o{ livre_categorie : "contient"
    livre ||--o{ emprunt : "emprunté"
    utilisateur ||--o{ emprunt : "emprunte"
    utilisateur ||--o{ commande : "passe"
    commande ||--|{ livre : "contient"

    auteur {
        int id PK
        string nom
        string prenom
        text biographie
        date date_naissance
    }

    livre {
        int id PK
        string titre
        string isbn
        text resume
        int annee_publication
        int auteur_id FK
    }

    utilisateur {
        int id PK
        string nom
        string prenom
        string email
        string adresse
        string ville
        string code_postal
    }

    emprunt {
        int id PK
        int livre_id FK
        int utilisateur_id FK
        date date_emprunt
        date date_retour
        text commentaire
        int note
    }

    commande {
        int id PK
        int utilisateur_id FK
        date date_commande
        decimal montant_total
        string statut
    }

    categorie {
        int id PK
        string nom
        text description
    }

    livre_categorie {
        int livre_id FK,PK
        int categorie_id FK,PK
    }
```

### 📋 Détails des données
- **500 auteurs** avec biographies détaillées.
- **5000 livres** avec résumés, ISBN, genres, etc.
- **2000 utilisateurs** avec adresses, emails, etc.
- **10 000 emprunts** avec dates, commentaires et notes.
- **2000 commandes** avec factures et statuts.
- **20 catégories** de livres.
- **15 000 relations** entre livres et catégories (relation *many-to-many*).

---

## ⚙️ Prérequis

1. **Docker** : Assurez-vous que Docker est installé et en cours d'exécution sur votre machine.
   - [Télécharger Docker](https://www.docker.com/get-started)
2. **Client SQL** : Installez un client SQL pour interagir avec la base de données. Exemples :
   - [DataGrip](https://www.jetbrains.com/datagrip/) (recommandé)
   - [DBeaver](https://dbeaver.io/)

---

## 🚀 Mise en place avec Docker

### 1. Lancer un conteneur MariaDB

Exécutez la commande suivante pour démarrer un conteneur MariaDB avec une base de données nommée `bibliotheque` :

```bash
docker run --name app-mariadb -e MYSQL_ROOT_PASSWORD=rootpassword -e MYSQL_DATABASE=bibliotheque -p 3306:3306 -d mariadb:latest

# Alternative avec Docker Compose (si vous avez un fichier docker-compose.yml)
docker compose up -d
```

> **⚠️ Note** : Remplacez `rootpassword` par un mot de passe sécurisé de votre choix.

### 2. Vérifier que le conteneur est en cours d'exécution

```bash
docker ps
```

Vous devriez voir votre conteneur `app-mariadb` dans la liste.

### 3. Commandes utiles pour Docker

Voici quelques commandes supplémentaires pour interagir avec votre conteneur :

```bash
# Voir les logs du conteneur (pour déboguer)
docker logs app-mariadb

# Voir les logs en temps réel (suivre les nouvelles entrées)
docker logs -f app-mariadb

# Entrer dans le conteneur en mode interactif (Bash)
docker exec -it app-mariadb bash

# Arrêter le conteneur
docker stop app-mariadb

# Redémarrer le conteneur
docker restart app-mariadb

# Supprimer le conteneur (attention : les données seront perdues si non sauvegardées)
docker rm -f app-mariadb
```

---

## 📥 Importer la base de données

### Importer le fichier `bibliotheque_database.sql`

1. Copiez le fichier `bibliotheque_database.sql` dans un répertoire accessible.
2. Exécutez la commande suivante pour importer le fichier dans votre conteneur Docker :

```bash
# Copier le fichier dans le conteneur
docker cp bibliotheque_database.sql app-mariadb:/tmp/bibliotheque_database.sql

# Importer le fichier dans la base de données
docker exec -i app-mariadb mariadb -uroot -prootpassword bibliotheque < bibliotheque_database.sql
```

### Alternative : Importer directement depuis votre machine (si vous avez le client Mysql)

Si vous préférez, vous pouvez importer le fichier directement depuis votre terminal sans passer par Docker :

```bash
mariadb -h 127.0.0.1 -u root -p bibliotheque < bibliotheque_database.sql
```

---

## 📁 Utilisation des fichiers RAW

Le dossier `raw/` peut contenir des fichiers SQL supplémentaires pour des exercices complémentaires. Dans ce TP, **seul le fichier `bibliotheque_database.sql` sera utilisé**.

---

## 🔍 Vérifier l'importation

1. Connectez-vous à votre base de données :

```bash
mariadb -h 127.0.0.1 -u root -p bibliotheque
```

2. Listez les tables pour vérifier que l'importation a réussi :

```sql
SHOW TABLES;
```

3. Exécutez une requête simple pour vérifier les données :

```sql
SELECT COUNT(*) FROM livre;
SELECT COUNT(*) FROM auteur;
```

---

## 🛠️ Utiliser un client SQL (DataGrip, DBeaver, etc.)

1. **Configurer une nouvelle connexion** :
   - **Hôte** : `127.0.0.1` ou `localhost`
   - **Port** : `3306`
   - **Utilisateur** : `root`
   - **Mot de passe** : `rootpassword` (ou celui que vous avez défini)
   - **Base de données** : `bibliotheque`

2. **Tester la connexion** et explorer les tables.

---

## 📝 Exercices suggérés

> [!NOTE]
> Voici un guide complet SQL [SQL Basics Cheat Sheet](./SQL%20Basics%20Cheat%20Sheet.pdf) : Un résumé des commandes SQL essentielles. qui provient du site officiel https://learnsql.com/

Voici quelques idées d'exercices pour travailler avec cette base de données :

1. **Requêtes simples** :
   - Lister tous les livres écrits par un auteur spécifique.
   - Trouver les 10 livres les plus empruntés.
   - Calculer le nombre total d'emprunts par utilisateur.

2. **Requêtes avancées** :
   - Trouver les auteurs dont les livres ont été empruntés plus de 100 fois.
   - Calculer le chiffre d'affaires total par commande.
   - Lister les catégories les plus populaires (nombre de livres par catégorie).

3. **Jointures et sous-requêtes** :
   - Lister les livres qui n'ont jamais été empruntés.
   - Trouver les utilisateurs qui ont emprunté des livres dans une catégorie spécifique.

4. **Fonctions d'agrégation** :
   - Calculer la note moyenne des livres.
   - Trouver le montant total des commandes par utilisateur.

---

## 📌 Notes supplémentaires

- Le fichier `bibliotheque_database.sql` est au format **SQL standard compatible MariaDB**.
- **Encodage** : UTF-8.
- **Taille** : ~11 Mo.
- Pour compresser ou décompresser les fichiers RAW, utilisez :
  ```bash
  # Compresser
  zip raw.zip raw/*.sql

  # Décompresser
  unzip raw.zip -d raw/
  ```

---

## 🚨 Problèmes courants

1. **Erreur de connexion à MariaDB** :
   - Vérifiez que le conteneur Docker est en cours d'exécution (`docker ps`).
   - Assurez-vous que le port `3306` n'est pas déjà utilisé.

2. **Erreur d'importation** :
   - Vérifiez que le fichier SQL est valide et compatible avec MariaDB.
   - Assurez-vous que la base de données `bibliotheque` existe.

3. **Problèmes de permissions** :
   - Si vous rencontrez des erreurs de permissions, essayez d'utiliser `sudo` ou de modifier les permissions du fichier :
     ```bash
     chmod 644 bibliotheque_database.sql
     ```

---

## 📚 Ressources utiles

- [Documentation MariaDB](https://mariadb.org/documentation/)
- [Guide DataGrip](https://www.jetbrains.com/help/datagrip/getting-started-with-datagrip.html)
- [SQL Basics Cheat Sheet](./SQL%20Basics%20Cheat%20Sheet.pdf) : Un résumé des commandes SQL essentielles.



