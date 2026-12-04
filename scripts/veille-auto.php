<?php
/**
 * veille-auto.php — Fonctions de la veille technologique AUTOMATIQUE (flux RSS).
 * Utilisées par scripts/mettre-a-jour-veille.php.
 *
 * PRINCIPE
 * Un flux RSS est un fichier XML publié par un site d'actualité, qui contient ses
 * derniers articles (titre, lien, date, résumé). Il est gratuit et public.
 *
 *   1. PHP télécharge les flux RSS des sources choisies (dans data/veille.json).
 *   2. Il garde seulement les articles qui parlent du thème (mots-clés : IA, ChatGPT...).
 *   3. Il trie par date, garde les plus récents, et les enregistre dans un fichier "cache".
 *   4. Pendant les heures suivantes, la page lit le cache (rapide, pas d'appel internet).
 *   5. Quand le cache est trop vieux, on recommence : la veille se met à jour toute seule.
 *
 * Aucune intelligence artificielle ni service payant : seulement PHP et du XML.
 */

/**
 * Renvoie les derniers articles de veille (depuis le cache ou en lisant les flux).
 *
 * @param array  $flux        [['nom' => 'Le Monde Informatique', 'url' => 'https://.../rss.xml'], ...]
 * @param array  $motsCles    ['IA', 'intelligence artificielle', 'ChatGPT', ...]
 * @param string $fichierCache Chemin du fichier JSON où l'on garde les résultats
 * @param int    $dureeCache  Durée de validité du cache, en secondes (ex : 6 heures)
 * @param int    $maximum     Nombre d'articles à afficher
 */
function veilleAutomatique(array $flux, array $motsCles, string $fichierCache, int $dureeCache = 21600, int $maximum = 6): array
{
    // ---- 1. Le cache est-il encore récent ? ----
    $cache = is_file($fichierCache) ? json_decode((string) file_get_contents($fichierCache), true) : null;

    if (is_array($cache) && isset($cache['date'], $cache['articles']) && time() - $cache['date'] < $dureeCache) {
        return $cache['articles'];   // oui : on l'utilise directement
    }

    // ---- 2. Sinon, on lit tous les flux ----
    $articles = [];
    foreach ($flux as $source) {
        foreach (lireFluxRss($source['url'], $source['nom']) as $article) {
            if (parleDuTheme($article, $motsCles)) {
                $articles[$article['lien']] ??= $article;   // la clé = le lien : un article déjà vu n'est pas ajouté deux fois
            }
        }
    }

    // Aucun article récupéré (pas d'internet, sites en panne...) : on garde les anciens articles
    // et on ne réessaie que dans 30 minutes (sinon chaque visite attendrait les flux pour rien)
    if (!$articles) {
        $anciens = is_array($cache['articles'] ?? null) ? $cache['articles'] : [];
        $dateFactice = time() - $dureeCache + 1800;   // le cache "expirera" dans 30 min
        @file_put_contents($fichierCache, json_encode(['date' => $dateFactice, 'articles' => $anciens], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $anciens;
    }

    // ---- 3. Tri du plus récent au plus ancien, puis on garde les X premiers ----
    $articles = array_values($articles);
    usort($articles, fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);
    $articles = array_slice($articles, 0, $maximum);

    // ---- 4. Enregistrement dans le cache ----
    // LOCK_EX : empêche deux visiteurs d'écrire le fichier en même temps
    @file_put_contents($fichierCache, json_encode(['date' => time(), 'articles' => $articles], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

    return $articles;
}

/**
 * Télécharge un flux RSS (ou Atom) et le transforme en tableau d'articles.
 * En cas de problème (site injoignable, XML invalide), renvoie un tableau vide
 * sans faire planter la page.
 */
function lireFluxRss(string $url, string $nomSource): array
{
    // On limite l'attente à 5 secondes par flux, et on se présente poliment au site
    $contexte = stream_context_create([
        'http' => [
            'timeout'    => 5,
            'user_agent' => 'Mozilla/5.0 (Portfolio BTS SIO - veille RSS)',
        ],
    ]);

    $contenu = @file_get_contents($url, false, $contexte);   // @ : pas d'avertissement si échec
    if ($contenu === false || $contenu === '') {
        return [];
    }

    // libxml_use_internal_errors : un XML mal formé ne doit pas afficher d'erreurs à l'écran
    libxml_use_internal_errors(true);
    // LIBXML_NOCDATA : récupère le texte contenu dans les blocs <![CDATA[ ... ]]>
    $xml = simplexml_load_string($contenu, 'SimpleXMLElement', LIBXML_NOCDATA);
    libxml_clear_errors();

    if ($xml === false) {
        return [];
    }

    $articles = [];

    // Format RSS 2.0 : <rss><channel><item>...</item></channel></rss>
    foreach ($xml->channel->item ?? [] as $item) {
        $articles[] = creerArticle((string) $item->title, (string) $item->link, (string) $item->pubDate, (string) $item->description, $nomSource);
    }

    // Format Atom : <feed><entry>...</entry></feed> (le lien est dans l'attribut href)
    foreach ($xml->entry ?? [] as $entree) {
        $date = (string) ($entree->published ?: $entree->updated);
        $articles[] = creerArticle((string) $entree->title, (string) $entree->link['href'], $date, (string) ($entree->summary ?: $entree->content), $nomSource);
    }

    // On écarte les articles sans titre ou sans lien valide
    return array_filter($articles, fn (array $a): bool => $a['titre'] !== '' && str_starts_with($a['lien'], 'http'));
}

/**
 * Nettoie les données d'un article : retire le HTML du résumé, convertit la date.
 */
function creerArticle(string $titre, string $lien, string $date, string $resume, string $source): array
{
    $timestamp = strtotime($date) ?: time();
    // strip_tags retire les balises HTML ; html_entity_decode transforme &eacute; en é
    $resume = trim(html_entity_decode(strip_tags($resume), ENT_QUOTES, 'UTF-8'));

    return [
        'titre'     => trim(html_entity_decode($titre, ENT_QUOTES, 'UTF-8')),
        'lien'      => trim($lien),
        'source'    => $source,
        'date'      => date('Y-m-d', $timestamp),
        'timestamp' => $timestamp,
        'resume'    => mb_strimwidth($resume, 0, 180, '…'),   // résumé coupé à 180 caractères
    ];
}

/**
 * L'article parle-t-il du thème ? On cherche les mots-clés dans le titre et le résumé.
 *
 * On utilise une expression régulière avec \b (« limite de mot ») pour que "IA"
 * ne soit pas trouvé à l'intérieur de "média" ou "via". Le drapeau u gère les accents,
 * le drapeau i ignore les majuscules/minuscules.
 */
function parleDuTheme(array $article, array $motsCles): bool
{
    if (!$motsCles) {
        return true;   // pas de mots-clés : on garde tout
    }

    // preg_quote protège les caractères spéciaux des mots-clés (ex : le point de "Node.js")
    $alternatives = implode('|', array_map(fn (string $mot): string => preg_quote($mot, '/'), $motsCles));
    $motif = '/\b(' . $alternatives . ')\b/iu';

    return preg_match($motif, $article['titre'] . ' ' . $article['resume']) === 1;
}
