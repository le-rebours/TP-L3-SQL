<?php

namespace Controller;

use Service\SqlRunner;
use Studoo\EduFramework\Core\Controller\Request;
use Studoo\EduFramework\Core\View\TwigCore;

/**
 * Exercice 3 — Jointures et sous-requêtes
 * Chaque consigne est résolue de deux façons : avec une jointure et avec une sous-requête.
 */
class JointuresController
{
    public function index(Request $request): string|null
    {
        $categories  = SqlRunner::fetchAll('SELECT id, nom FROM categories ORDER BY nom');
        $categorieId = SqlRunner::queryInt('categorie_id', (int) ($categories[0]['id'] ?? 1));

        $requetes = [
            SqlRunner::run(
                'Lister les livres qui n\'ont jamais été empruntés — LEFT JOIN … IS NULL',
                'SELECT l.id, l.titre, l.genre, l.annee_publication
FROM livres l
LEFT JOIN emprunts e ON e.livre_id = l.id
WHERE e.id IS NULL
ORDER BY l.titre',
                [],
                'Le LEFT JOIN garde tous les livres ; ceux sans emprunt ont des colonnes e.* à NULL.'
            ),
            SqlRunner::run(
                'Lister les livres qui n\'ont jamais été empruntés — NOT EXISTS (sous-requête)',
                'SELECT l.id, l.titre, l.genre, l.annee_publication
FROM livres l
WHERE NOT EXISTS (
    SELECT 1 FROM emprunts e WHERE e.livre_id = l.id
)
ORDER BY l.titre',
                [],
                'Sous-requête corrélée : pour chaque livre, on vérifie qu\'aucun emprunt ne le référence (souvent le plus performant).'
            ),
            SqlRunner::run(
                'Lister les livres qui n\'ont jamais été empruntés — NOT IN',
                'SELECT id, titre, genre, annee_publication
FROM livres
WHERE id NOT IN (SELECT livre_id FROM emprunts WHERE livre_id IS NOT NULL)
ORDER BY titre',
                [],
                'Attention aux NULL : si la sous-requête renvoie un seul NULL, NOT IN ne renvoie plus rien. On les exclut explicitement.'
            ),
            SqlRunner::run(
                'Utilisateurs ayant emprunté des livres d\'une catégorie — jointures',
                'SELECT DISTINCT u.id, u.nom, u.prenom
FROM utilisateurs u
JOIN emprunts e          ON e.utilisateur_id = u.id
JOIN livres l            ON l.id = e.livre_id
JOIN livres_categories lc ON lc.livre_id = l.id
JOIN categories c        ON c.id = lc.categorie_id
WHERE c.id = :categorie_id
ORDER BY u.nom',
                ['categorie_id' => $categorieId],
                'Chaîne de jointures utilisateurs → emprunts → livres → livres_categories → categories ; DISTINCT supprime les répétitions.'
            ),
            SqlRunner::run(
                'Utilisateurs ayant emprunté des livres d\'une catégorie — sous-requêtes IN',
                'SELECT u.id, u.nom, u.prenom
FROM utilisateurs u
WHERE u.id IN (
    SELECT e.utilisateur_id
    FROM emprunts e
    WHERE e.livre_id IN (
        SELECT lc.livre_id FROM livres_categories lc WHERE lc.categorie_id = :categorie_id
    )
)
ORDER BY u.nom',
                ['categorie_id' => $categorieId],
                'Variante en sous-requêtes imbriquées : pas besoin de DISTINCT car chaque utilisateur n\'est lu qu\'une fois.'
            ),
        ];

        return TwigCore::getEnvironment()->render('requetes/jointures.html.twig', [
            'titre'       => '3. Jointures et sous-requêtes',
            'actif'       => 'jointures',
            'categories'  => $categories,
            'categorieId' => $categorieId,
            'requetes'    => $requetes,
        ]);
    }
}
