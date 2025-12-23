# Symfony Best Practices Knowledge Base

A comprehensive collection of Symfony development best practices, patterns, and guidelines for building robust, maintainable applications with Symfony 6.4+ and 8.0+.

## Categories

### 📁 Project Setup
Foundation for Symfony applications - directory structure, environment configuration, and parameters.

- [Directory Structure](project-setup/directory-structure.md)
- [Environment Variables](project-setup/environment-variables.md)
- [Configuration Parameters](project-setup/configuration-parameters.md)

### 🔧 Dependency Injection
Service container, autowiring, and advanced DI patterns.

- [Autowiring](dependency-injection/autowiring.md) - Automatic service configuration
- [Manual Configuration](dependency-injection/manual-configuration.md) - Explicit service definition
- [Compiler Passes](dependency-injection/compiler-passes.md) - Container compilation hooks
- [Service Tags](dependency-injection/service-tags.md) - Grouping and tagging services

### 🎯 Controllers and Routing
Request handling, routing patterns, and controller best practices.

- [Base Controller](controllers-and-routing/base-controller.md) - AbstractController fundamentals
- [Attribute Routing](controllers-and-routing/attribute-routing.md) - Modern routing with PHP attributes
- [Dependency Injection in Controllers](controllers-and-routing/dependency-injection-in-controllers.md)
- [Entity Value Resolvers](controllers-and-routing/entity-value-resolvers.md) - Automatic parameter conversion

### 🔒 Security
Authentication, authorization, and security best practices.

- [Authentication](security/authentication.md) - User authentication strategies
- [Authorization Voters](security/authorization-voters.md) - Fine-grained access control
- [Firewall Configuration](security/firewall-configuration.md) - Security firewall setup
- [CSRF Protection](security/csrf-protection.md) - Cross-site request forgery protection

### 🎨 Templates and Forms
Twig templating and form handling best practices.

- [Twig Best Practices](templates-and-forms/twig-best-practices.md)
- [Form Classes](templates-and-forms/form-classes.md) - Form type creation
- [Form Validation](templates-and-forms/form-validation.md) - Validation constraints
- [Template Naming Conventions](templates-and-forms/template-naming-conventions.md)

### 🧪 Testing and Debugging
Testing strategies, profiling, and debugging tools.

- [Smoke Testing](testing-and-debugging/smoke-testing.md) - Basic integration tests
- [PHPUnit Integration](testing-and-debugging/phpunit-integration.md) - Unit and functional testing
- [Symfony Profiler](testing-and-debugging/symfony-profiler.md) - Debug toolbar and profiler
- [Blackfire Profiling](testing-and-debugging/blackfire-profiling.md) - Performance profiling

## Version Coverage

This knowledge base covers Symfony **6.4+** (LTS) and **8.0+** (latest stable). Version-specific features and changes are documented in each topic.

## Contributing

These best practices are derived from:
- [Official Symfony Documentation](https://symfony.com/doc/current/index.html)
- [Symfony Best Practices](https://symfony.com/doc/current/best_practices.html)
- Community patterns and SymfonyCasts resources
- Real-world production experience

## Quick Start

### New to Symfony?
Start with:
1. [Directory Structure](project-setup/directory-structure.md)
2. [Base Controller](controllers-and-routing/base-controller.md)
3. [Autowiring](dependency-injection/autowiring.md)
4. [Twig Best Practices](templates-and-forms/twig-best-practices.md)

### Building Secure Applications?
Focus on:
1. [Authentication](security/authentication.md)
2. [Firewall Configuration](security/firewall-configuration.md)
3. [Authorization Voters](security/authorization-voters.md)
4. [CSRF Protection](security/csrf-protection.md)

### Testing and Performance?
Check out:
1. [PHPUnit Integration](testing-and-debugging/phpunit-integration.md)
2. [Symfony Profiler](testing-and-debugging/symfony-profiler.md)
3. [Blackfire Profiling](testing-and-debugging/blackfire-profiling.md)

## Search

Use the MCP search tool to find specific topics:
```
search-symfony-docs "your query"
```

Filter by category:
```
search-symfony-docs "security" --category="security"
```

Filter by version:
```
search-symfony-docs "attributes" --version="8.0"
```
