---
title: "Dependency Injection in Controllers"
description: "Injecting services into Symfony controllers using constructor and action injection"
symfony_version: "6.4+"
related_topics:
  - base-controller.md
  - attribute-routing.md
  - ../dependency-injection/autowiring.md
sources:
  - https://symfony.com/doc/current/controller/service.html
  - https://symfony.com/doc/current/best_practices.html#controllers
---

# Concept Overview

Symfony controllers support both constructor injection (for dependencies used across multiple actions) and action injection (for dependencies used in a single action). This flexibility allows you to write clean, testable controllers without service locator anti-patterns.

## Best Practices

### 1. Use Constructor Injection for Shared Dependencies

**Inject services** used by multiple actions:

```php
use App\Repository\PostRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class BlogController extends AbstractController
{
    public function __construct(
        private PostRepository $postRepository
    ) {
    }

    #[Route('/blog', name: 'blog_index')]
    public function index(): Response
    {
        $posts = $this->postRepository->findAll();
        return $this->render('blog/index.html.twig', ['posts' => $posts]);
    }

    #[Route('/blog/{id}', name: 'blog_show')]
    public function show(int $id): Response
    {
        $post = $this->postRepository->find($id);
        return $this->render('blog/show.html.twig', ['post' => $post]);
    }
}
```

### 2. Use Action Injection for Single-Use Dependencies

**Inject directly into action methods**:

```php
#[Route('/report', name: 'generate_report')]
public function generateReport(ReportGenerator $generator): Response
{
    $report = $generator->generate();
    return $this->render('report.html.twig', ['report' => $report]);
}
```

### 3. Combine with Request and Entity Parameters

**Mix service, request, and entity injection**:

```php
#[Route('/post/{id}/comment', name: 'post_comment', methods: ['POST'])]
public function addComment(
    Post $post,                          // Entity auto-resolved
    Request $request,                    // Request object
    CommentManager $commentManager,      // Injected service
    EntityManagerInterface $em           // Injected service
): Response {
    $comment = $commentManager->createFromRequest($request, $post);
    $em->persist($comment);
    $em->flush();

    return $this->redirectToRoute('blog_show', ['id' => $post->getId()]);
}
```

## Common Pitfalls

### ⚠️ Don't Inject the Container

**Avoid** injecting `ContainerInterface`:

```php
// ❌ Bad
public function __construct(private ContainerInterface $container) {}
```

```php
// ✅ Good
public function __construct(private PostRepository $repository) {}
```

## Further Reading

- [Controllers as Services](https://symfony.com/doc/current/controller/service.html)
- [Base Controller](base-controller.md)
- [Autowiring](../dependency-injection/autowiring.md)
