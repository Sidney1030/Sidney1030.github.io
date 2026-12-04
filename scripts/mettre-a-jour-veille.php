<?php
/**
 * mettre-a-jour-veille.php — Met à jour data/veille.json avec les derniers articles.
 *
 * Ce script est lancé AUTOMATIQUEMENT par GitHub Actions 2 fois par jour
 * (voir .github/workflows/veille.yml). On peut aussi le lancer à la main :
 *     php scripts/mettre-a-jour-veille.php
 *
 * Il réutilise les fonctions de veille-auto.php :
 *   lireFluxRss()  → télécharge et lit un flux RSS / Atom
 *   parleDuTheme() → garde les articles qui contiennent un mot-clé
 *
 * La page index.html lit ensuite data/veille.json et affiche les articles.
 */

require __DIR__ . '/veille-auto.php';

$dossierData = __DIR__ . '/../data';
$config = json_decode((string) file_get_contents($dossierData . '/veille-config.json'), true);

if (!is_array($config)) {
    fwrite(STDERR, "Erreur : data/veille-config.json est illisible.\n");
    exit(1);
}

// 1. On lit tous les flux et on garde les articles qui parlent du thème
$articles = [];
foreach ($config['flux'] as $source) {
    $trouves = lireFluxRss($source['url'], $source['nom']);
    echo $source['nom'] . ' : ' . count($trouves) . " articles lus\n";

    foreach ($trouves as $article) {
        if (parleDuTheme($article, $config['mots_cles'])) {
            $articles[$article['lien']] ??= $article;   // pas de doublon
        }
    }
}

// 2. Si rien n'a été trouvé (sites en panne...), on garde l'ancien fichier tel quel
if (!$articles) {
    echo "Aucun article trouvé : data/veille.json n'est pas modifié.\n";
    exit(0);
}

// 3. Tri du plus récent au plus ancien, on garde les X premiers
$articles = array_values($articles);
usort($articles, fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);
$articles = array_slice($articles, 0, (int) ($config['nombre_articles'] ?? 6));

// 4. Écriture du fichier lu par la page
file_put_contents(
    $dossierData . '/veille.json',
    json_encode(['date' => time(), 'articles' => $articles], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
);

echo count($articles) . " articles enregistrés dans data/veille.json\n";
