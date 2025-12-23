---
title: "Smoke Testing"
description: "Basic integration tests to verify critical application paths work"
symfony_version: "6.4+"
related_topics:
  - phpunit-integration.md
  - symfony-profiler.md
sources:
  - https://symfony.com/doc/current/testing.html
  - https://symfony.com/doc/current/best_practices.html#tests
---

# Concept Overview

Smoke testing (also called sanity testing) verifies that critical application features work at a basic level. In Symfony, smoke tests typically check that important URLs return 200 status codes without errors.

These lightweight tests catch major breakages quickly.

## Best Practices

### 1. Test All Public URLs

**Create simple tests** for each route:

```php
// tests/Controller/SmokeTest.php
namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SmokeTest extends WebTestCase
{
    /**
     * @dataProvider urlProvider
     */
    public function testPageIsSuccessful(string $url): void
    {
        $client = self::createClient();
        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
    }

    public function urlProvider(): \Generator
    {
        yield ['/'];
        yield ['/about'];
        yield ['/blog'];
        yield ['/contact'];
        yield ['/api/health'];
    }
}
```

### 2. Test Authenticated Routes

**Login before testing** protected routes:

```php
public function testAdminDashboard(): void
{
    $client = self::createClient();

    // Login as admin
    $userRepository = static::getContainer()->get(UserRepository::class);
    $testUser = $userRepository->findOneByEmail('admin@example.com');
    $client->loginUser($testUser);

    $client->request('GET', '/admin/dashboard');
    $this->assertResponseIsSuccessful();
}
```

### 3. Test Form Submissions

**Submit forms** to verify they process:

```php
public function testContactFormSubmission(): void
{
    $client = self::createClient();
    $crawler = $client->request('GET', '/contact');

    $form = $crawler->selectButton('Send')->form([
        'contact[name]' => 'John Doe',
        'contact[email]' => 'john@example.com',
        'contact[message]' => 'Test message',
    ]);

    $client->submit($form);
    $this->assertResponseRedirects('/contact/success');
}
```

## Further Reading

- [Testing Documentation](https://symfony.com/doc/current/testing.html)
- [PHPUnit Integration](phpunit-integration.md)
