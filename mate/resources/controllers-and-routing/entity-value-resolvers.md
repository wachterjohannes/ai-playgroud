---
title: "Entity Value Resolvers"
description: "Automatic entity parameter conversion in Symfony controllers"
symfony_version: "6.4+"
related_topics:
  - base-controller.md
  - attribute-routing.md
  - dependency-injection-in-controllers.md
sources:
  - https://symfony.com/doc/current/doctrine.html#automatically-fetching-objects-entityvalueresolver
  - https://symfony.com/doc/current/controller/value_resolver.html
---

# Concept Overview

Entity Value Resolvers automatically convert route parameters (like `{id}` or `{slug}`) into Doctrine entities, eliminating boilerplate code for fetching entities in controllers.

When you type-hint a Doctrine entity in a controller action, Symfony automatically queries the database and injects the entity instance.

## Best Practices

### 1. Use Entity Type-Hints for Automatic Resolution

**Type-hint entities** to fetch automatically:

```php
use App\Entity\Post;

#[Route('/blog/{id}', name: 'blog_show')]
public function show(Post $post): Response
{
    // $post is automatically fetched by ID
    return $this->render('blog/show.html.twig', ['post' => $post]);
}
```

**Behind the scenes**, Symfony executes:
```php
$post = $entityManager->getRepository(Post::class)->find($id);
```

### 2. Use Custom Properties for Resolution

**Fetch by slug** instead of ID:

```php
#[Route('/blog/{slug}', name: 'blog_show')]
public function show(
    #[MapEntity(expr: 'repository.findOneBy({"slug": slug})')]
    Post $post
): Response {
    return $this->render('blog/show.html.twig', ['post' => $post]);
}
```

Or use entity property mapping:

```php
#[Route('/blog/{slug}', name: 'blog_show')]
public function show(
    #[MapEntity(mapping: ['slug' => 'slug'])]
    Post $post
): Response {
    // Fetches Post where slug = {slug} parameter
}
```

### 3. Handle 404 Automatically

**Entity not found** throws automatic 404:

```php
#[Route('/post/{id}', name: 'post_show')]
public function show(Post $post): Response
{
    // If post with ID not found, automatic 404 response
    return $this->render('post/show.html.twig', ['post' => $post]);
}
```

No need for manual `findOrFail()` checks.

### 4. Use Multiple Entities in One Action

**Resolve multiple entities**:

```php
#[Route('/blog/{postSlug}/comment/{commentId}', name: 'comment_edit')]
public function editComment(
    #[MapEntity(mapping: ['postSlug' => 'slug'])]
    Post $post,
    #[MapEntity(id: 'commentId')]
    Comment $comment
): Response {
    // Both entities auto-resolved
    return $this->render('comment/edit.html.twig', [
        'post' => $post,
        'comment' => $comment,
    ]);
}
```

## Common Pitfalls

### ⚠️ Be Aware of Performance with Relations

Entity resolvers don't eager load relations:

```php
// Post is loaded, but comments are NOT
public function show(Post $post): Response
{
    // This triggers N+1 query if you loop over comments
    foreach ($post->getComments() as $comment) { }
}
```

**Solution**: Use repository method with joins when needed:

```php
public function show(
    int $id,
    PostRepository $repository
): Response {
    $post = $repository->findWithComments($id);
    // ...
}
```

## Further Reading

- [Entity Value Resolver Documentation](https://symfony.com/doc/current/doctrine.html#automatically-fetching-objects-entityvalueresolver)
- [Custom Value Resolvers](https://symfony.com/doc/current/controller/value_resolver.html)
- [Base Controller](base-controller.md)
