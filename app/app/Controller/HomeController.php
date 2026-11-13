<?php

namespace Controller;

use Service\SqlRunner;
use Studoo\EduFramework\Core\Controller\Request;
use Studoo\EduFramework\Core\View\TwigCore;

/**
 * Page d'accueil : sommaire des notions + vérification des volumes de la base.
 */
class HomeController
{
    public function index(Request $request): string|null
    {
        $volumes = SqlRunner::run(
            'Vérifier l\'importation de la base',
            "SELECT 'auteurs' AS table_name, COUNT(*) AS nb FROM auteurs
UNION ALL SELECT 'livres', COUNT(*) FROM livres
UNION ALL SELECT 'utilisateurs', COUNT(*) FROM utilisateurs
UNION ALL SELECT 'emprunts', COUNT(*) FROM emprunts
UNION ALL SELECT 'commandes', COUNT(*) FROM commandes
UNION ALL SELECT 'categories', COUNT(*) FROM categories
UNION ALL SELECT 'livres_categories', COUNT(*) FROM livres_categories",
            [],
            'Résultat attendu : 1000, 10000, 4000, 20000, 4000, 40, 30000 (avant nettoyage des doublons).'
        );

        return TwigCore::getEnvironment()->render('home/index.html.twig', [
            'titre'   => 'TP SQL — Bibliothèque',
            'volumes' => $volumes,
        ]);
    }
}
