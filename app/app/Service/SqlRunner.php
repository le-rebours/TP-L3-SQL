<?php

namespace Service;

use PDO;
use PDOException;
use Studoo\EduFramework\Core\Service\DatabaseService;

/**
 * Petit service partagé par les controllers du TP :
 * exécute une requête SQL (préparée) et renvoie tout ce qu'il faut pour l'afficher
 * (SQL, colonnes, lignes, durée, erreur éventuelle).
 */
class SqlRunner
{
    /** Nombre maximum de lignes affichées dans un tableau de résultats */
    public const MAX_ROWS = 100;

    /**
     * Exécute une requête et prépare le bloc d'affichage d'un exercice.
     *
     * @param string               $titre    Titre de l'exercice (consigne du README)
     * @param string               $sql      Requête SQL (paramètres nommés :xxx autorisés)
     * @param array<string, mixed> $params   Valeurs des paramètres nommés
     * @param string|null          $notion   Explication pédagogique affichée sous le titre
     * @return array<string, mixed>
     */
    public static function run(string $titre, string $sql, array $params = [], ?string $notion = null): array
    {
        $resultat = [
            'titre'    => $titre,
            'notion'   => $notion,
            'sql'      => trim($sql),
            'params'   => $params,
            'colonnes' => [],
            'lignes'   => [],
            'total'    => 0,
            'tronque'  => false,
            'duree_ms' => null,
            'erreur'   => null,
        ];

        try {
            $debut = hrtime(true);
            $stmt = DatabaseService::getConnect()->prepare($sql);
            $stmt->execute($params);
            $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $resultat['duree_ms'] = round((hrtime(true) - $debut) / 1e6, 2);

            $resultat['total']    = count($lignes);
            $resultat['tronque']  = count($lignes) > self::MAX_ROWS;
            $resultat['lignes']   = array_slice($lignes, 0, self::MAX_ROWS);
            $resultat['colonnes'] = $lignes === [] ? [] : array_keys($lignes[0]);
        } catch (PDOException $e) {
            $resultat['erreur'] = $e->getMessage();
        }

        return $resultat;
    }

    /**
     * Exécute une requête sans mise en forme (listes déroulantes, etc.).
     *
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = DatabaseService::getConnect()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Exécute une instruction sans résultat (DDL : CREATE INDEX, DROP INDEX...).
     */
    public static function exec(string $sql): void
    {
        DatabaseService::getConnect()->exec($sql);
    }

    /**
     * Lit un entier dans la query string (?auteur_id=12) avec une valeur par défaut.
     */
    public static function queryInt(string $cle, int $defaut): int
    {
        $valeur = isset($_GET[$cle]) ? filter_var($_GET[$cle], FILTER_VALIDATE_INT) : false;
        return $valeur === false ? $defaut : $valeur;
    }

    /**
     * Lit une chaîne dans la query string avec une valeur par défaut.
     */
    public static function queryString(string $cle, string $defaut): string
    {
        $valeur = $_GET[$cle] ?? null;
        return is_string($valeur) && trim($valeur) !== '' ? trim($valeur) : $defaut;
    }
}
