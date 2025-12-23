---
title: "Attribute-Based Routing in Symfony"
description: "Modern routing configuration using PHP attributes for controllers and routes"
symfony_version: "6.4+"
related_topics:
  - base-controller.md
  - dependency-injection-in-controllers.md
  - entity-value-resolvers.md
sources:
  - https://symfony.com/doc/current/routing.html#creating-routes-as-attributes
  - https://symfony.com/doc/current/routing.html
  - https://symfony.com/doc/current/best_practices.html#use-attributes-to-define-the-routing-configuration
---

# Concept Overview

Attribute routing allows you to define routes directly in controller methods using PHP `#[Route]` attributes. This approach keeps routing configuration close to the code it affects, improving maintainability and enabling IDE autocomplete.

Symfony 6+ uses attributes as the default routing method, replacing the older annotation-based approach while maintaining the same functionality with cleaner PHP 8+ syntax.

## Best Practices

### 1. Use Attributes for Route Definitions

**Define routes** directly on controller methods:

```php
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;

class BlogController extends AbstractController
{
    #[Route('/blog', name: 'blog_index')]
    public function index(): Response
    {
        return $this->render('blog/index.html.twig');
    }

    #[Route('/blog/{slug}', name: 'blog_show')]
    public function show(string $slug): Response
    {
        return $this->render('blog/show.html.twig', [
            'slug' => $slug,
        ]);
    }
}
```

**Benefits**:
- Routes defined next to controller logic
- IDE support for route names and parameters
- No separate routing files to maintain
- Type-safe route generation

### 2. Use Route Prefixes on Controller Classes

**Apply prefixes** to avoid repetition:

```php
#[Route('/admin')]  // Prefix for all routes in this controller
class AdminController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard')]  // /admin/dashboard
    public function dashboard(): Response { }

    #[Route('/users', name: 'admin_users')]  // /admin/users
    public function users(): Response { }

    #[Route('/settings', name: 'admin_settings')]  // /admin/settings
    public function settings(): Response { }
}
```

**Combine with requirements**:

```php
#[Route('/api', defaults: ['_format' => 'json'])]
class ApiController extends AbstractController
{
    #[Route('/users', name: 'api_users')]  // /api/users (defaults to JSON)
    public function users(): JsonResponse { }
}
```

### 3. Use Named Routes for URL Generation

**Always name routes** for use in templates and redirects:

```php
#[Route('/blog/{id}', name: 'blog_show')]  // Named route
public function show(int $id): Response
{
    // Generate URL using route name
    $url = $this->generateUrl('blog_show', ['id' => 123]);
    // Result: /blog/123

    // Or redirect using route name
    return $this->redirectToRoute('blog_show', ['id' => $id]);
}
```

**In Twig templates**:

```twig
{# Generate URL from route name #}
<a href="{{ path('blog_show', {'id': post.id}) }}">Read more</a>

{# Absolute URL #}
<a href="{{ url('blog_show', {'id': post.id}) }}">
    {# Result: https://example.com/blog/123 #}
</a>
```

**Naming convention**: Use namespace-like naming:
- `blog_index`, `blog_show`, `blog_new`, `blog_edit`
- `admin_user_index`, `admin_user_edit`
- `api_product_list`, `api_product_detail`

### 4. Constrain Route Parameters with Requirements

**Add validation** to route parameters:

```php
use Symfony\Component\Routing\Requirement\Requirement;

class BlogController extends AbstractController
{
    // Numeric ID only
    #[Route('/blog/{id}', name: 'blog_show', requirements: ['id' => '\d+'])]
    public function show(int $id): Response { }

    // Slug with letters, numbers, hyphens
    #[Route('/post/{slug}', name: 'post_show', requirements: ['slug' => '[a-z0-9\-]+'])]
    public function showBySlug(string $slug): Response { }

    // Using Requirement enum (Symfony 7+)
    #[Route('/year/{year}', requirements: ['year' => Requirement::DIGITS])]
    public function archive(int $year): Response { }

    // Date format
    #[Route('/archive/{date}', requirements: ['date' => '\d{4}-\d{2}-\d{2}'])]
    public function archiveByDate(string $date): Response { }
}
```

**Benefits**:
- 404 for invalid parameters (before controller execution)
- Self-documenting constraints
- Better route matching (avoids conflicts)

### 5. Use HTTP Method Constraints

**Restrict routes** to specific HTTP methods:

```php
class PostController extends AbstractController
{
    #[Route('/post/new', name: 'post_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            // Handle form submission
        }
        // Show form (GET)
    }

    #[Route('/post/{id}', name: 'post_delete', methods: ['DELETE'])]
    public function delete(int $id): Response
    {
        // Only DELETE requests allowed
    }

    #[Route('/api/posts', name: 'api_posts_create', methods: ['POST'])]
    public function create(): JsonResponse
    {
        // Only POST requests allowed
    }
}
```

**REST API pattern**:

```php
#[Route('/api/products')]
class ProductApiController extends AbstractController
{
    #[Route('', name: 'api_product_list', methods: ['GET'])]
    public function list(): JsonResponse { }

    #[Route('', name: 'api_product_create', methods: ['POST'])]
    public function create(): JsonResponse { }

    #[Route('/{id}', name: 'api_product_show', methods: ['GET'])]
    public function show(int $id): JsonResponse { }

    #[Route('/{id}', name: 'api_product_update', methods: ['PUT', 'PATCH'])]
    public function update(int $id): JsonResponse { }

    #[Route('/{id}', name: 'api_product_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse { }
}
```

## Common Pitfalls

### ⚠️ Don't Create Route Conflicts

**Avoid overlapping routes**:

```php
// ❌ Bad - ambiguous routes
#[Route('/blog/{slug}', name: 'blog_show')]  // Matches: /blog/anything
public function show(string $slug): Response { }

#[Route('/blog/new', name: 'blog_new')]  // Conflict! Never matches (above catches it)
public function new(): Response { }
```

```php
// ✅ Good - specific routes first
#[Route('/blog/new', name: 'blog_new')]  // Specific route first
public function new(): Response { }

#[Route('/blog/{slug}', name: 'blog_show')]  // Generic route last
public function show(string $slug): Response { }
```

**Or use requirements** to avoid conflicts:

```php
#[Route('/blog/{slug}', name: 'blog_show', requirements: ['slug' => '[a-z0-9\-]+'])]
public function show(string $slug): Response { }

#[Route('/blog/new', name: 'blog_new')]  // "new" won't match [a-z0-9\-]+ pattern
public function new(): Response { }
```

### ⚠️ Don't Forget Trailing Slashes

**Be consistent** with trailing slashes:

```php
#[Route('/blog', name: 'blog_index')]  // Matches: /blog (not /blog/)
public function index(): Response { }
```

Symfony **automatically redirects** `/blog/` to `/blog` by default, but be aware of this behavior.

**To disable redirect**, configure:

```yaml
# config/packages/routing.yaml
framework:
    routing:
        strict_requirements: true
```

### ⚠️ Avoid Mixing Routing Configurations

**Don't mix** attribute and YAML routing for the same controllers:

```php
// ❌ Bad - route defined in both attribute AND routes.yaml
#[Route('/blog', name: 'blog_index')]
public function index(): Response { }
```

```yaml
# config/routes.yaml (redundant!)
blog_index:
    path: /blog
    controller: App\Controller\BlogController::index
```

**Stick to one method**: Use attributes for application controllers, YAML/PHP only for special cases (like when importing third-party routes).

## Version-Specific Notes

### Symfony 6.4+
- Full PHP 8 attribute support
- `requirements` parameter uses simple arrays
- Method constraints via `methods` parameter

### Symfony 7+/8.0+
- `Requirement` enum for common patterns:
  - `Requirement::DIGITS` - numeric only
  - `Requirement::ALPHA` - letters only
  - `Requirement::UUID` - UUID v4 format

```php
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/product/{id}', requirements: ['id' => Requirement::DIGITS])]
#[Route('/user/{uuid}', requirements: ['uuid' => Requirement::UUID_V4])]
```

## Further Reading

- [Routing Documentation](https://symfony.com/doc/current/routing.html)
- [Attribute Routing](https://symfony.com/doc/current/routing.html#creating-routes-as-attributes)
- [Routing Requirements](https://symfony.com/doc/current/routing/requirements.html)
- [Base Controller](base-controller.md)
- [Entity Value Resolvers](entity-value-resolvers.md)

## FAQ/Examples

**Q: How do I create a route with optional parameters?**

**A:** Use default values:

```php
#[Route('/blog/{page}', name: 'blog_index', requirements: ['page' => '\d+'])]
public function index(int $page = 1): Response
{
    // $page defaults to 1 if not provided
    // Matches: /blog (page=1), /blog/2, /blog/3, etc.
}
```

**Q: Can I group routes with middleware or security?**

**A:** Yes, use attributes at class level:

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]  // All routes require ROLE_ADMIN
class AdminController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard')]
    public function dashboard(): Response { }  // Requires ROLE_ADMIN

    #[Route('/users', name: 'admin_users')]
    public function users(): Response { }  // Requires ROLE_ADMIN
}
```

**Q: How do I create multilingual routes?**

**A:** Use locale parameter with requirements:

```php
#[Route('/{_locale}/blog', name: 'blog_index', requirements: ['_locale' => 'en|fr|de'])]
public function index(string $_locale): Response
{
    // Matches: /en/blog, /fr/blog, /de/blog
    // $_locale automatically set in request
}
```

Or configure default locale:

```php
#[Route('/{_locale}/about', name: 'about', requirements: [
    '_locale' => 'en|fr|de'
], defaults: ['_locale' => 'en'])]
public function about(): Response
{
    // /about redirects to /en/about
}
```
