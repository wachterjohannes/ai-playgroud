---
title: "Dependency Injection: Manual Configuration"
description: "Explicit service definition and configuration in Symfony's service container"
symfony_version: "6.4+"
related_topics:
  - autowiring.md
  - service-tags.md
  - compiler-passes.md
sources:
  - https://symfony.com/doc/current/service_container.html
  - https://symfony.com/doc/current/service_container/definitions.html
  - https://symfony.com/doc/current/service_container/calls.html
---

# Concept Overview

While autowiring handles most service configuration automatically, manual configuration is sometimes necessary for services requiring specific parameters, factories, or complex setup. Manual configuration in `config/services.yaml` gives you explicit control over service instantiation and dependency injection.

Manual configuration is useful when:
- Services need scalar parameters (strings, integers, arrays)
- Multiple implementations of an interface exist
- Factory methods are required
- Setter injection is needed
- Service aliases are required

## Best Practices

### 1. Use Manual Configuration for Services Needing Parameters

**Explicitly configure** services with scalar dependencies:

```yaml
# config/services.yaml
services:
    App\Service\EmailNotifier:
        arguments:
            $fromEmail: '%env(MAILER_FROM)%'
            $adminEmail: '%env(ADMIN_EMAIL)%'
            $appName: '%app.name%'
            # Other dependencies like MailerInterface are still autowired
```

```php
// src/Service/EmailNotifier.php
use Symfony\Component\Mailer\MailerInterface;

class EmailNotifier
{
    public function __construct(
        private MailerInterface $mailer,  // Autowired
        private string $fromEmail,         // Configured manually
        private string $adminEmail,        // Configured manually
        private string $appName            // Configured manually
    ) {
    }
}
```

### 2. Use Parameter Names for Partial Autowiring

**Override specific parameters** while keeping autowiring for others:

```yaml
services:
    App\Service\FileUploader:
        arguments:
            $targetDirectory: '%kernel.project_dir%/public/uploads'
            $maxFileSize: 5242880  # 5 MB in bytes
            # $filesystem autowired automatically
```

```php
use League\Flysystem\FilesystemOperator;

class FileUploader
{
    public function __construct(
        private FilesystemOperator $filesystem,  // Autowired
        private string $targetDirectory,          // Manual
        private int $maxFileSize                  // Manual
    ) {
    }
}
```

### 3. Create Service Aliases for Multiple Implementations

**Use aliases** when multiple services implement the same interface:

```yaml
services:
    # Concrete implementations
    App\Payment\StripePaymentGateway: ~
    App\Payment\PayPalPaymentGateway: ~

    # Alias for default implementation
    App\Payment\PaymentGatewayInterface: '@App\Payment\StripePaymentGateway'

    # Named bindings for specific use cases
    App\Payment\PaymentGatewayInterface $stripeGateway: '@App\Payment\StripePaymentGateway'
    App\Payment\PaymentGatewayInterface $paypalGateway: '@App\Payment\PayPalPaymentGateway'
```

```php
use App\Payment\PaymentGatewayInterface;

class CheckoutService
{
    public function __construct(
        private PaymentGatewayInterface $stripeGateway,
        private PaymentGatewayInterface $paypalGateway
    ) {
    }

    public function processPayment(string $method, int $amount): void
    {
        $gateway = $method === 'stripe' ? $this->stripeGateway : $this->paypalGateway;
        $gateway->charge($amount);
    }
}
```

### 4. Use Factories for Complex Service Creation

**Create factory services** for complex instantiation logic:

```yaml
# config/services.yaml
services:
    App\Factory\CacheFactory: ~

    # Service created by factory
    App\Service\CacheManager:
        factory: ['@App\Factory\CacheFactory', 'createCache']
        arguments:
            $cacheType: '%env(CACHE_TYPE)%'
```

```php
// src/Factory/CacheFactory.php
namespace App\Factory;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

class CacheFactory
{
    public function createCache(string $cacheType): CacheItemPoolInterface
    {
        return match ($cacheType) {
            'redis' => new RedisAdapter(RedisAdapter::createConnection('redis://localhost')),
            'filesystem' => new FilesystemAdapter(),
            default => throw new \InvalidArgumentException("Unknown cache type: $cacheType"),
        };
    }
}
```

### 5. Use Setter Injection When Needed

**Configure setter methods** for optional dependencies or circular dependencies:

```yaml
services:
    App\Service\ReportGenerator:
        calls:
            - setLogger: ['@logger']
            - setLocale: ['%kernel.default_locale%']
```

```php
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class ReportGenerator
{
    private LoggerInterface $logger;
    private string $locale = 'en';

    public function __construct()
    {
        $this->logger = new NullLogger();  // Default
    }

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }
}
```

**Note**: Constructor injection is preferred; use setter injection only when necessary.

## Common Pitfalls

### ⚠️ Don't Over-Configure - Prefer Autowiring

**Avoid manual configuration** when autowiring works:

```yaml
# ❌ Bad - unnecessary manual configuration
services:
    App\Service\BlogManager:
        arguments:
            $postRepository: '@App\Repository\PostRepository'
            $entityManager: '@doctrine.orm.entity_manager'
            $mailer: '@mailer'
```

```yaml
# ✅ Good - let autowiring handle it
services:
    App\Service\BlogManager: ~
    # Autowiring handles all dependencies automatically
```

### ⚠️ Don't Hardcode Values - Use Parameters

**Avoid hardcoded values** in service definitions:

```yaml
# ❌ Bad - hardcoded values
services:
    App\Service\ApiClient:
        arguments:
            $apiUrl: 'https://api.example.com'
            $apiKey: 'abc123'  # Security issue!
            $timeout: 30
```

```yaml
# ✅ Good - use parameters and environment variables
parameters:
    api.timeout: 30

services:
    App\Service\ApiClient:
        arguments:
            $apiUrl: '%env(API_URL)%'
            $apiKey: '%env(API_KEY)%'
            $timeout: '%api.timeout%'
```

### ⚠️ Avoid Public Services

**Keep services private** unless they must be accessed from the container directly:

```yaml
# ❌ Bad - unnecessary public service
services:
    App\Service\EmailService:
        public: true  # Not needed!
```

```yaml
# ✅ Good - private by default (via _defaults)
services:
    _defaults:
        public: false  # Services private by default

    App\Service\EmailService: ~  # Private
```

**When to use `public: true`**:
- Controllers (auto-configured)
- Services accessed via `$container->get()` in tests
- Commands (auto-configured)

## Version-Specific Notes

### Symfony 6.4+
- Services are private by default
- `bind` configuration for global parameter bindings
- Improved error messages for misconfigured services

**Example of global bindings**:

```yaml
services:
    _defaults:
        bind:
            $projectDir: '%kernel.project_dir%'
            $environment: '%kernel.environment%'
    # All services now automatically receive these parameters
```

### Symfony 8.0+
- Enhanced factory configuration with static methods
- Better support for readonly properties in service definitions
- Improved autoconfiguration for common patterns

## Further Reading

- [Service Container Documentation](https://symfony.com/doc/current/service_container.html)
- [Service Definitions](https://symfony.com/doc/current/service_container/definitions.html)
- [Autowiring](autowiring.md)
- [Service Tags](service-tags.md)
- [Compiler Passes](compiler-passes.md)

## FAQ/Examples

**Q: How do I inject a parameter into all services automatically?**

**A:** Use `_defaults.bind` for global parameter bindings:

```yaml
services:
    _defaults:
        bind:
            $projectDir: '%kernel.project_dir%'
            $isDebug: '%kernel.debug%'
            $uploadDir: '%env(UPLOAD_DIR)%'

    # All services can now use these parameters without explicit configuration
    App\Service\FileHandler: ~  # Automatically receives $projectDir, $isDebug, $uploadDir
    App\Service\ImageProcessor: ~
```

**Q: How do I configure a service with environment-specific values?**

**A:** Use environment variables and `.env` files:

```yaml
# config/services.yaml
services:
    App\Service\PaymentProcessor:
        arguments:
            $apiKey: '%env(PAYMENT_API_KEY)%'
            $apiUrl: '%env(PAYMENT_API_URL)%'
            $sandbox: '%env(bool:PAYMENT_SANDBOX)%'
```

```dotenv
# .env
PAYMENT_API_KEY=sk_test_123
PAYMENT_API_URL=https://api-sandbox.payment.com
PAYMENT_SANDBOX=true
```

```dotenv
# .env.prod
PAYMENT_API_KEY=sk_live_xyz
PAYMENT_API_URL=https://api.payment.com
PAYMENT_SANDBOX=false
```

**Q: Can I configure the same service differently for different environments?**

**A:** Yes, use environment-specific configuration files:

```yaml
# config/services.yaml (base configuration)
services:
    App\Service\CacheWarmer:
        arguments:
            $warmUpEnabled: true
```

```yaml
# config/services_dev.yaml (development override)
services:
    App\Service\CacheWarmer:
        arguments:
            $warmUpEnabled: false  # Disable in dev for faster debugging
```

Or use environment variables:

```yaml
services:
    App\Service\CacheWarmer:
        arguments:
            $warmUpEnabled: '%env(bool:CACHE_WARMUP_ENABLED)%'
```
