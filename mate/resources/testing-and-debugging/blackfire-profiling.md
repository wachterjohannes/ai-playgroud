---
title: "Blackfire Profiling"
description: "Performance profiling and optimization with Blackfire in Symfony"
symfony_version: "6.4+"
related_topics:
  - symfony-profiler.md
  - phpunit-integration.md
sources:
  - https://blackfire.io/docs/integrations/symfony/index
  - https://symfony.com/doc/current/performance.html
---

# Concept Overview

Blackfire is a production-grade profiler that provides detailed performance insights, including function-level timing, memory usage, and performance recommendations. Unlike Symfony Profiler, Blackfire can safely run in production.

## Best Practices

### 1. Install Blackfire

```bash
# Install Blackfire PHP extension
# See: https://blackfire.io/docs/up-and-running/installation

# Install Symfony integration
composer require --dev blackfire/symfony-http-client
```

### 2. Profile Specific Requests

**Via browser extension** or **CLI**:

```bash
# Profile a URL
blackfire curl https://example.com/blog

# Profile with multiple samples
blackfire --samples=10 curl https://example.com/api/posts
```

### 3. Analyze Bottlenecks

**Blackfire shows**:
- Function call graph (flamegraph)
- Database query time
- I/O wait time
- CPU time vs. wall time
- Memory allocations

**Identify**:
- Slow functions
- N+1 queries
- Unnecessary computations
- Memory leaks

### 4. Compare Profiles

**Compare before/after** optimization:

```bash
# Create baseline profile
blackfire curl https://example.com > baseline.json

# After optimization, compare
blackfire --reference=baseline.json curl https://example.com
```

### 5. Automated Performance Testing

**Add assertions** in tests:

```php
// .blackfire.yaml
tests:
    "Homepage loads quickly":
        path: "/"
        assertions:
            - "main.wall_time < 100ms"
            - "main.memory < 10MB"
            - "metrics.sql.queries.count < 5"
```

## Further Reading

- [Blackfire Documentation](https://blackfire.io/docs/index)
- [Symfony Performance](https://symfony.com/doc/current/performance.html)
- [Symfony Profiler](symfony-profiler.md)
