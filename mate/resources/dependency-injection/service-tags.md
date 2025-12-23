---
title: "Dependency Injection: Service Tags"
description: "Organizing and grouping services using tags in Symfony"
symfony_version: "6.4+"
related_topics:
  - autowiring.md
  - manual-configuration.md
  - compiler-passes.md
sources:
  - https://symfony.com/doc/current/service_container/tags.html
  - https://symfony.com/doc/current/reference/dic_tags.html
---

# Concept Overview

Service tags are labels you attach to services to mark them for special treatment. Tagged services can be collected and processed by compiler passes, enabling patterns like strategy, chain of responsibility, or plugin architectures.

Tags are metadata that doesn't affect service instantiation but allows grouping and dynamic registration.

## Best Practices

### 1. Tag Services for Collection

**Tag multiple implementations**:

```yaml
# config/services.yaml
services:
    App\Payment\StripeGateway:
        tags: ['app.payment_gateway']

    App\Payment\PayPalGateway:
        tags: ['app.payment_gateway']

    App\Payment\CreditCardGateway:
        tags: ['app.payment_gateway']
```

**Collect via compiler pass** (see compiler-passes.md).

### 2. Use Autoconfiguration with Interfaces

**Auto-tag services** implementing specific interfaces:

```yaml
services:
    _instanceof:
        App\Contract\PaymentGatewayInterface:
            tags: ['app.payment_gateway']
```

Now all classes implementing `PaymentGatewayInterface` are automatically tagged.

### 3. Built-in Symfony Tags

Common tags:
- `kernel.event_listener` - Event listeners
- `kernel.event_subscriber` - Event subscribers
- `twig.extension` - Twig extensions
- `validator.constraint_validator` - Custom validators
- `serializer.normalizer` - Custom normalizers

## Further Reading

- [Service Tags Documentation](https://symfony.com/doc/current/service_container/tags.html)
- [Compiler Passes](compiler-passes.md)
