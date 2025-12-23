---
title: "Authentication in Symfony"
description: "User authentication strategies, login forms, and authentication best practices"
symfony_version: "6.4+"
related_topics:
  - firewall-configuration.md
  - authorization-voters.md
  - csrf-protection.md
sources:
  - https://symfony.com/doc/current/security.html
  - https://symfony.com/doc/current/security/form_login_setup.html
  - https://symfony.com/doc/current/security/custom_authenticator.html
---

# Concept Overview

Authentication is the process of verifying a user's identity. Symfony's Security component provides a flexible authentication system that supports multiple authentication methods: form login, HTTP basic, API tokens, OAuth, and custom authenticators.

The authentication process involves:
1. User provides credentials (username/password, token, etc.)
2. Authenticator verifies credentials
3. On success, user is authenticated and security token is created
4. Session stores authentication state

## Best Practices

### 1. Use form_login for Traditional Web Applications

**Configure form-based login** in `security.yaml`:

```yaml
# config/packages/security.yaml
security:
    password_hashers:
        App\Entity\User:
            algorithm: auto  # Uses bcrypt, sodium, or argon2 based on PHP version

    providers:
        app_user_provider:
            entity:
                class: App\Entity\User
                property: email  # Login with email

    firewalls:
        main:
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: app_login      # Route name for login page
                check_path: app_login      # Route name for form submission
                enable_csrf: true          # CSRF protection
                default_target_path: app_dashboard  # Redirect after login
            logout:
                path: app_logout
                target: app_home
```

**Login controller**:

```php
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authUtils): Response
    {
        // Redirect if already logged in
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        // Get login error if there is one
        $error = $authUtils->getLastAuthenticationError();

        // Last username entered by user
        $lastUsername = $authUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        // This method can be blank - Symfony handles logout automatically
        throw new \LogicException('This should never be reached');
    }
}
```

**Login template** (Twig):

```twig
{# templates/security/login.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
    <h1>Login</h1>

    {% if error %}
        <div class="alert alert-danger">{{ error.messageKey|trans(error.messageData, 'security') }}</div>
    {% endif %}

    <form method="post">
        <label for="email">Email</label>
        <input type="email" id="email" name="_username" value="{{ last_username }}" required autofocus>

        <label for="password">Password</label>
        <input type="password" id="password" name="_password" required>

        <input type="hidden" name="_csrf_token" value="{{ csrf_token('authenticate') }}">

        <button type="submit">Login</button>
    </form>
{% endblock %}
```

### 2. Use Auto Password Hashing

**Let Symfony hash passwords automatically** using `auto` algorithm:

```yaml
# config/packages/security.yaml
security:
    password_hashers:
        App\Entity\User:
            algorithm: auto  # Automatically uses best available algorithm
```

**Hash passwords** when creating users:

```php
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationController extends AbstractController
{
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Hash password
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $form->get('plainPassword')->getData()
            );
            $user->setPassword($hashedPassword);

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }
}
```

### 3. Use Custom Authenticators for API/Token Authentication

**Create custom authenticator** for API tokens:

```php
// src/Security/ApiTokenAuthenticator.php
namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class ApiTokenAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private UserRepository $userRepository
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('X-API-TOKEN');
    }

    public function authenticate(Request $request): Passport
    {
        $apiToken = $request->headers->get('X-API-TOKEN');

        if (null === $apiToken) {
            throw new AuthenticationException('No API token provided');
        }

        return new SelfValidatingPassport(
            new UserBadge($apiToken, function($apiToken) {
                // Load user by API token
                return $this->userRepository->findOneBy(['apiToken' => $apiToken]);
            })
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // On success, let the request continue
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse([
            'message' => 'Authentication failed: ' . $exception->getMessage()
        ], Response::HTTP_UNAUTHORIZED);
    }
}
```

**Register in security.yaml**:

```yaml
security:
    firewalls:
        api:
            pattern: ^/api
            custom_authenticators:
                - App\Security\ApiTokenAuthenticator
            stateless: true  # No session for API
```

### 4. Implement Remember Me Functionality

**Enable "Remember Me"** for persistent login:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            remember_me:
                secret: '%kernel.secret%'
                lifetime: 604800  # 1 week in seconds
                path: /
                always_remember_me: false  # User must check "Remember me"
```

**Add checkbox to login form**:

```twig
<label>
    <input type="checkbox" name="_remember_me"> Remember me
</label>
```

**Security**: Always use `secure: true` in production for HTTPS-only cookies:

```yaml
security:
    firewalls:
        main:
            remember_me:
                secret: '%kernel.secret%'
                secure: true  # HTTPS only in production
                httponly: true  # Prevent JavaScript access
                samesite: lax  # CSRF protection
```

### 5. Use Entry Points for Redirecting Unauthenticated Users

**Configure entry point** for multiple authenticators:

```yaml
security:
    firewalls:
        main:
            lazy: true
            custom_authenticators:
                - App\Security\ApiTokenAuthenticator
                - App\Security\LoginFormAuthenticator
            entry_point: App\Security\LoginFormAuthenticator  # Default for anonymous users
```

## Common Pitfalls

### ⚠️ Don't Store Plain Text Passwords

**Never store passwords** without hashing:

```php
// ❌ Bad - plain text password
$user->setPassword($plainPassword);
$entityManager->persist($user);
```

```php
// ✅ Good - hashed password
$hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
$user->setPassword($hashedPassword);
$entityManager->persist($user);
```

### ⚠️ Don't Disable CSRF Protection for Form Login

**Always enable CSRF protection** for form-based authentication:

```yaml
# ❌ Bad - CSRF disabled
security:
    firewalls:
        main:
            form_login:
                enable_csrf: false  # Vulnerable to CSRF attacks!
```

```yaml
# ✅ Good - CSRF enabled
security:
    firewalls:
        main:
            form_login:
                enable_csrf: true
```

### ⚠️ Don't Use Weak Password Hashing

**Avoid MD5, SHA1, or plain text** hashing:

```yaml
# ❌ Bad - weak hashing
security:
    password_hashers:
        App\Entity\User:
            algorithm: md5  # Extremely vulnerable!
```

```yaml
# ✅ Good - modern hashing
security:
    password_hashers:
        App\Entity\User:
            algorithm: auto  # Uses bcrypt/sodium/argon2
```

## Version-Specific Notes

### Symfony 6.4+
- Authenticator-based authentication is standard
- `password_hashers` replaces `encoders`
- `form_login` with `enable_csrf: true` by default

### Symfony 8.0+
- Enhanced security with stricter defaults
- Improved error messages for authentication failures
- Better integration with Symfony UX for login forms

## Further Reading

- [Security Documentation](https://symfony.com/doc/current/security.html)
- [Form Login Setup](https://symfony.com/doc/current/security/form_login_setup.html)
- [Custom Authenticators](https://symfony.com/doc/current/security/custom_authenticator.html)
- [Firewall Configuration](firewall-configuration.md)
- [Authorization Voters](authorization-voters.md)

## FAQ/Examples

**Q: How do I get the currently logged-in user?**

**A:** Use `$this->getUser()` in controllers:

```php
#[Route('/profile', name: 'user_profile')]
public function profile(): Response
{
    $user = $this->getUser();  // Returns UserInterface|null

    if (!$user) {
        throw $this->createAccessDeniedException();
    }

    return $this->render('profile.html.twig', ['user' => $user]);
}
```

Or inject `Security` service:

```php
use Symfony\Bundle\SecurityBundle\Security;

class ProfileService
{
    public function __construct(private Security $security) {}

    public function getCurrentUser(): ?UserInterface
    {
        return $this->security->getUser();
    }
}
```

**Q: How do I implement "Login with Google/GitHub"?**

**A:** Use the HWIOAuthBundle or KnpUOAuth2ClientBundle:

```bash
composer require knpuniversity/oauth2-client-bundle
```

Configure OAuth provider and create authenticator following the bundle documentation.

**Q: How do I require authentication for specific routes?**

**A:** Use `#[IsGranted]` attribute:

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/dashboard')]
#[IsGranted('ROLE_ADMIN')]  // Requires ROLE_ADMIN
public function dashboard(): Response
{
    // Only accessible to users with ROLE_ADMIN
}
```

Or configure in `security.yaml`:

```yaml
security:
    access_control:
        - { path: ^/admin, roles: ROLE_ADMIN }
        - { path: ^/profile, roles: ROLE_USER }
```
