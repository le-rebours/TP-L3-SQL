![separe](https://github.com/studoo-app/.github/blob/main/profile/studoo-banner-logo.png)
# TP SQL pour les L3 STS

> [!CAUTION]
> Ce TP demande des prérequis : **Docker** et un administrateur SQL comme **DataGrip** (JetBrains) ou tout autre client compatible MariaDB.

---

## 📌 Introduction

Ce TP a pour objectif de vous familiariser avec la manipulation d'une base de données SQL dans un environnement Docker. Vous allez travailler avec une base de données complète de **bibliothèque**, contenant des tables liées pour représenter des auteurs, des livres, des utilisateurs, des emprunts, des commandes et des catégories.

> [!WARNING]
> La base fournie est **volontairement « sale »** à des fins pédagogiques :
> - **aucun index secondaire** ni clé étrangère n'a été créé,
> - des **doublons** et des **données orphelines** ont été injectés.
>
> À vous de diagnostiquer ces problèmes (`EXPLAIN`, `GROUP BY ... HAVING`, `LEFT JOIN ... IS NULL`) puis de mettre en place les bonnes pratiques : index, contraintes `UNIQUE`, clés étrangères. L'inventaire complet des anomalies est disponible dans [`cours/DONNEES_TP.md`](./cours/DONNEES_TP.md) *(réservé au correcteur !)*.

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

La base de données `app_db` contient les tables suivantes :

```mermaid
erDiagram
    auteurs ||--o{ livres : "écrit"
    livres ||--o{ livres_categories : "appartient à"
    categories ||--o{ livres_categories : "contient"
    livres ||--o{ emprunts : "emprunté"
    utilisateurs ||--o{ emprunts : "emprunte"
    utilisateurs ||--o{ commandes : "passe"
    commandes ||--|{ commande_lignes : "contient"
    livres ||--o{ commande_lignes : "détail"

    auteurs {
        int id PK
        string nom
        string prenom
        string nationalite
        date date_naissance
        date date_deces
        text biographie
    }

    livres {
        int id PK
        string titre
        string isbn
        int annee_publication
        string genre
        text resume
        int nb_pages
        string editeur
        decimal prix
        int stock
        string langue
        int auteur_id FK
    }

    utilisateurs {
        int id PK
        string nom
        string prenom
        string email
        string telephone
        string adresse
        string ville
        string code_postal
        string pays
        date date_inscription
    }

    emprunts {
        int id PK
        int utilisateur_id FK
        int livre_id FK
        date date_emprunt
        date date_retour_prevue
        date date_retour_effective
        int note
        text commentaire
    }

    commandes {
        int id PK
        int utilisateur_id FK
        date date_commande
        string statut
        string numero_facture
        date date_facture
        string adresse_facturation
        decimal montant_ht
        decimal montant_tva
        decimal montant_ttc
        string mode_paiement
    }

    commande_lignes {
        int id PK
        int commande_id FK
        int livre_id FK
        int quantite
        decimal prix_unitaire
    }

    categories {
        int id PK
        string nom
        string description
    }

    livres_categories {
        int livre_id FK
        int categorie_id FK
    }
```

> [!NOTE]
> Le diagramme ci-dessus représente les relations **logiques** entre les tables.
> Dans la base importée, **aucune clé étrangère n'existe encore** : c'est à vous
> de les créer après avoir nettoyé les données.

### 📋 Détails des données

- **1000 auteurs** avec biographies détaillées.
- **10 000 livres** avec résumés, ISBN (valides), genres, éditeurs, prix...
- **4000 utilisateurs** avec adresses, emails, téléphones...
- **20 000 emprunts** avec dates, commentaires et notes.
- **4000 commandes** avec factures, statuts et lignes de commande (détail).
- **40 catégories** de livres.
- **30 000 relations** entre livres et catégories (relation *many-to-many*).

---

## ⚙️ Prérequis

1. **Docker** : Assurez-vous que Docker est installé et en cours d'exécution sur votre machine.
   - [Télécharger Docker](https://www.docker.com/get-started)
2. **Client SQL** : Installez un client SQL pour interagir avec la base de données. Exemples :
   - [DataGrip](https://www.jetbrains.com/datagrip/) (recommandé)
   - [DBeaver](https://dbeaver.io/)
   - phpMyAdmin est également fourni dans la stack Docker (voir ci-dessous).

---

## 🚀 Mise en place avec Docker

### 1. Démarrer la stack

Le fichier [`docker/compose.yml`](./docker/compose.yml) définit deux services :

- **app-mariadb** : le serveur MariaDB (base `app_db`), port `3306`,
- **app-pma** : une interface phpMyAdmin, port `8082`.

```bash
cd docker
docker compose up -d
```

> [!TIP]
> Un dump déjà importé est conservé dans le volume `./dbdata` : si le conteneur
> démarre avec des données existantes, il ne réexécute pas les scripts d'init.
> Pour repartir de zéro : `docker compose down -v` puis supprimez le dossier `dbdata/`.

### 2. Vérifier que le conteneur est en cours d'exécution

```bash
docker ps
```

Vous devriez voir vos conteneurs `app-mariadb` et `app-pma` dans la liste.

### 3. Identifiants

| Élément | Valeur |
|---|---|
| Base de données | `app_db` |
| Utilisateur | `lerebours` |
| Mot de passe | `lr75` |
| Root (mot de passe) | `lr75root` |
| Hôte / Port | `127.0.0.1` / `3306` |
| phpMyAdmin | `http://localhost:8082` |

### 4. Commandes utiles pour Docker

```bash
# Voir les logs du conteneur (pour déboguer)
docker logs app-mariadb

# Voir les logs en temps réel (suivre les nouvelles entrées)
docker logs -f app-mariadb

# Entrer dans le conteneur en mode interactif (Bash)
docker exec -it app-mariadb bash

# Arrêter les conteneurs
docker compose stop

# Redémarrer les conteneurs
docker compose restart

# Supprimer les conteneurs (attention : les données seront perdues si non sauvegardées)
docker compose down
```

---

## 📥 Importer la base de données

### Importer le fichier `sql/bibliotheque.sql`

Exécutez la commande suivante depuis la racine du projet pour importer le fichier dans votre conteneur Docker :

```bash
docker exec -i app-mariadb mariadb -ulerebours -plr75 app_db < sql/bibliotheque.sql
```

Le script est **idempotent** : il supprime et recrée les tables avant d'insérer les données, vous pouvez donc le relancer sans risque pour repartir d'une base propre.

### Alternative : importer directement depuis votre machine (si vous avez le client MariaDB)

```bash
mariadb -h 127.0.0.1 -u lerebours -plr75 app_db < sql/bibliotheque.sql
```

### Alternative : via phpMyAdmin

Ouvrez `http://localhost:8082`, connectez-vous avec les identifiants ci-dessus, sélectionnez la base `app_db` puis utilisez l'onglet **Importer** avec le fichier `sql/bibliotheque.sql`.

---

## 📁 Utilisation des fichiers RAW

Le dossier `raw/` contient d'autres jeux de données SQL (`entreprise.sql`, `etablissement.sql`) pour des exercices complémentaires. Dans ce TP, **seul le fichier `sql/bibliotheque.sql` sera utilisé**.

Pour compresser ou décompresser les fichiers RAW :
```bash
# Compresser
zip raw.zip raw/*.sql

# Décompresser
unzip raw.zip -d raw/
```

---

## 🔍 Vérifier l'importation

1. Connectez-vous à votre base de données :

```bash
docker exec -it app-mariadb mariadb -ulerebours -plr75 app_db
```

2. Listez les tables pour vérifier que l'importation a réussi :

```sql
SHOW TABLES;
```

3. Vérifiez les volumes attendus :

```sql
SELECT 'auteurs' AS table_name, COUNT(*) AS nb FROM auteurs
UNION ALL SELECT 'livres', COUNT(*) FROM livres
UNION ALL SELECT 'utilisateurs', COUNT(*) FROM utilisateurs
UNION ALL SELECT 'emprunts', COUNT(*) FROM emprunts
UNION ALL SELECT 'commandes', COUNT(*) FROM commandes
UNION ALL SELECT 'categories', COUNT(*) FROM categories
UNION ALL SELECT 'livres_categories', COUNT(*) FROM livres_categories;
```

Résultat attendu : `1000, 10000, 4000, 20000, 4000, 40, 30000`.

---

## 🛠️ Utiliser un client SQL (DataGrip, DBeaver, etc.)

1. **Configurer une nouvelle connexion** :
   - **Hôte** : `127.0.0.1` ou `localhost`
   - **Port** : `3306`
   - **Utilisateur** : `lerebours`
   - **Mot de passe** : `lr75`
   - **Base de données** : `app_db`

2. **Tester la connexion** et explorer les tables.

---

## 📝 Exercices suggérés

> [!NOTE]
> Voici un guide complet SQL [SQL Basics Cheat Sheet](./SQL%20Basics%20Cheat%20Sheet.pdf) : Un résumé des commandes SQL essentielles, qui provient du site officiel https://learnsql.com/

> [!CAUTION]
> 🎓 **Réservé au correcteur** : la correction détaillée de tous les exercices (requêtes validées + résultats attendus + barème) est disponible dans [`cours/00 - Correction TP SQL.md`](./cours/00%20-%20Correction%20TP%20SQL.md). L'inventaire des anomalies de la base est dans [`cours/DONNEES_TP.md`](./cours/DONNEES_TP.md).

### 1. Requêtes simples

- Lister tous les livres écrits par un auteur spécifique.
- Trouver les 10 livres les plus empruntés.
- Calculer le nombre total d'emprunts par utilisateur.

### 2. Requêtes avancées

- Trouver les auteurs dont les livres ont été empruntés plus de 40 fois.
- Calculer le chiffre d'affaires total (montants TTC) par commande.
- Lister les catégories les plus populaires (nombre de livres par catégorie).

### 3. Jointures et sous-requêtes

- Lister les livres qui n'ont jamais été empruntés.
- Trouver les utilisateurs qui ont emprunté des livres dans une catégorie spécifique.

### 4. Fonctions d'agrégation

- Calculer la note moyenne des livres.
- Trouver le montant total des commandes par utilisateur.

### 5. Plan d'exécution (`EXPLAIN`) 🐢

La base ne contient **aucun index secondaire** : observez, puis corrigez.

- Exécuter `EXPLAIN` sur une jointure avec filtre (ex. livres de genre `Policier`) et constater le `type=ALL` (scan complet) ;
- Créer les index pertinents (`livres.genre`, `livres.isbn`, `utilisateurs.email`, `utilisateurs.ville`, `emprunts.livre_id`, `emprunts.utilisateur_id`, `commandes.utilisateur_id`...) ;
- Comparer le plan d'exécution **avant / après** (`rows` examinées, `key` utilisée) ;
- Mesurer l'impact avec `ANALYZE FORMAT=JSON` ou sur des requêtes chronométrées.

### 6. Chasse aux doublons 🔍

Des doublons ont été volontairement injectés. Détectez-les puis dédoublonnez :

- Auteurs homonymes, utilisateurs partageant un email, livres au même ISBN ;
- Emprunts saisis deux fois, numéros de facture en double, relations livre↔catégorie identiques ;
- Indice : `GROUP BY ... HAVING COUNT(*) > 1`, puis suppression en gardant la « meilleure » ligne (ex. l'`id` le plus petit).

### 7. Données orphelines & intégrité référentielle 🧹

Des lignes référencent des enregistrements inexistants. Détectez-les, corrigez, puis blindez la base :

- Détecter les orphelins avec `LEFT JOIN ... WHERE ... IS NULL` (livres sans auteur, emprunts/commandes d'utilisateurs inexistants, relations invalides...) ;
- Supprimer ou réparer les lignes fautives ;
- Créer les **clés étrangères** avec la bonne règle `ON DELETE` (`CASCADE` pour `emprunts`, `commande_lignes` et `livres_categories`, `RESTRICT` pour `livres.auteur_id` et `commandes.utilisateur_id`) ;
- Ajouter les contraintes `UNIQUE` (ISBN, email, numéro de facture), un `CHECK (note BETWEEN 1 AND 5)` sur `emprunts` et une clé primaire composite `(livre_id, categorie_id)` sur `livres_categories`.

---

## 📌 Notes supplémentaires

- Le fichier `sql/bibliotheque.sql` est au format **SQL standard compatible MariaDB**.
- **Encodage** : UTF-8 (`utf8mb4`).
- **Taille** : ~10 Mo.
- Le dump est généré par le script [`sql/generate_data.py`](./sql/generate_data.py) (données reproductibles, graine fixe) : `python3 sql/generate_data.py sql/bibliotheque.sql`.
- L'inventaire des anomalies injectées est documenté dans [`cours/DONNEES_TP.md`](./cours/DONNEES_TP.md) *(réservé au correcteur)*.

---

## 🚨 Problèmes courants

1. **Erreur de connexion à MariaDB** :
   - Vérifiez que le conteneur Docker est en cours d'exécution (`docker ps`).
   - Assurez-vous que le port `3306` n'est pas déjà utilisé.

2. **Erreur d'importation** :
   - Vérifiez que le fichier SQL est valide et compatible avec MariaDB.
   - Assurez-vous que la base de données `app_db` existe (elle est créée automatiquement par le conteneur).

3. **Problèmes de permissions** :
   - Si vous rencontrez des erreurs de permissions, essayez d'utiliser `sudo` ou de modifier les permissions du fichier :
     ```bash
     chmod 644 sql/bibliotheque.sql
     ```

---

## 📚 Ressources utiles

- [Documentation MariaDB](https://mariadb.org/documentation/)
- [Documentation EXPLAIN (MariaDB)](https://mariadb.com/kb/en/explain/)
- [Guide DataGrip](https://www.jetbrains.com/help/datagrip/getting-started-with-datagrip.html)
- [SQL Basics Cheat Sheet](./SQL%20Basics%20Cheat%20Sheet.pdf) : Un résumé des commandes SQL essentielles.
