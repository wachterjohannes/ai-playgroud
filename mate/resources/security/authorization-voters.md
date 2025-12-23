---
title: "Authorization Voters"
description: "Fine-grained access control with custom voters in Symfony Security"
symfony_version: "6.4+"
related_topics:
  - authentication.md
  - firewall-configuration.md
  - csrf-protection.md
sources:
  - https://symfony.com/doc/current/security/voters.html
  - https://symfony.com/doc/current/components/security/authorization.html
---

# Concept Overview

Voters implement fine-grained authorization logic beyond simple role checks. They decide whether a user can perform a specific action (like 'edit', 'delete', 'publish') on a specific object (like a blog post).

Voters are called by Symfony's authorization checker and vote on whether access should be granted, denied, or abstained.

## Best Practices

### 1. Create Voters for Domain-Specific Permissions

**Create a voter** for complex authorization:

```php
// src/Security/Voter/PostVoter.php
namespace App\Security\Voter;

use App\Entity\Post;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class PostVoter extends Voter
{
    public const EDIT = 'POST_EDIT';
    public const DELETE = 'POST_DELETE';
    public const PUBLISH = 'POST_PUBLISH';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE, self::PUBLISH])
            && $subject instanceof Post;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token
    ): bool {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false; // User must be logged in
        }

        /** @var Post $post */
        $post = $subject;

        return match ($attribute) {
            self::EDIT => $this->canEdit($post, $user),
            self::DELETE => $this->canDelete($post, $user),
            self::PUBLISH => $this->canPublish($post, $user),
            default => false,
        };
    }

    private function canEdit(Post $post, User $user): bool
    {
        // Author or admin can edit
        return $user === $post->getAuthor() || in_array('ROLE_ADMIN', $user->getRoles());
    }

    private function canDelete(Post $post, User $user): bool
    {
        // Only admin can delete
        return in_array('ROLE_ADMIN', $user->getRoles());
    }

    private function canPublish(Post $post, User $user): bool
    {
        // Author or editor can publish
        return $user === $post->getAuthor()
            || in_array('ROLE_EDITOR', $user->getRoles());
    }
}
```

### 2. Use Voters in Controllers

**Check permissions** with `isGranted()`:

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PostController extends AbstractController
{
    #[Route('/post/{id}/edit', name: 'post_edit')]
    #[IsGranted('POST_EDIT', 'post')]  // Attribute on method
    public function edit(Post $post): Response
    {
        // User is guaranteed to have POST_EDIT permission
        return $this->render('post/edit.html.twig', ['post' => $post]);
    }

    #[Route('/post/{id}/delete', name: 'post_delete')]
    public function delete(Post $post): Response
    {
        // Manual check with exception
        $this->denyAccessUnlessGranted('POST_DELETE', $post);

        // Or check without exception
        if (!$this->isGranted('POST_DELETE', $post)) {
            $this->addFlash('error', 'You cannot delete this post');
            return $this->redirectToRoute('blog_index');
        }

        // Delete logic...
    }
}
```

### 3. Use in Twig Templates

**Conditionally render** based on permissions:

```twig
{% if is_granted('POST_EDIT', post) %}
    <a href="{{ path('post_edit', {'id': post.id}) }}">Edit</a>
{% endif %}

{% if is_granted('POST_DELETE', post) %}
    <a href="{{ path('post_delete', {'id': post.id}) }}">Delete</a>
{% endif %}
```

## Common Pitfalls

### ⚠️ Always Check User is Authenticated

Voters receive `null` for anonymous users:

```php
protected function voteOnAttribute(...): bool
{
    $user = $token->getUser();

    if (!$user instanceof User) {
        return false; // Always check!
    }

    // ...
}
```

### ⚠️ Use Specific Attribute Names

Avoid generic names:

```php
// ❌ Bad - too generic
public const VIEW = 'view';
public const EDIT = 'edit';
```

```php
// ✅ Good - specific to entity
public const POST_VIEW = 'POST_VIEW';
public const POST_EDIT = 'POST_EDIT';
```

## Further Reading

- [Voters Documentation](https://symfony.com/doc/current/security/voters.html)
- [Authentication](authentication.md)
- [Firewall Configuration](firewall-configuration.md)
