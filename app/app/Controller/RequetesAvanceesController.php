<?php

namespace Controller;

use Service\SqlRunner;
use Studoo\EduFramework\Core\Controller\Request;
use Studoo\EduFramework\Core\View\TwigCore;

/**
 * Exercice 2 — Requêtes avancées
 * Jointures multiples, GROUP BY + HAVING, SUM sur les lignes de commande
 */
class RequetesAvanceesController
{
    public function index(Request $request): string|null
    {
        $seuil = max(0, SqlRunner::queryInt('seuil', 40));

        $requetes = [
            SqlRunner::run(
                "Trouver les auteurs dont les livres ont été empruntés plus de {$seuil} fois",
                'SELECT a.id, a.nom, a.prenom, COUNT(e.id) AS total_emprunts
FROM auteurs a
JOIN livres l   ON l.auteur_id = a.id
JOIN emprunts e ON e.livre_id  = l.id
GROUP BY a.id, a.nom, a.prenom
HAVING COUNT(e.id) > :seuil
ORDER BY total_emprunts DESC',
                ['seuil' => $seuil],
                'WHERE filtre les lignes AVANT le regroupement, HAVING filtre les groupes APRÈS le GROUP BY.'
            ),
            SqlRunner::run(
                'Calculer le chiffre d\'affaires total (montants TTC) par commande',
                'SELECT c.id, c.numero_facture, c.date_commande, c.statut,
       c.montant_ttc,
       SUM(cl.quantite * cl.prix_unitaire) AS total_lignes_ttc,
       COUNT(cl.id) AS nb_lignes
FROM commandes c
JOIN commande_lignes cl ON cl.commande_id = c.id
GROUP BY c.id, c.numero_facture, c.date_commande, c.statut, c.montant_ttc
ORDER BY total_lignes_ttc DESC',
                [],
                'Le CA d\'une commande se recalcule à partir de ses lignes : SUM(quantite * prix_unitaire). On le compare au montant_ttc stocké.'
            ),
            SqlRunner::run(
                'Chiffre d\'affaires total par utilisateur',
                'SELECT u.id, u.nom, u.prenom,
       COUNT(c.id)        AS nb_commandes,
       SUM(c.montant_ttc) AS chiffre_affaires
FROM utilisateurs u
JOIN commandes c ON c.utilisateur_id = u.id
GROUP BY u.id, u.nom, u.prenom
ORDER BY chiffre_affaires DESC',
                [],
                'montant_ttc est déjà le total d\'une commande : on agrège donc par utilisateur.'
            ),
            SqlRunner::run(
                'Variante — chiffre d\'affaires par statut de commande',
                'SELECT statut, SUM(montant_ttc) AS ca_total, COUNT(*) AS nb_commandes
FROM commandes
GROUP BY statut
ORDER BY ca_total DESC',
                [],
                'Seules les commandes livrées (ou payées) comptent réellement dans le CA.'
            ),
            SqlRunner::run(
                'Lister les catégories les plus populaires (nombre de livres par catégorie)',
                'SELECT cat.id, cat.nom, COUNT(lc.livre_id) AS nb_livres
FROM categories cat
JOIN livres_categories lc ON lc.categorie_id = cat.id
GROUP BY cat.id, cat.nom
ORDER BY nb_livres DESC',
                [],
                'Passer par la table d\'association livres_categories (relation many-to-many).'
            ),
        ];

        return TwigCore::getEnvironment()->render('requetes/avancees.html.twig', [
            'titre'    => '2. Requêtes avancées',
            'actif'    => 'requetes_avancees',
            'seuil'    => $seuil,
            'requetes' => $requetes,
        ]);
    }
}
