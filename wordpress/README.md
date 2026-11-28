# Sant’Innovation avec WordPress

Le choix de WordPress a été confirmé par l’utilisateur le 21 novembre 2026 pour faciliter les mises à jour partagées avec la coordination. Le thème reprend l’identité de la vitrine Astro et l’extension fournit les fiches métier. Le site de présentation GitHub reste une version distincte.

## Préparer les fichiers d’installation

Depuis la racine du dépôt, avec les dépendances npm installées, utiliser la vitrine relue dans `.local/vitrine-dist` comme référence visuelle, puis exécuter `node scripts/package-wordpress.mjs`. Sur une copie neuve, `npm run build:vitrine` construit cette référence à partir des contenus et ressources publics approuvés. La feuille de style validée se trouve dans le thème sous `assets/vitrine/vitrine.css`. Elle est recopiée telle quelle et ses ressources locales sont vérifiées pendant l’assemblage.

Le script valide les neuf fichiers de `content/approved/`, assemble les ressources autorisées et crée un nouveau dossier sous `.local/`. Il contient le thème ZIP, l’extension ZIP, le fichier d’import séparé, les instructions et un manifeste SHA-256. Le fichier d’import est téléversé depuis l’administration. Les nouvelles fiches arrivent en brouillon et un nouvel import conserve les fiches existantes.

Le contenu approuvé sert à la préparation de la migration. Après installation et import, les publications WordPress deviennent la source des informations visibles sur le nouveau site.

## Utilisation quotidienne

- **Pages** permet de modifier l’accueil, les textes de présentation et les informations générales. Le champ **Extrait** contient l’introduction courte.
- **Équipe** permet de modifier une fiche professionnelle, ses compétences, ses coordonnées et ses lieux d’exercice.
- **Lieux** centralise les adresses, les horaires et les accès. Une modification se répercute sur les fiches liées.
- **Coordonnées MSP** contient les contacts communs et le lien Doctolib. Les coordonnées deviennent affichables après confirmation de leur vérification.
- **Aperçu**, **Publier/Mettre à jour** et **Révisions** sont les fonctions natives de WordPress. La publication met directement à jour les pages du nouveau site.
- **Audience** permet à la coordination de consulter les pages vues avec accord, par jour. L’administrateur active la mesure après ouverture. Le site conserve les compteurs pendant 90 jours. Le choix du visiteur est valable 180 jours et se modifie en pied de page.

Un compte **Éditeur** suffit à la coordination. L’administrateur crée les comptes nominatifs et assure les réglages techniques, les sauvegardes et les mises à jour. Les photographies et leurs descriptions se gèrent dans la médiathèque native.

## Vérification locale

`tests/wordpress/recette.php` utilise des professionnels, lieux et comptes fictifs. La recette a été exécutée dans WordPress Playground avec WordPress 7.0.2 et PHP 8.3. Monter l’extension dans `/wordpress/wp-content/plugins/santinnovation-contenus`, le thème assemblé dans `/wordpress/wp-content/themes/santinnovation`, et une copie du dossier de recette dans `/qa`. Une étape Blueprint `runPHP` charge `/qa/recette.php`, puis une seconde charge `/qa/audience.php`. Les preuves sont écrites dans `/qa/resultats.json` et `/qa/audience-resultats.json`.

La recette couvre l’import renouvelable, la conservation des modifications, les relations avec les lieux, les droits de la coordination, la publication, la restauration des champs métier et la protection des brouillons. L’affichage, les filtres, la carte, les liens et la navigation mobile se contrôlent ensuite dans le navigateur.

## Installation et retour arrière

Suivre `INSTALLATION.txt` dans la livraison. L’hébergement et la messagerie deviennent configurables après activation du service OVH. Une préparation privée permet de relire le rendu et les textes réglementaires avant la bascule du domaine. Conserver la racine Web précédente et une sauvegarde de la base et des fichiers pour le retour arrière présenté avant cette bascule.
