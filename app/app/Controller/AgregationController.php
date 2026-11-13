<?php

namespace Controller;

use Service\SqlRunner;
use Studoo\EduFramework\Core\Controller\Request;
use Studoo\EduFramework\Core\View\TwigCore;

/**
 * Exercice 4 — Fonctions d'agrégation
 * AVG, SUM, COUNT, MIN, MAX
 */
class AgregationController
{
    public function index(Request $request): string|null
    {
        $requetes = [
            SqlRunner::run(
                'Calculer la note moyenne des livres (globale)',
                'SELECT AVG(note) AS note_moyenne, MIN(note) AS note_min, MAX(note) AS note_max, COUNT(note) AS nb_notes
FROM emprunts
WHERE note IS NOT NULL',
                [],
                'Note moyenne globale des emprunts notés. AVG et COUNT(colonne) ignorent de toute façon les NULL.'
            ),
            SqlRunner::run(
                'Calculer la note moyenne par livre (au moins 3 notes)',
                'SELECT l.titre, AVG(e.note) AS note_moyenne, COUNT(e.note) AS nb_notes
FROM livres l
JOIN emprunts e ON e.livre_id = l.id
GROUP BY l.id, l.titre
HAVING COUNT(e.note) >= 3   -- fiabiliser : au moins 3 notes
ORDER BY note_moyenne DESC',
                [],
                'Moyenne par groupe ; HAVING écarte les livres trop peu notés pour être significatifs.'
            ),
            SqlRunner::run(
                'Trouver le montant total des commandes par utilisateur',
                'SELECT u.id, u.nom, u.prenom,
       COUNT(c.id)        AS nb_commandes,
       SUM(c.montant_ttc) AS montant_total
FROM utilisateurs u
LEFT JOIN commandes c ON c.utilisateur_id = u.id
GROUP BY u.id, u.nom, u.prenom
ORDER BY montant_total DESC',
                [],
                'LEFT JOIN : les utilisateurs sans commande apparaissent avec nb_commandes = 0 et montant_total = NULL.'
            ),
        ];

        return TwigCore::getEnvironment()->render('requetes/agregation.html.twig', [
            'titre'    => '4. Fonctions d\'agrégation',
            'actif'    => 'agregation',
            'requetes' => $requetes,
        ]);
    }
}
