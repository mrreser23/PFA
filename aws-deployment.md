# Déploiement AWS — Guide Complet

## Table des matières
1. [Prérequis](#prérequis)
2. [Pousser l'image sur ECR](#1-pousser-limage-sur-ecr)
3. [Configuration RDS PostgreSQL](#2-configuration-rds-postgresql)
4. [Déploiement ECS Fargate](#3-déploiement-ecs-fargate)
5. [Variables d'environnement](#4-variables-denvironnement)
6. [Security Groups](#5-security-groups)
7. [Alternative : Elastic Beanstalk](#6-alternative--elastic-beanstalk)

---

## Prérequis

- AWS CLI v2 configuré (`aws configure`)
- Docker installé et fonctionnel
- Un compte AWS avec les permissions IAM nécessaires (ECR, ECS, RDS, VPC)

---

## 1. Pousser l'image sur ECR

### Créer le repository ECR

```bash
aws ecr create-repository \
  --repository-name laravel-keycloak-app \
  --region eu-west-3 \
  --image-scanning-configuration scanOnPush=true
```

### Authentification Docker → ECR

```bash
aws ecr get-login-password --region eu-west-3 | \
  docker login --username AWS --password-stdin \
  <ACCOUNT_ID>.dkr.ecr.eu-west-3.amazonaws.com
```

### Build et push de l'image

```bash
# Build de l'image de production
docker build -t laravel-keycloak-app:latest .

# Tag pour ECR
docker tag laravel-keycloak-app:latest \
  <ACCOUNT_ID>.dkr.ecr.eu-west-3.amazonaws.com/laravel-keycloak-app:latest

# Push vers ECR
docker push \
  <ACCOUNT_ID>.dkr.ecr.eu-west-3.amazonaws.com/laravel-keycloak-app:latest
```

> **Astuce** : Utiliser des tags versionnés (`v1.0.0`) en plus de `latest` pour le rollback.

---

## 2. Configuration RDS PostgreSQL

### Créer l'instance RDS

```bash
aws rds create-db-instance \
  --db-instance-identifier laravel-db \
  --db-instance-class db.t3.micro \
  --engine postgres \
  --engine-version 15 \
  --master-username laravel \
  --master-user-password <MOT_DE_PASSE_FORT> \
  --allocated-storage 20 \
  --storage-type gp3 \
  --vpc-security-group-ids sg-xxxxxxxx \
  --db-name laravel \
  --backup-retention-period 7 \
  --multi-az false \
  --publicly-accessible false \
  --region eu-west-3
```

### Points importants
- **Multi-AZ** : Activer en production pour la haute disponibilité
- **Backup** : Configurer des snapshots automatiques
- **Encryption** : Activer le chiffrement au repos (par défaut avec AWS KMS)
- L'instance RDS doit être dans le **même VPC** que les tâches ECS

---

## 3. Déploiement ECS Fargate

### Créer le Cluster ECS

```bash
aws ecs create-cluster \
  --cluster-name laravel-cluster \
  --capacity-providers FARGATE \
  --region eu-west-3
```

### Task Definition

Créer un fichier `ecs-task-definition.json` :

```json
{
  "family": "laravel-keycloak",
  "networkMode": "awsvpc",
  "requiresCompatibilities": ["FARGATE"],
  "cpu": "512",
  "memory": "1024",
  "executionRoleArn": "arn:aws:iam::<ACCOUNT_ID>:role/ecsTaskExecutionRole",
  "containerDefinitions": [
    {
      "name": "laravel-app",
      "image": "<ACCOUNT_ID>.dkr.ecr.eu-west-3.amazonaws.com/laravel-keycloak-app:latest",
      "portMappings": [
        {
          "containerPort": 80,
          "protocol": "tcp"
        }
      ],
      "essential": true,
      "healthCheck": {
        "command": ["CMD-SHELL", "curl -f http://localhost/health || exit 1"],
        "interval": 30,
        "timeout": 5,
        "retries": 3,
        "startPeriod": 60
      },
      "logConfiguration": {
        "logDriver": "awslogs",
        "options": {
          "awslogs-group": "/ecs/laravel-keycloak",
          "awslogs-region": "eu-west-3",
          "awslogs-stream-prefix": "ecs"
        }
      },
      "environment": [
        {"name": "APP_ENV", "value": "production"},
        {"name": "APP_DEBUG", "value": "false"},
        {"name": "LOG_CHANNEL", "value": "stderr"},
        {"name": "DB_CONNECTION", "value": "pgsql"},
        {"name": "SESSION_DRIVER", "value": "database"}
      ],
      "secrets": [
        {
          "name": "APP_KEY",
          "valueFrom": "arn:aws:secretsmanager:eu-west-3:<ACCOUNT_ID>:secret:laravel/app-key"
        },
        {
          "name": "DB_HOST",
          "valueFrom": "arn:aws:secretsmanager:eu-west-3:<ACCOUNT_ID>:secret:laravel/db-host"
        },
        {
          "name": "DB_PASSWORD",
          "valueFrom": "arn:aws:secretsmanager:eu-west-3:<ACCOUNT_ID>:secret:laravel/db-password"
        },
        {
          "name": "KEYCLOAK_CLIENT_SECRET",
          "valueFrom": "arn:aws:secretsmanager:eu-west-3:<ACCOUNT_ID>:secret:laravel/keycloak-secret"
        }
      ]
    }
  ]
}
```

### Enregistrer la Task Definition

```bash
aws ecs register-task-definition \
  --cli-input-json file://ecs-task-definition.json
```

### Créer le Service ECS

```bash
aws ecs create-service \
  --cluster laravel-cluster \
  --service-name laravel-service \
  --task-definition laravel-keycloak \
  --desired-count 2 \
  --launch-type FARGATE \
  --network-configuration "awsvpcConfiguration={subnets=[subnet-xxx,subnet-yyy],securityGroups=[sg-zzz],assignPublicIp=ENABLED}" \
  --load-balancers "targetGroupArn=arn:aws:elasticloadbalancing:...,containerName=laravel-app,containerPort=80"
```

---

## 4. Variables d'environnement

### Variables à configurer (ECS Task Definition ou Secrets Manager)

| Variable | Valeur | Sensible |
|---|---|---|
| `APP_NAME` | `"Keycloak Laravel App"` | Non |
| `APP_ENV` | `production` | Non |
| `APP_KEY` | `base64:...` | **Oui** → Secrets Manager |
| `APP_DEBUG` | `false` | Non |
| `APP_URL` | `https://votre-domaine.com` | Non |
| `DB_CONNECTION` | `pgsql` | Non |
| `DB_HOST` | endpoint RDS | **Oui** → Secrets Manager |
| `DB_PORT` | `5432` | Non |
| `DB_DATABASE` | `laravel` | Non |
| `DB_USERNAME` | `laravel` | **Oui** → Secrets Manager |
| `DB_PASSWORD` | `****` | **Oui** → Secrets Manager |
| `KEYCLOAK_BASE_URL` | `https://keycloak.votre-domaine.com` | Non |
| `KEYCLOAK_REALM` | `laravel-app` | Non |
| `KEYCLOAK_CLIENT_ID` | `laravel-client` | Non |
| `KEYCLOAK_CLIENT_SECRET` | `****` | **Oui** → Secrets Manager |
| `KEYCLOAK_REDIRECT_URI` | `https://votre-domaine.com/auth/callback` | Non |
| `SESSION_DRIVER` | `database` | Non |
| `LOG_CHANNEL` | `stderr` | Non |

### Stocker les secrets dans AWS Secrets Manager

```bash
aws secretsmanager create-secret \
  --name laravel/app-key \
  --secret-string "base64:VOTRE_CLE_APP"

aws secretsmanager create-secret \
  --name laravel/db-password \
  --secret-string "VOTRE_MOT_DE_PASSE_DB"

aws secretsmanager create-secret \
  --name laravel/keycloak-secret \
  --secret-string "VOTRE_CLIENT_SECRET"
```

---

## 5. Security Groups

### SG — Application Load Balancer (`sg-alb`)

| Type | Port | Source | Description |
|---|---|---|---|
| Inbound | 80 | `0.0.0.0/0` | HTTP (redirect vers HTTPS) |
| Inbound | 443 | `0.0.0.0/0` | HTTPS |
| Outbound | Tout | `0.0.0.0/0` | Tout le trafic sortant |

### SG — ECS Tasks (`sg-ecs`)

| Type | Port | Source | Description |
|---|---|---|---|
| Inbound | 80 | `sg-alb` | Trafic depuis l'ALB uniquement |
| Outbound | 5432 | `sg-rds` | Vers PostgreSQL |
| Outbound | 443 | `0.0.0.0/0` | Vers Keycloak / Internet |

### SG — RDS PostgreSQL (`sg-rds`)

| Type | Port | Source | Description |
|---|---|---|---|
| Inbound | 5432 | `sg-ecs` | Depuis les tâches ECS uniquement |
| Outbound | Aucun | — | Pas de trafic sortant nécessaire |

---

## 6. Alternative : Elastic Beanstalk

Si vous préférez Elastic Beanstalk :

### Déployer avec Docker

```bash
# Initialiser EB
eb init laravel-keycloak-app \
  --platform "Docker running on 64bit Amazon Linux 2023" \
  --region eu-west-3

# Créer l'environnement
eb create production \
  --instance_type t3.small \
  --database.engine postgres \
  --database.instance db.t3.micro \
  --envvars APP_ENV=production,APP_DEBUG=false,LOG_CHANNEL=stderr

# Configurer les variables d'environnement
eb setenv \
  APP_KEY="base64:..." \
  DB_CONNECTION=pgsql \
  KEYCLOAK_BASE_URL="https://keycloak.exemple.com" \
  KEYCLOAK_REALM="laravel-app" \
  KEYCLOAK_CLIENT_ID="laravel-client" \
  KEYCLOAK_CLIENT_SECRET="votre-secret"

# Déployer
eb deploy
```

### Configuration Elastic Beanstalk

Créer `.ebextensions/01-env.config` :

```yaml
option_settings:
  aws:elasticbeanstalk:application:environment:
    APP_ENV: production
    APP_DEBUG: false
    LOG_CHANNEL: stderr
    SESSION_DRIVER: database
    DB_CONNECTION: pgsql
```

---

## Checklist de déploiement

- [ ] Image Docker buildée et poussée sur ECR
- [ ] Instance RDS PostgreSQL créée et accessible
- [ ] Secrets stockés dans Secrets Manager
- [ ] Security Groups configurés correctement
- [ ] Keycloak déployé et realm configuré
- [ ] Task Definition créée avec les bonnes variables
- [ ] Service ECS créé avec l'ALB
- [ ] Certificat SSL (ACM) attaché à l'ALB
- [ ] Route 53 configuré pour le domaine
- [ ] Health check `/health` fonctionnel
- [ ] Logs visibles dans CloudWatch
- [ ] Test de bout en bout : login → callback → dashboard
