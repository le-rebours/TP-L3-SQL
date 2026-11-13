<?php

namespace Controller;

use Service\SqlRunner;
use Studoo\EduFramework\Core\Controller\Request;
use Studoo\EduFramework\Core\View\TwigCore;

/**
 * Exercice 1 — Requêtes simples
 * SELECT / WHERE / ORDER BY / LIMIT / COUNT + GROUP BY
 */
class RequetesSimplesController
{
    public function index(Request $request): string|null
    {
        $auteurs  = SqlRunner::fetchAll('SELECT id, nom, prenom FROM auteurs ORDER BY nom, prenom');
        $auteurId = SqlRunner::queryInt('auteur_id', (int) ($auteurs[0]['id'] ?? 1));

        $requetes = [
            SqlRunner::run(
                'Lister tous les livres écrits par un auteur spécifique',
                "SELECT l.titre, l.annee_publication, l.isbn,
       CONCAT(a.prenom, ' ', a.nom) AS auteur
FROM livres l
JOIN auteurs a ON l.auteur_id = a.id
WHERE a.id = :auteur_id
ORDER BY l.annee_publication",
                ['auteur_id' => $auteurId],
                'Jointure livres → auteurs pour afficher le nom, filtre avec WHERE, tri avec ORDER BY. '
                . 'On filtre sur l\'id : la base contient des auteurs homonymes, un filtre sur le nom les mélangerait.'
            ),
            SqlRunner::run(
                'Trouver les 10 livres les plus empruntés',
                'SELECT l.id, l.titre, COUNT(e.id) AS nb_emprunts
FROM emprunts e
JOIN livres l ON l.id = e.livre_id
GROUP BY l.id, l.titre
ORDER BY nb_emprunts DESC
LIMIT 10',
                [],
                'Compter les emprunts par livre (GROUP BY), trier par ordre décroissant puis garder les 10 premiers (LIMIT).'
            ),
            SqlRunner::run(
                'Calculer le nombre total d\'emprunts par utilisateur',
                'SELECT u.id, u.nom, u.prenom, COUNT(e.id) AS total_emprunts
FROM utilisateurs u
LEFT JOIN emprunts e ON e.utilisateur_id = u.id
GROUP BY u.id, u.nom, u.prenom
ORDER BY total_emprunts DESC',
                [],
                'LEFT JOIN pour garder aussi les utilisateurs sans emprunt (COUNT(e.id) vaut alors 0).'
            ),
        ];

        return TwigCore::getEnvironment()->render('requetes/simples.html.twig', [
            'titre'    => '1. Requêtes simples',
            'actif'    => 'requetes_simples',
            'auteurs'  => $auteurs,
            'auteurId' => $auteurId,
            'requetes' => $requetes,
        ]);
    }
}
