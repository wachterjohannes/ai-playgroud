---
title: "Base Controller and Controller Fundamentals"
description: "Best practices for creating controllers using AbstractController in Symfony"
symfony_version: "6.4+"
related_topics:
  - attribute-routing.md
  - dependency-injection-in-controllers.md
  - entity-value-resolvers.md
  - ../dependency-injection/autowiring.md
sources:
  - https://symfony.com/doc/current/controller.html
  - https://symfony.com/doc/current/best_practices.html#controllers
  - https://symfony.com/doc/current/controller/service.html
---

# Concept Overview

Controllers are the glue between HTTP requests and your application logic. In Symfony, controllers are PHP callables (typically methods in a class) that process HTTP requests and return HTTP responses.

The `AbstractController` base class provides convenient shortcuts for common controller tasks like rendering templates, redirecting, generating URLs, and accessing services. Controllers should remain thin,delegating business logic to services.

## Best Practices

### 1. Extend AbstractController for Application Controllers

**Always extend** `AbstractController` for your application controllers:

```php
// src/Controller/BlogController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BlogController extends AbstractController
{
    #[Route('/blog', name: 'blog_index')]
    public function index(): Response
    {
        return $this->render('blog/index.html.twig', [
            'posts' => $this->getPosts(),
        ]);
    }
}
```

**Benefits of AbstractController**:
- Helper methods: `render()`, `redirect()`, `addFlash()`, `json()`
- Easy access to services: `$this->getParameter()`, `$this->getDoctrine()` (deprecated in 6.4+)
- Form handling: `$this->createForm()`, `$this->createFormBuilder()`
- Security shortcuts: `$this->isGranted()`, `$this->denyAccessUnlessGranted()`

### 2. Keep Controllers Thin - Delegate to Services

**Controllers should coordinate**, not implement business logic:

```php
// ❌ Bad - business logic in controller
class ProductController extends AbstractController
{
    #[Route('/product/{id}/purchase', name: 'product_purchase')]
    public function purchase(Product $product, EntityManagerInterface $em): Response
    {
        // Business logic in controller - BAD!
        if ($product->getStock() < 1) {
            throw new \Exception('Out of stock');
        }

        $product->setStock($product->getStock() - 1);
        $product->setSales($product->getSales() + 1);

        $em->flush();

        return $this->redirectToRoute('purchase_confirmation');
    }
}
```

```php
// ✅ Good - delegate to service
class ProductController extends AbstractController
{
    public function __construct(
        private PurchaseService $purchaseService
    ) {
    }

    #[Route('/product/{id}/purchase', name: 'product_purchase')]
    public function purchase(Product $product): Response
    {
        $this->purchaseService->processPurchase($product);

        return $this->redirectToRoute('purchase_confirmation');
    }
}
```

**Why?**
- Business logic is reusable (commands, APIs, other controllers)
- Easier to test (unit test service, not controller)
- Single Responsibility Principle
- Controllers focus on HTTP concerns

### 3. Use Type-Hinted Parameters with Autowiring

**Inject services via constructor** and use method parameters for request data:

```php
use App\Repository\PostRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class BlogController extends AbstractController
{
    // Inject services via constructor
    public function __construct(
        private PostRepository $postRepository
    ) {
    }

    #[Route('/blog', name: 'blog_index')]
    public function index(Request $request): Response  // Request from method parameter
    {
        $page = $request->query->getInt('page', 1);
        $posts = $this->postRepository->findAllPaginated($page);

        return $this->render('blog/index.html.twig', [
            'posts' => $posts,
        ]);
    }
}
```

**What can be type-hinted in method parameters?**
- `Request` - HTTP request object
- Entities - auto-converted via Entity Value Resolver
- Form objects (less common)
- Custom value resolvers

### 4. Use Attribute Routing

**Define routes with `#[Route]` attributes** directly on controller methods:

```php
use Symfony\Component\Routing\Attribute\Route;

#[Route('/blog')]  // Route prefix for all methods
class BlogController extends AbstractController
{
    #[Route('', name: 'blog_index')]  // /blog
    public function index(): Response
    {
        // ...
    }

    #[Route('/{slug}', name: 'blog_show')]  // /blog/my-post-slug
    public function show(Post $post): Response  // Entity auto-resolved
    {
        return $this->render('blog/show.html.twig', [
            'post' => $post,
        ]);
    }

    #[Route('/new', name: 'blog_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        // ...
    }
}
```

**Advantages**:
- Routes defined next to code (easier to maintain)
- IDE autocomplete for route names
- Type-safe route parameters

### 5. Return Response Objects

**Controllers must return** `Symfony\Component\HttpFoundation\Response` or a subclass:

```php
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;

class ApiController extends AbstractController
{
    #[Route('/api/posts', name: 'api_posts')]
    public function posts(): JsonResponse  // JSON response
    {
        return $this->json([
            'posts' => $this->postRepository->findAll(),
        ]);
    }

    #[Route('/redirect', name: 'redirect_example')]
    public function redirect(): RedirectResponse  // Redirect response
    {
        return $this->redirectToRoute('blog_index');
    }

    #[Route('/download', name: 'download')]
    public function download(): Response  // File download
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/public/files/document.pdf';

        return $this->file($filePath);  // Helper from AbstractController
    }
}
```

## Common Pitfalls

### ⚠️ Don't Make Controllers Services Without Reason

**Modern Symfony controllers are services by default**, but avoid **manually registering** them if using `AbstractController`:

```yaml
# ❌ Not needed - controllers are auto-registered
services:
    App\Controller\BlogController:
        tags: ['controller.service_arguments']
```

**Default autowiring** in `config/services.yaml` handles this:

```yaml
# ✅ Good - this is enough
services:
    _defaults:
        autowire: true
        autoconfigure: true

    App\:
        resource: '../src/'
        exclude:
            - '../src/Entity/'
            - '../src/Kernel.php'
```

### ⚠️ Avoid Fetching Services from Container Directly

**Don't use** `$this->container->get()` or inject `ContainerInterface`:

```php
// ❌ Bad - service locator pattern
use Symfony\Component\DependencyInjection\ContainerInterface;

class BlogController extends AbstractController
{
    public function index(ContainerInterface $container): Response
    {
        $posts = $container->get(PostRepository::class)->findAll();
        // ...
    }
}
```

```php
// ✅ Good - constructor injection
class BlogController extends AbstractController
{
    public function __construct(
        private PostRepository $postRepository
    ) {
    }

    public function index(): Response
    {
        $posts = $this->postRepository->findAll();
        // ...
    }
}
```

**Exception**: You **can** use `$this->getParameter()` from `AbstractController` for configuration parameters.

### ⚠️ Don't Render Views from Services

**View rendering** belongs in controllers, not services:

```php
// ❌ Bad - service rendering template
class NewsletterService
{
    public function __construct(
        private Environment $twig  // Twig injected in service
    ) {
    }

    public function send(): string
    {
        return $this->twig->render('emails/newsletter.html.twig');
    }
}
```

```php
// ✅ Good - controller renders, service handles logic
class NewsletterService
{
    public function send(string $htmlContent): void
    {
        // Send email with provided HTML content
    }
}

class NewsletterController extends AbstractController
{
    public function send(NewsletterService $service): Response
    {
        $html = $this->render View('emails/newsletter.html.twig');
        $service->send($html);

        return $this->redirectToRoute('newsletter_sent');
    }
}
```

## Version-Specific Notes

### Symfony 6.4+
- `AbstractController::getDoctrine()` is deprecated - inject `EntityManagerInterface` instead
- Attribute routing is standard (`#[Route]`)
- Entity Value Resolver enabled by default for route parameters

### Symfony 8.0+
- Native PHP 8.2+ features encouraged (readonly properties, DNF types)
- AssetMapper integration via `$this->asset()` helper
- Improved type hints in AbstractController methods

**Example - inject EntityManager directly**:

```php
// Symfony 6.4+ / 8.0
use Doctrine\ORM\EntityManagerInterface;

class ProductController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager  // Direct injection
    ) {
    }

    public function save(): Response
    {
        // Use $this->entityManager instead of $this->getDoctrine()
        $this->entityManager->flush();
    }
}
```

## Further Reading

- [Symfony Controller Documentation](https://symfony.com/doc/current/controller.html)
- [Controller Best Practices](https://symfony.com/doc/current/best_practices.html#controllers)
- [Attribute Routing](attribute-routing.md)
- [Dependency Injection in Controllers](dependency-injection-in-controllers.md)
- [Services vs Controllers](https://symfony.com/doc/current/controller/service.html)

## FAQ/Examples

**Q: When should I NOT extend AbstractController?**

**A:** When you need a **pure service controller** with no framework shortcuts:

```php
use Symfony\Component\HttpFoundation\Response;

class ApiController  // No base class
{
    public function __construct(
        private PostRepository $repository,
        private SerializerInterface $serializer
    ) {
    }

    #[Route('/api/posts')]
    public function index(): Response
    {
        $posts = $this->repository->findAll();
        $json = $this->serializer->serialize($posts, 'json');

        return new Response($json, 200, ['Content-Type' => 'application/json']);
    }
}
```

This is **rare** - most controllers benefit from `AbstractController` helpers.

**Q: How do I access the current user in a controller?**

**A:** Use `$this->getUser()` from `AbstractController`:

```php
use Symfony\Component\Security\Core\User\UserInterface;

#[Route('/profile', name: 'user_profile')]
public function profile(): Response
{
    /** @var UserInterface $user */
    $user = $this->getUser();

    if (!$user) {
        throw $this->createAccessDeniedException('You must be logged in');
    }

    return $this->render('profile/show.html.twig', [
        'user' => $user,
    ]);
}
```

Or use `#[IsGranted]` attribute to enforce authentication:

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/profile')]
#[IsGranted('ROLE_USER')]  // Auto-denies if not logged in
public function profile(): Response
{
    $user = $this->getUser();  // Guaranteed to be authenticated

    return $this->render('profile/show.html.twig', [
        'user' => $user,
    ]);
}
```

**Q: Can I have multiple routes on one controller method?**

**A:** Yes, use multiple `#[Route]` attributes:

```php
#[Route('/about', name: 'about')]
#[Route('/about-us', name: 'about_us')]  // Alias route
public function about(): Response
{
    return $this->render('static/about.html.twig');
}
```

All routes point to the same controller action.
