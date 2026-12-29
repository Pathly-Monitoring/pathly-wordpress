# Routes de l'API Pathly utilisées par la V7 (lot L12)

Ces trois routes sont appelées avec la clé de l'administrateur, uniquement vers `https://api.pathlyhq.com`.
Elles sont présentes dans le code de l'étiquette v0.7.2.5 de l'API et identiques dans la 0.7.3 (relu le 29/12/2026, sans appel à la production).
Une réponse 404 n'est plus cachée : l'administrateur lit une phrase claire (adresse inconnue de Pathly, clé limitée à un Espace pour les propositions).
Une route simulée côté extension se trouve dans `tests/integration/pathly-api-mock.php` : elle ne répond que sur les vraies adresses.

| Route | Portée de la clé | Réponse utile | Appelée quand |
|---|---|---|---|
| `GET /v1/sites/{site}/ownership-proof` | `org:read` | `{ "site", "verified", "metaTag": "<meta name=\"pathly-verification\" content=\"JETON\">", "metaValue": "JETON" }` (le jeton fait 16 à 128 caractères A-Z a-z 0-9 - _) | l'administrateur enregistre sa clé |
| `POST /v1/sites/{site}/deployed` | `runs:trigger` | 200 ou 202, corps libre ; corps envoyé `{ "url", "source": "wordpress", "reason": "update_plugin\|update_theme\|update_core\|switch_theme\|manual" }` | 2 minutes après une mise à jour ou un changement de thème, ou au clic sur « Je viens de mettre à jour mon site » |
| `GET /v1/sites/{site}/proposals` | `scenarios:read`, clé de toute l'organisation (404 pour une clé limitée à un Espace) | `{ "site", "coverage", "journeys", "proposals", "items": [ ... ] }` | à l'ouverture du tableau de bord (au plus toutes les 5 minutes) |

`{site}` est le nom de domaine du site (sans `https://`), encodé.
La balise posée : `<meta name="pathly-verification" content="JETON">` dans `wp_head` (priorité 1), seulement si le site est connecté.
Un nom ou un jeton hors du format est ignoré : aucune balise n'est posée, et la raison est affichée dans l'écran du module.
