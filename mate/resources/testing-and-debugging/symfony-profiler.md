---
title: "Symfony Profiler"
description: "Using the Symfony Web Debug Toolbar and Profiler for debugging and optimization"
symfony_version: "6.4+"
related_topics:
  - smoke-testing.md
  - phpunit-integration.md
  - blackfire-profiling.md
sources:
  - https://symfony.com/doc/current/profiler.html
  - https://symfony.com/doc/current/reference/configuration/web_profiler.html
---

# Concept Overview

The Symfony Profiler is a development tool that collects detailed information about every HTTP request. The Web Debug Toolbar appears at the bottom of pages in dev mode, providing quick access to profiling data.

## Best Practices

### 1. Enable Profiler in Development Only

**Enabled by default** in dev environment:

```yaml
# config/packages/dev/web_profiler.yaml
web_profiler:
    toolbar: true
    intercept_redirects: false

framework:
    profiler:
        only_exceptions: false
        collect_serializer_data: true
```

**Disabled in production** automatically.

### 2. Use Toolbar Panels

**Key panels**:
- **Request/Response** - HTTP details, session data
- **Performance** - Execution time, memory usage
- **Database** - Queries, execution time, duplicates
- **Cache** - Cache hits/misses
- **Twig** - Template rendering time
- **Security** - User authentication status
- **Logs** - Application logs
- **Events** - Dispatched events

### 3. Analyze Database Queries

**Find slow queries** in Database panel:
- View all executed queries
- Identify duplicate queries (N+1 problem)
- See execution time per query
- Check for missing indexes

### 4. Access Profiler Programmatically

**In tests**:

```php
$client = static::createClient();
$client->request('GET', '/blog');

// Enable profiler
$client->enableProfiler();

// Get profiler data
$profile = $client->getProfile();
$dbCollector = $profile->getCollector('db');

$this->assertLessThan(10, $dbCollector->getQueryCount());
```

### 5. Custom Profiler Data

**Create data collector**:

```php
// src/DataCollector/MyCollector.php
namespace App\DataCollector;

use Symfony\Component\HttpKernel\DataCollector\DataCollector;

class MyCollector extends DataCollector
{
    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        $this->data = [
            'method' => $request->getMethod(),
            'uri' => $request->getUri(),
        ];
    }

    public function getName(): string
    {
        return 'app.my_collector';
    }
}
```

## Further Reading

- [Profiler Documentation](https://symfony.com/doc/current/profiler.html)
- [Creating Data Collectors](https://symfony.com/doc/current/profiler/data_collector.html)
- [Blackfire Profiling](blackfire-profiling.md)
