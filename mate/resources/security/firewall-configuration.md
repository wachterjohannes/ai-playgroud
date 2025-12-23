---
title: "Security Firewall Configuration"
description: "Configuring Symfony security firewalls for different application areas"
symfony_version: "6.4+"
related_topics:
  - authentication.md
  - authorization-voters.md
  - csrf-protection.md
sources:
  - https://symfony.com/doc/current/security.html#the-firewall
  - https://symfony.com/doc/current/security/firewall_restriction.html
  - https://symfony.com/doc/current/best_practices.html#use-a-unique-firewall
---

# Concept Overview

A security firewall defines how users are authenticated for different parts of your application. Firewalls match URL patterns and determine which authentication methods apply to those URLs.

Think of firewalls as security zones - each zone can have different authentication requirements, access control rules, and security policies. The firewall intercepts requests and triggers authentication before reaching your controllers.

## Best Practices

### 1. Use a Single Firewall for Most Applications

**Configure one main firewall** covering your entire application:

```yaml
# config/packages/security.yaml
security:
    password_hashers:
        App\Entity\User:
            algorithm: auto

    providers:
        app_user_provider:
            entity:
                class: App\Entity\User
                property: email

    firewalls:
        dev:
            pattern: ^/(_(profiler|wdt)|css|images|js)/
            security: false  # No security for dev tools and assets

        main:
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: app_login
                check_path: app_login
                enable_csrf: true
            logout:
                path: app_logout
            remember_me:
                secret: '%kernel.secret%'
                lifetime: 604800

    access_control:
        - { path: ^/login, roles: PUBLIC_ACCESS }
        - { path: ^/admin, roles: ROLE_ADMIN }
        - { path: ^/profile, roles: ROLE_USER }
```

**Benefits**:
- Simpler configuration
- Consistent authentication across the app
- Easier to maintain
- Single user session

### 2. Use Separate Firewalls Only When Necessary

**Create multiple firewalls** only for genuinely different authentication methods:

```yaml
security:
    firewalls:
        # Public API with token authentication
        api:
            pattern: ^/api
            stateless: true
            custom_authenticators:
                - App\Security\ApiTokenAuthenticator

        # Traditional web application with form login
        main:
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: app_login
                check_path: app_login
            logout:
                path: app_logout
```

**When to use multiple firewalls**:
- Different authentication methods (API tokens vs. form login)
- Stateless vs. stateful authentication
- Different user providers (admin vs. customer users)
- Completely separate applications under same domain

### 3. Use lazy: true for Performance

**Enable lazy authentication** to defer authentication until needed:

```yaml
security:
    firewalls:
        main:
            lazy: true  # Don't authenticate unless required
            provider: app_user_provider
```

**How it works**:
- Without `lazy: true`: Authentication runs on every request
- With `lazy: true`: Authentication only runs when accessing `getUser()` or protected resources

**Performance benefit**: Reduces database queries for public pages.

### 4. Make API Firewalls Stateless

**Use stateless: true** for APIs to prevent session creation:

```yaml
security:
    firewalls:
        api:
            pattern: ^/api
            stateless: true  # No session created
            custom_authenticators:
                - App\Security\ApiTokenAuthenticator
```

**Benefits**:
- No session cookies sent
- Better for REST APIs
- Improves performance (no session reads/writes)
- Enables horizontal scaling

### 5. Order Firewalls by Specificity

**Put more specific patterns first**:

```yaml
security:
    firewalls:
        # Most specific first
        admin_api:
            pattern: ^/api/admin
            stateless: true
            custom_authenticators:
                - App\Security\AdminApiTokenAuthenticator

        # Then less specific
        api:
            pattern: ^/api
            stateless: true
            custom_authenticators:
                - App\Security\ApiTokenAuthenticator

        # Most general last
        main:
            lazy: true
            form_login:
                login_path: app_login
```

**Why?** Symfony matches firewalls **top-to-bottom**, using the **first match**.

## Common Pitfalls

### ⚠️ Don't Create Unnecessary Firewalls

**Avoid** creating separate firewalls for different URL sections:

```yaml
# ❌ Bad - unnecessary firewalls
security:
    firewalls:
        blog:
            pattern: ^/blog
            # ...
        shop:
            pattern: ^/shop
            # ...
        profile:
            pattern: ^/profile
            # ...
```

```yaml
# ✅ Good - single firewall with access_control
security:
    firewalls:
        main:
            lazy: true
            # ...

    access_control:
        - { path: ^/admin, roles: ROLE_ADMIN }
        - { path: ^/profile, roles: ROLE_USER }
        # Blog and shop are public
```

**Why single firewall is better**:
- User stays logged in across all areas
- Simpler security configuration
- Fewer edge cases with authentication

### ⚠️ Don't Forget Dev Firewall

**Always exclude developer tools** from security:

```yaml
# ✅ Good - dev tools excluded
security:
    firewalls:
        dev:
            pattern: ^/(_(profiler|wdt)|css|images|js)/
            security: false  # No authentication for dev tools

        main:
            lazy: true
            # ...
```

Without this, the Symfony profiler and web debug toolbar won't work properly.

### ⚠️ Avoid Mixing Stateful and Stateless in Same Firewall

**Don't mix** session-based and stateless authentication:

```yaml
# ❌ Bad - mixing stateful and stateless
security:
    firewalls:
        main:
            lazy: true
            stateless: true  # Contradictory!
            form_login: ~
```

```yaml
# ✅ Good - separate firewalls for different auth types
security:
    firewalls:
        api:
            pattern: ^/api
            stateless: true  # API is stateless
            custom_authenticators:
                - App\Security\ApiTokenAuthenticator

        main:
            lazy: true  # Web app uses sessions
            form_login: ~
```

## Version-Specific Notes

### Symfony 6.4+
- `lazy: true` recommended for all firewalls
- Authenticator-based authentication standard
- `enable_csrf` enabled by default for form_login

### Symfony 8.0+
- Enhanced security with stricter CSRF validation
- Better firewall matching performance
- Improved error messages for misconfigured firewalls

## Further Reading

- [Security Firewall Documentation](https://symfony.com/doc/current/security.html#the-firewall)
- [Firewall Restrictions](https://symfony.com/doc/current/security/firewall_restriction.html)
- [Authentication](authentication.md)
- [Access Control](https://symfony.com/doc/current/security/access_control.html)

## FAQ/Examples

**Q: How do I allow anonymous access to some routes?**

**A:** Use `access_control` with `PUBLIC_ACCESS` role:

```yaml
security:
    access_control:
        - { path: ^/login, roles: PUBLIC_ACCESS }
        - { path: ^/register, roles: PUBLIC_ACCESS }
        - { path: ^/api/public, roles: PUBLIC_ACCESS }
        - { path: ^/admin, roles: ROLE_ADMIN }
        - { path: ^/, roles: ROLE_USER }  # Everything else requires login
```

**Q: How do I restrict firewall by IP address?**

**A:** Use the `request_matcher` option:

```yaml
# config/services.yaml
services:
    app.security.admin_request_matcher:
        class: Symfony\Component\HttpFoundation\RequestMatcher
        arguments:
            - '^/admin'  # Pattern
            - null       # Host
            - null       # Methods
            - ['192.168.1.0/24', '10.0.0.1']  # Allowed IPs

# config/packages/security.yaml
security:
    firewalls:
        admin:
            request_matcher: app.security.admin_request_matcher
            # ...
```

**Q: Can I have different providers for different firewalls?**

**A:** Yes, specify provider per firewall:

```yaml
security:
    providers:
        admin_provider:
            entity:
                class: App\Entity\Admin
                property: username

        user_provider:
            entity:
                class: App\Entity\User
                property: email

    firewalls:
        admin:
            pattern: ^/admin
            provider: admin_provider  # Admin users
            # ...

        main:
            provider: user_provider  # Regular users
            # ...
```

**Q: How do I debug firewall matching?**

**A:** Use the `debug:firewall` command:

```bash
php bin/console debug:firewall

# Or for specific URL
php bin/console debug:firewall /api/users
```

Output shows which firewall matches the URL and its configuration.
