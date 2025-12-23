---
title: "Environment Variables"
description: "Managing environment-specific configuration with .env files in Symfony"
symfony_version: "6.4+"
related_topics:
  - directory-structure.md
  - configuration-parameters.md
sources:
  - https://symfony.com/doc/current/configuration.html#configuration-based-on-environment-variables
  - https://symfony.com/doc/current/best_practices.html#use-environment-variables-for-infrastructure-configuration
---

# Concept Overview

Environment variables allow you to configure application settings without hardcoding values. Symfony uses `.env` files for local development and expects production servers to provide real environment variables.

This approach separates configuration from code, following the 12-factor app methodology.

## Best Practices

### 1. Use .env for Default Values

**Define defaults** in `.env` (committed to git):

```.env
# .env
APP_ENV=dev
APP_SECRET=change_me_in_production
DATABASE_URL="mysql://user:pass@localhost:3306/mydb"
MAILER_DSN=smtp://localhost
```

**Override locally** in `.env.local` (not committed):

```.env.local
# .env.local - gitignored
DATABASE_URL="mysql://root:root@localhost:3306/mydb_dev"
MAILER_DSN=smtp://mailhog:1025
```

### 2. Use .env Files by Environment

Symfony loads `.env` files in this order:
1. `.env` - Default values (committed)
2. `.env.local` - Local overrides (gitignored)
3. `.env.$(APP_ENV)` - Environment-specific (e.g., `.env.test`)
4. `.env.$(APP_ENV).local` - Local environment overrides

**Example setup**:

```.gitignore
.env.local
.env.*.local
```

```.env.prod
APP_ENV=prod
APP_DEBUG=0
```

### 3. Access in Configuration

**Use `%env()%` syntax** in YAML:

```yaml
# config/packages/doctrine.yaml
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'

# config/services.yaml
parameters:
    mailer.from: '%env(MAILER_FROM)%'
    app.upload_dir: '%env(UPLOAD_DIR)%'
```

### 4. Type Cast Environment Variables

**Use processors** for type conversion:

```yaml
parameters:
    # String (default)
    api_key: '%env(API_KEY)%'

    # Boolean
    enable_feature: '%env(bool:ENABLE_FEATURE)%'

    # Integer
    max_items: '%env(int:MAX_ITEMS)%'

    # Float
    tax_rate: '%env(float:TAX_RATE)%'

    # JSON
    feature_flags: '%env(json:FEATURE_FLAGS)%'

    # Resolve DSN
    database_url: '%env(resolve:DATABASE_URL)%'
```

```.env
ENABLE_FEATURE=true
MAX_ITEMS=100
TAX_RATE=0.19
FEATURE_FLAGS={"new_ui": true, "beta": false}
```

### 5. Never Commit Secrets

**Add to .gitignore**:

```.gitignore
.env.local
.env.*.local
.env.prod.local
```

**For production**, use real environment variables or secret management tools (Vault, AWS Secrets Manager, etc.).

## Common Pitfalls

### ⚠️ Don't Hardcode Sensitive Values

```yaml
# ❌ Bad - hardcoded credentials
doctrine:
    dbal:
        url: 'mysql://user:password@localhost/mydb'
```

```yaml
# ✅ Good - environment variable
doctrine:
    dbal:
        url: '%env(resolve:DATABASE_URL)%'
```

### ⚠️ Don't Use .env in Production

Production should use **real environment variables**, not `.env` files:

```bash
# Production server
export DATABASE_URL="mysql://prod_user:secret@db.example.com/prod_db"
export APP_SECRET="long_random_production_secret"
```

## Further Reading

- [Environment Variables Documentation](https://symfony.com/doc/current/configuration.html#configuration-based-on-environment-variables)
- [Configuration Parameters](configuration-parameters.md)
- [Directory Structure](directory-structure.md)
