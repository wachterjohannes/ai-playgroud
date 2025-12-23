---
title: "PHPUnit Integration"
description: "Unit and functional testing with PHPUnit in Symfony applications"
symfony_version: "6.4+"
related_topics:
  - smoke-testing.md
  - symfony-profiler.md
sources:
  - https://symfony.com/doc/current/testing.html
  - https://symfony.com/doc/current/components/phpunit_bridge.html
---

# Concept Overview

PHPUnit is PHP's standard testing framework. Symfony integrates with PHPUnit to provide testing utilities for unit tests (testing individual classes) and functional tests (testing HTTP requests/responses).

## Best Practices

### 1. Unit Tests for Services

**Test business logic** in isolation:

```php
// tests/Service/CalculatorTest.php
namespace App\Tests\Service;

use App\Service\Calculator;
use PHPUnit\Framework\TestCase;

class CalculatorTest extends TestCase
{
    public function testAdd(): void
    {
        $calculator = new Calculator();
        $result = $calculator->add(2, 3);

        $this->assertSame(5, $result);
    }

    public function testDivideByZeroThrowsException(): void
    {
        $this->expectException(\DivisionByZeroError::class);

        $calculator = new Calculator();
        $calculator->divide(10, 0);
    }
}
```

### 2. Functional Tests for Controllers

**Test complete HTTP requests**:

```php
// tests/Controller/BlogControllerTest.php
namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BlogControllerTest extends WebTestCase
{
    public function testBlogIndex(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/blog');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Blog');
        $this->assertCount(10, $crawler->filter('.post-item'));
    }

    public function testBlogPostNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/blog/999999');

        $this->assertResponseStatusCodeSame(404);
    }
}
```

### 3. Test with Database

**Use test database**:

```php
class PostRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->entityManager = $kernel->getContainer()
            ->get('doctrine')
            ->getManager();
    }

    public function testFindPublishedPosts(): void
    {
        $repository = $this->entityManager->getRepository(Post::class);
        $posts = $repository->findPublished();

        $this->assertCount(5, $posts);
        foreach ($posts as $post) {
            $this->assertTrue($post->isPublished());
        }
    }
}
```

### 4. Run Tests

```bash
# Run all tests
php bin/phpunit

# Run specific test file
php bin/phpunit tests/Service/CalculatorTest.php

# Run tests with coverage
php bin/phpunit --coverage-html coverage/
```

## Further Reading

- [Testing Documentation](https://symfony.com/doc/current/testing.html)
- [PHPUnit Bridge Component](https://symfony.com/doc/current/components/phpunit_bridge.html)
- [Smoke Testing](smoke-testing.md)
