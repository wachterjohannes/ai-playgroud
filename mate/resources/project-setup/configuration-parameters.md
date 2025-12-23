---
title: "Configuration Parameters"
description: "Defining and using configuration parameters in Symfony"
symfony_version: "6.4+"
related_topics:
  - environment-variables.md
  - directory-structure.md
  - ../dependency-injection/manual-configuration.md
sources:
  - https://symfony.com/doc/current/configuration.html#configuration-parameters
  - https://symfony.com/doc/current/service_container/parameters.html
---

# Concept Overview

Configuration parameters are application-specific values defined in YAML files and accessed throughout your application. Parameters provide a centralized place for configuration that's compiled into the container.

Unlike environment variables (infrastructure config), parameters are application-level settings.

## Best Practices

### 1. Define Parameters in services.yaml

**Create parameters** under `parameters` key:

```yaml
# config/services.yaml
parameters:
    app.pagination.items_per_page: 10
    app.upload.max_size: 5242880  # 5MB in bytes
    app.supported_locales: ['en', 'fr', 'de']
    app.admin_email: 'admin@example.com'
```

### 2. Use Parameters in Service Configuration

**Reference with `%parameter%`** syntax:

```yaml
services:
    App\Service\PaginationService:
        arguments:
            $itemsPerPage: '%app.pagination.items_per_page%'

    App\Service\FileUploader:
        arguments:
            $maxSize: '%app.upload.max_size%'
            $targetDir: '%kernel.project_dir%/public/uploads'
```

### 3. Access in Controllers

**Use `getParameter()`**:

```php
class BlogController extends AbstractController
{
    #[Route('/blog')]
    public function index(): Response
    {
        $itemsPerPage = $this->getParameter('app.pagination.items_per_page');

        // Use parameter...
    }
}
```

### 4. Built-in Symfony Parameters

**Useful default parameters**:

```yaml
services:
    App\Service\MyService:
        arguments:
            $projectDir: '%kernel.project_dir%'
            $environment: '%kernel.environment%'
            $debug: '%kernel.debug%'
            $cacheDir: '%kernel.cache_dir%'
            $logsDir: '%kernel.logs_dir%'
```

### 5. Combine with Environment Variables

**Mix parameters and env vars**:

```yaml
parameters:
    app.api.timeout: 30
    app.api.base_url: '%env(API_BASE_URL)%'

services:
    App\Service\ApiClient:
        arguments:
            $baseUrl: '%app.api.base_url%'
            $timeout: '%app.api.timeout%'
```

## Further Reading

- [Parameters Documentation](https://symfony.com/doc/current/service_container/parameters.html)
- [Environment Variables](environment-variables.md)
