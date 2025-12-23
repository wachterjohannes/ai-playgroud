---
title: "Dependency Injection: Autowiring"
description: "Automatic service configuration using type-hints and constructor injection in Symfony"
symfony_version: "6.4+"
related_topics:
  - manual-configuration.md
  - service-tags.md
  - ../controllers-and-routing/dependency-injection-in-controllers.md
sources:
  - https://symfony.com/doc/current/service_container/autowiring.html
  - https://symfony.com/doc/current/best_practices.html#use-autowiring-to-automate-the-configuration-of-application-services
  - https://symfonycasts.com/screencast/symfony-fundamentals/autowiring
---

# Concept Overview

Autowiring is Symfony's automatic service configuration feature that reads type-hints on constructor parameters and method arguments to automatically inject the correct dependencies. This eliminates the need for most manual service configuration.

When you type-hint a service class or interface in your constructor, Symfony's autowiring system automatically:
1. Detects the type-hint
2. Finds the matching service in the container
3. Injects it when instantiating your service

Autowiring reduces configuration boilerplate and makes dependency management more maintainable.

## Best Practices

### 1. Use Autowiring as Default for Application Services

**Enable autowiring** in `config/services.yaml` for all `App\` services:

```yaml
# config/services.yaml
services:
    _defaults:
        autowire: true        # Enable autowiring
        autoconfigure: true   # Automatically tag services
        public: false         # Services private by default

    App\:
        resource: '../src/'
        exclude:
            - '../src/DependencyInjection/'
            - '../src/Entity/'
            - '../src/Kernel.php'
```

**Benefits**:
- No manual service definitions for 95% of services
- Type-hints serve as documentation
- Refactoring is easier (change constructor, no config changes)

### 2. Use Constructor Injection with Type-Hints

**Inject dependencies via constructor** with proper type-hints:

```php
// src/Service/NewsletterManager.php
namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Psr\Log\LoggerInterface;

class NewsletterManager
{
    public function __construct(
        private MailerInterface $mailer,
        private LoggerInterface $logger
    ) {
    }

    public function sendNewsletter(string $content): void
    {
        // $this->mailer and $this->logger are autowired
        $this->logger->info('Sending newsletter');
        // ... send via $this->mailer
    }
}
```

**Why constructor injection?**
- Dependencies are required and immutable
- Clear declaration of dependencies
- Supports property promotion (PHP 8+)
- Enables testing with mocks

### 3. Type-Hint Interfaces, Not Concrete Classes

**Prefer interface type-hints** for flexibility:

```php
// ✅ Good - interface type-hint
use Symfony\Component\Mailer\MailerInterface;
use Psr\Log\LoggerInterface;

public function __construct(
    private MailerInterface $mailer,  // Interface
    private LoggerInterface $logger   // Interface from PSR-3
) {
}
```

```php
// ❌ Avoid - concrete class type-hint
use Symfony\Component\Mailer\Mailer;
use Monolog\Logger;

public function __construct(
    private Mailer $mailer,   // Concrete implementation
    private Logger $logger    // Concrete Monolog logger
) {
}
```

**Benefits**:
- Easier to swap implementations
- Better for testing (mock interfaces)
- Follows Dependency Inversion Principle

### 4. Use Named Autowiring for Multiple Implementations

**When multiple services implement the same interface**, use named autowiring:

```php
// Multiple implementations of interface
interface InvoiceRendererInterface { }

class PdfInvoiceRenderer implements InvoiceRendererInterface { }
class HtmlInvoiceRenderer implements InvoiceRendererInterface { }
```

**Configure named autowiring**:

```yaml
# config/services.yaml
services:
    App\Service\PdfInvoiceRenderer: ~
    App\Service\HtmlInvoiceRenderer: ~

    # Named autowiring
    App\Service\InvoiceRendererInterface $pdfRenderer: '@App\Service\PdfInvoiceRenderer'
    App\Service\InvoiceRendererInterface $htmlRenderer: '@App\Service\HtmlInvoiceRenderer'
```

**Use with parameter names**:

```php
use App\Service\InvoiceRendererInterface;

class InvoiceManager
{
    public function __construct(
        private InvoiceRendererInterface $pdfRenderer,   // Gets PdfInvoiceRenderer
        private InvoiceRendererInterface $htmlRenderer   // Gets HtmlInvoiceRenderer
    ) {
    }
}
```

### 5. Explicitly Configure Non-Standard Dependencies

**For services requiring specific configuration**, override autowiring:

```php
// Service needing constructor parameters
class ApiClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $apiKey,        // Not autowirable
        private string $apiUrl         // Not autowirable
    ) {
    }
}
```

**Manual configuration**:

```yaml
# config/services.yaml
services:
    App\Service\ApiClient:
        arguments:
            $apiKey: '%env(API_KEY)%'
            $apiUrl: '%env(API_URL)%'
            # $httpClient is still autowired
```

## Common Pitfalls

### ⚠️ Don't Retrieve Services from Container Directly

**Avoid** using `$container->get()`:

```php
// ❌ Bad - service locator anti-pattern
use Symfony\Component\DependencyInjection\ContainerInterface;

class NewsletterManager
{
    public function __construct(
        private ContainerInterface $container
    ) {
    }

    public function send(): void
    {
        $mailer = $this->container->get(MailerInterface::class);
        // ...
    }
}
```

```php
// ✅ Good - inject specific dependencies
use Symfony\Component\Mailer\MailerInterface;

class NewsletterManager
{
    public function __construct(
        private MailerInterface $mailer
    ) {
    }

    public function send(): void
    {
        $this->mailer->send(...);
    }
}
```

**Why?** Service locator pattern:
- Hides dependencies (not visible in constructor)
- Harder to test
- Creates tight coupling to container
- Violates Dependency Injection principles

### ⚠️ Don't Autowire Entities or DTOs

**Never autowire** Doctrine entities or Data Transfer Objects:

```php
// ❌ Bad - trying to autowire entity
public function __construct(
    private User $user  // Entity cannot be autowired!
) {
}
```

**Entities** are data objects created via `new` or Doctrine, not services managed by the container.

**For DTOs**, pass them as method arguments:

```php
// ✅ Good - DTO as method parameter
class UserManager
{
    public function createUser(UserDto $dto): User
    {
        $user = new User();
        $user->setEmail($dto->email);
        // ...
        return $user;
    }
}
```

### ⚠️ Avoid Circular Dependencies

**Circular dependencies** cause autowiring to fail:

```php
// ❌ Bad - circular dependency
class ServiceA
{
    public function __construct(private ServiceB $serviceB) { }
}

class ServiceB
{
    public function __construct(private ServiceA $serviceA) { }
}
```

**Solutions**:

1. **Refactor to remove circular dependency** (preferred):

```php
// Extract shared logic to a third service
class SharedLogic { }

class ServiceA
{
    public function __construct(private SharedLogic $logic) { }
}

class ServiceB
{
    public function __construct(private SharedLogic $logic) { }
}
```

2. **Use setter injection** (last resort):

```yaml
services:
    App\ServiceA:
        calls:
            - setServiceB: ['@App\ServiceB']
```

## Version-Specific Notes

### Symfony 6.4+
- Full autowiring support for all PSR interfaces
- Improved error messages when autowiring fails
- Support for union types in limited scenarios

### Symfony 8.0+
- Enhanced autowiring for union types: `MailerInterface|null $mailer`
- Better performance with precompiled autowiring cache
- Autowiring works with PHP 8 attributes like `#[Required]`

**Example with nullable union type**:

```php
// Symfony 8.0+ supports union types
public function __construct(
    private MailerInterface|null $mailer = null
) {
}
```

## Further Reading

- [Symfony Autowiring Documentation](https://symfony.com/doc/current/service_container/autowiring.html)
- [Service Container Best Practices](https://symfony.com/doc/current/best_practices.html#use-autowiring-to-automate-the-configuration-of-application-services)
- [Dependency Injection in Controllers](../controllers-and-routing/dependency-injection-in-controllers.md)
- [Manual Service Configuration](manual-configuration.md)

## FAQ/Examples

**Q: How do I autowire a service that needs environment variables?**

**A:** Mix autowiring with manual parameter configuration:

```yaml
# config/services.yaml
services:
    App\Service\PaymentProcessor:
        arguments:
            $stripeApiKey: '%env(STRIPE_API_KEY)%'
            $stripeWebhookSecret: '%env(STRIPE_WEBHOOK_SECRET)%'
            # Other dependencies like HttpClientInterface are autowired
```

```php
use Symfony\Contracts\HttpClient\HttpClientInterface;

class PaymentProcessor
{
    public function __construct(
        private HttpClientInterface $httpClient,  // Autowired
        private string $stripeApiKey,             // Configured manually
        private string $stripeWebhookSecret       // Configured manually
    ) {
    }
}
```

**Q: Can I autowire private services?**

**A:** Yes! Services are private by default (`public: false`). This is the **recommended approach**:

```yaml
services:
    _defaults:
        public: false  # Private by default (recommended)
        autowire: true
```

Private services are **only accessible via dependency injection**, not via `$container->get()`.

**Q: How do I debug autowiring issues?**

**A:** Use the `debug:autowiring` command:

```bash
# List all autowirable services
php bin/console debug:autowiring

# Search for specific interface
php bin/console debug:autowiring MailerInterface

# Output example:
# Autowirable Types
# =================
#
#  The following classes & interfaces can be used as type-hints when autowiring:
#
#  Symfony\Component\Mailer\MailerInterface
#    alias:Symfony\Component\Mailer\Mailer
```

**Q: When should I use manual configuration instead of autowiring?**

**A:** Use manual configuration when:
- Service requires scalar parameters (strings, ints, arrays)
- Multiple implementations of same interface exist
- Complex factory logic is needed
- Third-party bundles not following conventions

For 95% of your application services, autowiring is sufficient.
