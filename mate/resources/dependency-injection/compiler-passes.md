---
title: "Dependency Injection: Compiler Passes"
description: "Advanced container manipulation with compiler passes in Symfony"
symfony_version: "6.4+"
related_topics:
  - autowiring.md
  - manual-configuration.md
  - service-tags.md
sources:
  - https://symfony.com/doc/current/service_container/compiler_passes.html
  - https://symfony.com/doc/current/service_container/tags.html
---

# Concept Overview

Compiler passes allow you to manipulate the service container during the compilation phase, before it's cached. They're used to dynamically register services, modify service definitions, or implement complex dependency injection patterns.

Common use cases include collecting tagged services, modifying service arguments, or registering event listeners dynamically.

## Best Practices

### 1. Create Compiler Pass for Tagged Services

**Collect services with a specific tag**:

```php
// src/DependencyInjection/Compiler/PaymentGatewayPass.php
namespace App\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

class PaymentGatewayPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has('App\Service\PaymentManager')) {
            return;
        }

        $definition = $container->findDefinition('App\Service\PaymentManager');
        $taggedServices = $container->findTaggedServiceIds('app.payment_gateway');

        foreach ($taggedServices as $id => $tags) {
            $definition->addMethodCall('addGateway', [new Reference($id)]);
        }
    }
}
```

**Register in Kernel**:

```php
// src/Kernel.php
namespace App;

use App\DependencyInjection\Compiler\PaymentGatewayPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class Kernel extends BaseKernel
{
    protected function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new PaymentGatewayPass());
    }
}
```

### 2. Use Service Locators with Compiler Passes

**Create service locator** for dynamic service access:

```php
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;

class HandlerRegistryPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $definition = $container->findDefinition('App\Handler\HandlerRegistry');

        $definition->setArgument('$handlers', new ServiceLocatorArgument(
            new TaggedIteratorArgument('app.handler')
        ));
    }
}
```

### 3. Modify Existing Service Definitions

**Add method calls or change arguments**:

```php
class LoggerDecoratorPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $loggerDefinition = $container->findDefinition('monolog.logger');

        $loggerDefinition->addMethodCall('pushHandler', [
            new Reference('app.custom_log_handler')
        ]);
    }
}
```

## Common Pitfalls

### ⚠️ Don't Access Services Directly

Compiler passes work on **definitions**, not **instances**:

```php
// ❌ Bad - trying to get service instance
public function process(ContainerBuilder $container): void
{
    $service = $container->get('App\Service\MyService'); // Error!
}
```

```php
// ✅ Good - work with definitions
public function process(ContainerBuilder $container): void
{
    $definition = $container->findDefinition('App\Service\MyService');
    $definition->addMethodCall('configure', ['value']);
}
```

### ⚠️ Check Service Existence

**Always verify** services exist before modifying:

```php
public function process(ContainerBuilder $container): void
{
    if (!$container->has('App\Service\MyService')) {
        return; // Service not registered
    }

    $definition = $container->findDefinition('App\Service\MyService');
    // ...
}
```

## Further Reading

- [Compiler Passes Documentation](https://symfony.com/doc/current/service_container/compiler_passes.html)
- [Service Tags](service-tags.md)
- [Manual Configuration](manual-configuration.md)
