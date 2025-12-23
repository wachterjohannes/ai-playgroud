---
title: "CSRF Protection"
description: "Cross-Site Request Forgery protection in Symfony forms and APIs"
symfony_version: "6.4+"
related_topics:
  - authentication.md
  - firewall-configuration.md
  - ../templates-and-forms/form-classes.md
sources:
  - https://symfony.com/doc/current/security/csrf.html
  - https://symfony.com/doc/current/form/csrf_protection.html
---

# Concept Overview

CSRF (Cross-Site Request Forgery) attacks trick authenticated users into performing unwanted actions. Symfony provides automatic CSRF protection for forms through unique tokens that validate requests.

CSRF protection ensures that form submissions originate from your application, not malicious third-party sites.

## Best Practices

### 1. Enable CSRF for Forms (Default)

**CSRF is enabled by default** for Symfony forms:

```yaml
# config/packages/framework.yaml
framework:
    csrf_protection: ~  # Enabled by default
```

**Forms automatically include** CSRF tokens:

```twig
{{ form_start(form) }}
    {# CSRF token automatically included #}
    {{ form_row(form.title) }}
    <button type="submit">Save</button>
{{ form_end(form) }}
```

### 2. Manual CSRF Token for Custom Forms

**Generate tokens** for non-FormType forms:

```twig
<form method="post" action="{{ path('user_delete', {'id': user.id}) }}">
    <input type="hidden" name="_csrf_token" value="{{ csrf_token('delete_user') }}">
    <button type="submit">Delete Account</button>
</form>
```

**Validate in controller**:

```php
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/user/{id}/delete', name: 'user_delete', methods: ['POST'])]
public function delete(
    User $user,
    Request $request,
    CsrfTokenManagerInterface $csrfTokenManager
): Response {
    $token = new CsrfToken('delete_user', $request->request->get('_csrf_token'));

    if (!$csrfTokenManager->isTokenValid($token)) {
        throw $this->createAccessDeniedException('Invalid CSRF token');
    }

    // Proceed with deletion...
}
```

### 3. CSRF for Login Forms

**Enable for form_login**:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            form_login:
                enable_csrf: true  # Default in Symfony 6+
```

**Include in login template**:

```twig
<form method="post">
    <input type="email" name="_username" required>
    <input type="password" name="_password" required>
    <input type="hidden" name="_csrf_token" value="{{ csrf_token('authenticate') }}">
    <button type="submit">Login</button>
</form>
```

### 4. Disable CSRF for Stateless APIs

**Stateless APIs** shouldn't use CSRF:

```yaml
security:
    firewalls:
        api:
            pattern: ^/api
            stateless: true  # No CSRF needed
            custom_authenticators:
                - App\Security\ApiTokenAuthenticator
```

**Why?** APIs use tokens/keys for authentication, not cookies.

## Common Pitfalls

### ⚠️ Don't Disable CSRF Without Good Reason

```yaml
# ❌ Bad - CSRF disabled
framework:
    csrf_protection: false
```

```yaml
# ✅ Good - CSRF enabled
framework:
    csrf_protection: ~
```

### ⚠️ Use Unique Token IDs

Different forms should use different token IDs:

```twig
{# ✅ Good - unique IDs #}
{{ csrf_token('delete_user') }}
{{ csrf_token('delete_post') }}
{{ csrf_token('update_profile') }}
```

## Further Reading

- [CSRF Protection Documentation](https://symfony.com/doc/current/security/csrf.html)
- [Form CSRF Protection](https://symfony.com/doc/current/form/csrf_protection.html)
- [Authentication](authentication.md)
