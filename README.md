# Portfolio BTS SIO SLAM — Nelisi Tavares Andrelino Ture

Site statique (HTML, CSS, JavaScript) publié avec **GitHub Pages**.
La section Veille se met à jour **automatiquement** grâce à **GitHub Actions**.

## Contenu du dossier

```
portfolio/
├── index.html                    ← le site (une seule page)
├── CV-Nelisi-Tavares-Andrelino.pdf   ← À AJOUTER : ton CV
├── tableau-de-synthese-E5.xlsx   ← À AJOUTER : tableau de synthèse officiel E5
├── fiche-E6-realisation-1.pdf    ← À AJOUTER : fiche descriptive E6 n°1
├── fiche-E6-realisation-2.pdf    ← À AJOUTER : fiche descriptive E6 n°2
├── images/                       ← tes captures d'écran
├── data/
│   ├── veille-config.json        ← sources RSS et mots-clés de la veille
│   └── veille.json               ← articles (mis à jour automatiquement, ne pas modifier)
├── scripts/
│   ├── veille-auto.php           ← fonctions : lire un flux RSS, filtrer par mots-clés
│   └── mettre-a-jour-veille.php  ← script lancé par GitHub Actions
└── .github/workflows/veille.yml  ← la tâche automatique (2 fois par jour)
```

## Mettre le portfolio en ligne (gratuit)

1. Sur GitHub, crée un dépôt **public** nommé exactement : `Sidney1030.github.io`
2. Envoie le contenu du dossier `portfolio/` dans ce dépôt (bouton **Add file → Upload files**,
   ou avec Git : voir plus bas). Le dossier `.github` doit être envoyé aussi.
3. Dans le dépôt : **Settings → Pages** → Source : *Deploy from a branch* → Branch : `main`, dossier `/ (root)` → **Save**.
4. Après 1 à 2 minutes, ton site est en ligne : **https://sidney1030.github.io**

Avec Git (dans le dossier `portfolio`) :
```
git init
git add .
git commit -m "Portfolio BTS SIO"
git branch -M main
git remote add origin https://github.com/Sidney1030/Sidney1030.github.io.git
git push -u origin main
```

## Veille automatique

- Onglet **Actions** du dépôt → *Veille automatique* → **Run workflow** pour la lancer tout de suite.
- Ensuite elle tourne seule à 5h et 17h (UTC). Aucune IA, aucun abonnement : les serveurs de GitHub
  lisent les flux RSS gratuits et mettent à jour `data/veille.json`.
- Changer de thème ou de sources : modifier `data/veille-config.json`.

## Tester sur ton PC

Ouvre le site via XAMPP (http://localhost/projet-portfolio/portfolio/) et non en double-cliquant,
sinon la liste des articles ne peut pas se charger.
Pour mettre à jour la veille à la main : `php scripts/mettre-a-jour-veille.php`
