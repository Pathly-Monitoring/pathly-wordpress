# Changelog

## 0.3.0 (2026-12-22)

### Features

* Pathly, l'agent IA de test : nouveau nom et textes sans jargon ; grille 7, 19 et 49 € HT par mois et par scénario, essai de 14 jours.
* Preuve de propriété en 1 clic : la balise de vérification fournie par Pathly est posée dans le `<head>` du site.
* Encart du tableau de bord lisible en 2 secondes : « Tout va bien » ou « 1 problème sur votre panier », tests passés, propositions.
* Signal « J'ai mis à jour » (`POST /v1/sites/{site}/deployed`) après une mise à jour de WordPress, d'une extension ou d'un thème, un changement de thème, ou avec le bouton « Je viens de mettre à jour mon site ».
* Aucun fichier de traduction dans l'archive ni chargement de traduction, comme demandé par la relecture de WordPress.org du 06/11 : les langues passent par translate.wordpress.org.

## [0.2.0](https://github.com/Pathly-Monitoring/pathly-wordpress/compare/v0.1.0...v0.2.0) (2026-11-03)


### Features

* extension Pathly pour WordPress et WooCommerce ([25e0725](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/25e07258cb901aba39016419af0cecabec928c7b))


### Bug Fixes

* le port compte pour retrouver le Ping et le Flow d'un site ([57f7114](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/57f711494487861ed9817c3ea6059ab85c7eb14d))

## 0.1.0 (2026-11-02)

### Features

* First version: API key, Ping set up for you, Flow prepared by Pathly, replay after updates, dashboard box, status badge (shortcode and block).
