# Déploiement en production sur Azure

Un seul environnement : la production, sur **Azure Container Apps**, dans l'environnement partagé des
applications web de la DTSI. Le projet arrive prêt : `deployment/prod.yaml`, `bin/render-deployment`,
`bin/wait_for_revision.sh`, `bin/release` et les jobs « Image prod » et « Déploiement prod » de
`.github/workflows/ci.yaml`. Il ne reste qu'à créer les ressources Azure de l'application, une fois.

**Aucun identifiant Azure dans le dépôt.** Le nom des ressources partagées (abonnement, groupe de
ressources, environnement, registre, identité de tirage) vient des variables GitHub ci-dessous ;
les valeurs sont connues de la DTSI. `bin/render-deployment` refuse de déployer s'il en manque une.

## Ce qui change par rapport au développement

- **Une instance.** Tout ce que l'application écrit sur son disque (cache, fichiers) est perdu à chaque
  mise en production : ce qui doit durer va en base.
- **MySQL géré**, en TLS (`DATABASE_SSL_CA`, `src/Doctrine/MysqlTlsMiddleware.php`). Au démarrage, le
  conteneur attend la base et joue les migrations (`frankenphp/docker-entrypoint.sh`).
- **Données réelles** (fichiers Excel, CSV, JSON) : jamais dans Git ni dans l'image (`data/` est exclu
  par `.gitignore` et `.dockerignore`) ; elles s'importent en base.

## Variables GitHub

Partagées par toutes les applications, à définir **au niveau de l'organisation** (une fois, par la DTSI) :

| Variable                  | Contenu                                          |
| ------------------------- | ------------------------------------------------ |
| `AZURE_TENANT_ID`         | Annuaire Entra ID d'Audencia                     |
| `AZURE_SUBSCRIPTION_ID`   | Abonnement de production                         |
| `AZURE_RESOURCE_GROUP`    | Groupe de ressources des applications web        |
| `AZURE_CONTAINERAPPS_ENV` | Environnement Container Apps partagé             |
| `AZURE_PULL_IDENTITY`     | Identité managée qui tire les images du registre |
| `ACR_REGISTRY`            | Registre d'images (`<nom>.azurecr.io`)           |

Propres à l'application, dans l'environnement GitHub `prod` du dépôt (déployable depuis les tags
datés seulement) :

| Nom               | Type     | Contenu                                                               |
| ----------------- | -------- | --------------------------------------------------------------------- |
| `AZURE_CLIENT_ID` | variable | Identité de déploiement de l'application (étape 4)                    |
| `PUBLIC_HOST`     | variable | Nom public, par exemple `mon-app.audencia.com`                        |
| `ACR_TOKEN`       | secret   | Jeton du registre limité au dépôt d'images de l'application (étape 4) |

## Première installation

Avec la CLI Azure connectée (`az login`), dans l'abonnement de production. `APP` est le nom du
projet (celui passé à `bin/init-project`), sans tiret de préférence pour la base.

### 1. Base de données

Une base et un compte dédiés sur le serveur MySQL partagé (accès réservé au réseau de la DTSI).
Le compte n'a de droits que sur sa base ; son mot de passe ne sort pas des secrets Azure (étape 3).

### 2. Container App

Créée avec une image provisoire (`mcr.microsoft.com/k8se/quickstart:latest`, port 80), une instance,
entrée externe, identité de tirage et registre de l'environnement. Son adresse provisoire est
`<APP>-prod.<domaine de l'environnement>`, connue avant même la création.

### 3. Secrets

`app-secret`, `database-url` (MySQL, `serverVersion` du serveur géré), `azure-client-id` et
`azure-client-secret` (application Entra ID, voir [sso-microsoft.md](sso-microsoft.md)). Azure refuse un
secret vide : poser les secrets Entra dès qu'ils existent, et **aucun tag avant**.

### 4. Déploiement continu

- Identité managée de déploiement, fédérée avec l'environnement GitHub `prod` du dépôt. Le sujet
  présenté par GitHub contient le nom **et le numéro** de l'organisation et du dépôt :
  `gh api repos/<org>/<dépôt>/actions/oidc/customization/sub` le donne. Rôles : Contributor sur la
  Container App, Managed Identity Operator sur l'identité de tirage.
- Jeton du registre `github-<APP>` avec une carte de droits : écriture sur le dépôt d'images `<APP>`,
  lecture sur `azure-cli-python` (image du job de déploiement).

### 5. Nom public

CNAME vers l'adresse provisoire et enregistrement TXT `asuid.<nom>` (identifiant de vérification de
domaine de la Container App), puis `az containerapp hostname add` et `hostname bind` avec un
certificat géré. Déclarer ensuite le domaine dans `deployment/prod.yaml` (`customDomains`).

### 6. Première mise en production

```bash
make release
```

Pose le tag daté du jour sur `origin/main` : l'image est construite et poussée pendant les contrôles,
puis la Container App bascule une fois les contrôles verts.

## Exploitation

| Besoin             | Commande                                                                         |
| ------------------ | -------------------------------------------------------------------------------- |
| Journaux           | `az containerapp logs show -g <groupe> -n <APP>-prod --container php --tail 100` |
| Révisions          | `az containerapp revision list -g <groupe> -n <APP>-prod -o table`               |
| Revenir en arrière | Actions → CI → Run workflow sur un ancien tag                                    |
| Changer un secret  | `az containerapp secret set …` puis redéployer                                   |
