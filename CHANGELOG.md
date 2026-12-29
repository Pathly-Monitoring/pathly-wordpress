# Changelog

## [0.4.0](https://github.com/Pathly-Monitoring/pathly-wordpress/compare/v0.3.0...v0.4.0) (2026-12-29)


### Features

* extension Pathly pour WordPress et WooCommerce ([7b07daf](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/7b07daf83c0ede8f7064dc4bf19109885fbec9f4))
* module WordPress 0.3.0, preuve de propriété, signal de mise à jour, désinstallation propre ([#9](https://github.com/Pathly-Monitoring/pathly-wordpress/issues/9)) ([e986b26](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/e986b267942f0acc4a21e51110f43c8a3dac7f4c))


### Bug Fixes

* l'adresse de l'extension pointe vers la page des modules ([1b4380f](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/1b4380fa6c269fc5d36c3b4e396bbaf7c2338fbb))
* le contributeur WordPress.org est le compte pathly ([b31af92](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/b31af92e8594723b08c0385d686e24951aad7edc))
* le port compte pour retrouver le Ping et le Flow d'un site ([ba0aff4](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/ba0aff4a8ab08d05a9f6ce50e87b3cf520a76e1c))
* même nom d'extension dans pathly.php et dans readme.txt ([0bfe987](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/0bfe987ced4ba38fda565c18384a558072f6d4a4))
* revue WordPress.org, traductions par translate.wordpress.org et CI stable ([#7](https://github.com/Pathly-Monitoring/pathly-wordpress/issues/7)) ([673aa64](https://github.com/Pathly-Monitoring/pathly-wordpress/commit/673aa64be158e82eff38b312b6dad023452eee55))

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
