<?php

namespace Controller;

use PDOException;
use Service\SqlRunner;
use Studoo\EduFramework\Core\Controller\Request;
use Studoo\EduFramework\Core\Controller\Route;
use Studoo\EduFramework\Core\Exception\ErrorHttpStatusException;
use Studoo\EduFramework\Core\View\TwigCore;

/**
 * Exercice 5 — Plan d'exécution (EXPLAIN)
 *
 * GET  /explain              : EXPLAIN des requêtes témoins (+ ANALYZE / chrono si ?mesurer=1)
 * POST /explain/index        : crée (action=creer) ou supprime (action=supprimer) les index
 *
 * Avant de créer les index, les plans courants sont mémorisés en session
 * pour comparer AVANT / APRÈS sur la même page.
 */
class ExplainController
{
    /** Requêtes témoins : clé => [titre, explication, SQL, utilise :genre, coûteuse] */
    private const REQUETES = [
        'genre' => [
            'Jointure + filtre sur le genre',
            'Sans index sur livres.genre ni emprunts.livre_id, MariaDB lit toutes les lignes (type=ALL).',
            'SELECT l.id, l.titre, COUNT(e.id) AS nb_emprunts
FROM livres l
JOIN emprunts e ON e.livre_id = l.id
WHERE l.genre = :genre
GROUP BY l.id, l.titre
ORDER BY nb_emprunts DESC',
            true,
            false,
        ],
        'lente' => [
            'Top 10 des livres empruntés — version inefficace (sous-requêtes corrélées)',
            'Chaque sous-requête est exécutée une fois PAR livre : 10 000 × COUNT(*) sur emprunts (20 000 lignes) sans index.',
            "SELECT l.titre,
       (SELECT CONCAT(a.prenom, ' ', a.nom)
        FROM auteurs a WHERE a.id = l.auteur_id) AS auteur,
       (SELECT COUNT(*) FROM emprunts e WHERE e.livre_id = l.id) AS nb_emprunts
FROM livres l
ORDER BY nb_emprunts DESC
LIMIT 10",
            false,
            true,
        ],
        'optimisee' => [
            'Top 10 des livres empruntés — version optimisée (agréger avant de joindre)',
            'On agrège d\'abord emprunts (table dérivée limitée à 10 lignes), puis on joint seulement ces 10 livres.',
            "SELECT l.titre, CONCAT(a.prenom, ' ', a.nom) AS auteur, agg.nb_emprunts
FROM (
    SELECT livre_id, COUNT(*) AS nb_emprunts
    FROM emprunts
    GROUP BY livre_id
    ORDER BY nb_emprunts DESC
    LIMIT 10
) agg
JOIN livres l  ON l.id = agg.livre_id
JOIN auteurs a ON a.id = l.auteur_id
ORDER BY agg.nb_emprunts DESC",
            false,
            false,
        ],
    ];

    /** Index recommandés (README + correction) : nom => [table, colonne] */
    private const INDEX = [
        'idx_livres_genre'                   => ['livres', 'genre'],
        'idx_livres_isbn'                    => ['livres', 'isbn'],
        'idx_livres_auteur_id'               => ['livres', 'auteur_id'],
        'idx_utilisateurs_email'             => ['utilisateurs', 'email'],
        'idx_utilisateurs_ville'             => ['utilisateurs', 'ville'],
        'idx_emprunts_livre_id'              => ['emprunts', 'livre_id'],
        'idx_emprunts_utilisateur_id'        => ['emprunts', 'utilisateur_id'],
        'idx_commandes_utilisateur_id'       => ['commandes', 'utilisateur_id'],
        'idx_commande_lignes_commande_id'    => ['commande_lignes', 'commande_id'],
        'idx_livres_categories_categorie_id' => ['livres_categories', 'categorie_id'],
    ];

    public function index(Request $request): string|null
    {
        $genres  = array_column(SqlRunner::fetchAll('SELECT DISTINCT genre FROM livres ORDER BY genre'), 'genre');
        $genre   = $this->genreValide(SqlRunner::queryString('genre', 'Policier'), $genres);
        $mesurer = isset($_GET['mesurer']);

        $avant   = $_SESSION['explain_avant'] ?? null;
        $message = $_SESSION['explain_message'] ?? null; // message « flash » : affiché une seule fois
        unset($_SESSION['explain_message']);

        $analyses = [];
        foreach (self::REQUETES as $cle => [$titre, $explication, $sql]) {
            $analyses[$cle] = [
                'titre'       => $titre,
                'explication' => $explication,
                'sql'         => $sql,
                'courant'     => $this->analyser($cle, $genre, $mesurer),
                'avant'       => $avant !== null && $avant['genre'] === $genre ? ($avant['plans'][$cle] ?? null) : null,
            ];
        }

        return TwigCore::getEnvironment()->render('requetes/explain.html.twig', [
            'titre'          => '5. Plan d\'exécution (EXPLAIN)',
            'actif'          => 'explain',
            'genres'         => $genres,
            'genre'          => $genre,
            'mesurer'        => $mesurer,
            'analyses'       => $analyses,
            'index'          => $this->indexExistants(),
            'ddlCreation'    => $this->ddlCreation(),
            'ddlSuppression' => $this->ddlSuppression(),
            'message'        => $message,
        ]);
    }

    public function gererIndex(Request $request): string|null
    {
        if ($request->isCsrfTokenValid('explain_index') === false) {
            throw new ErrorHttpStatusException('Jeton CSRF invalide ou expiré', 403);
        }

        $action  = $_POST['action'] ?? '';
        $genre   = is_string($_POST['genre'] ?? null) ? $_POST['genre'] : 'Policier';
        $mesurer = isset($_POST['mesurer']);

        try {
            if ($action === 'creer') {
                // Photo des plans AVANT la création des index
                $plans = [];
                foreach (array_keys(self::REQUETES) as $cle) {
                    $plans[$cle] = $this->analyser($cle, $genre, $mesurer);
                }
                $_SESSION['explain_avant'] = ['genre' => $genre, 'plans' => $plans];

                foreach ($this->ddlCreation() as $ddl) {
                    SqlRunner::exec($ddl);
                }
                $_SESSION['explain_message'] = count(self::INDEX) . ' index créés : comparez les plans avant / après.';
            } elseif ($action === 'supprimer') {
                foreach ($this->ddlSuppression() as $ddl) {
                    SqlRunner::exec($ddl);
                }
                unset($_SESSION['explain_avant']);
                $_SESSION['explain_message'] = 'Index supprimés : la base est revenue à son état initial (aucun index secondaire).';
            }
        } catch (PDOException $e) {
            $_SESSION['explain_message'] = 'Erreur : ' . $e->getMessage();
        }

        $url = (new Route())->getNameToPath('explain') . '?genre=' . urlencode($genre) . ($mesurer ? '&mesurer=1' : '');
        header('Location: ' . $url);
        return null;
    }

    /**
     * EXPLAIN (toujours) + ANALYZE FORMAT=JSON et chrono (requêtes rapides, ou toutes si $mesurer).
     *
     * @return array<string, mixed>
     */
    private function analyser(string $cle, string $genre, bool $mesurer): array
    {
        [, , $sql, $avecGenre, $couteuse] = self::REQUETES[$cle];
        $params  = $avecGenre ? ['genre' => $genre] : [];
        $explain = SqlRunner::run('EXPLAIN', 'EXPLAIN ' . $sql, $params);

        // Estimation du nombre de lignes examinées :
        //  - requête principale : produit des « rows » des tables jointes
        //  - sous-requête dépendante (corrélée) : rejouée pour CHAQUE ligne de la requête principale
        //  - table dérivée / autre sous-requête : exécutée une seule fois
        $principale = 1;
        $autres     = 0;
        $dependantes = [];
        foreach ($explain['lignes'] as $ligne) {
            $rows = max(1, (int) ($ligne['rows'] ?? 1));
            $type = (string) ($ligne['select_type'] ?? '');
            if ($type === 'SIMPLE' || $type === 'PRIMARY') {
                $principale *= $rows;
            } elseif (str_starts_with($type, 'DEPENDENT')) {
                $dependantes[] = $rows;
            } else {
                $autres += $rows;
            }
        }
        $rowsExaminees = $principale + $autres;
        foreach ($dependantes as $rows) {
            $rowsExaminees += $principale * $rows;
        }

        $plan = [
            'date'           => date('H:i:s'),
            'explain'        => $explain,
            'rows_examinees' => $rowsExaminees,
            'scan_complet'   => in_array('ALL', array_column($explain['lignes'], 'type'), true),
            'mesure'         => false,
            'analyze'        => null,
            'duree_ms'       => null,
        ];

        if ($couteuse === false || $mesurer) {
            // ANALYZE exécute réellement la requête et renvoie le plan + les compteurs réels (r_rows, r_total_time_ms)
            $debut   = hrtime(true);
            $analyze = SqlRunner::fetchAll('ANALYZE FORMAT=JSON ' . $sql, $params);
            $plan['duree_ms'] = round((hrtime(true) - $debut) / 1e6, 2);
            $plan['analyze']  = $this->formaterJson((string) (array_values($analyze[0] ?? [])[0] ?? ''));
            $plan['mesure']   = true;
        }

        return $plan;
    }

    /** @param string[] $genres */
    private function genreValide(string $genre, array $genres): string
    {
        return in_array($genre, $genres, true) ? $genre : 'Policier';
    }

    private function formaterJson(string $json): string
    {
        $decode = json_decode($json, true);
        return $decode === null ? $json : (string) json_encode($decode, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /** @return array<int, array<string, mixed>> */
    private function indexExistants(): array
    {
        return SqlRunner::fetchAll(
            "SELECT TABLE_NAME AS table_name, INDEX_NAME AS index_name, COLUMN_NAME AS colonne
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND INDEX_NAME <> 'PRIMARY'
             ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX"
        );
    }

    /** @return string[] */
    private function ddlCreation(): array
    {
        $ddl = [];
        foreach (self::INDEX as $nom => [$table, $colonne]) {
            $ddl[] = "CREATE INDEX IF NOT EXISTS {$nom} ON {$table} ({$colonne});";
        }
        return $ddl;
    }

    /** @return string[] */
    private function ddlSuppression(): array
    {
        $ddl = [];
        foreach (self::INDEX as $nom => [$table]) {
            $ddl[] = "DROP INDEX IF EXISTS {$nom} ON {$table};";
        }
        return $ddl;
    }
}
