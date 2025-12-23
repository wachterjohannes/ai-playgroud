---
title: "Twig Best Practices"
description: "Template organization, naming conventions, and Twig best practices in Symfony"
symfony_version: "6.4+"
related_topics:
  - form-classes.md
  - template-naming-conventions.md
  - ../controllers-and-routing/base-controller.md
sources:
  - https://symfony.com/doc/current/best_practices.html#templates
  - https://symfony.com/doc/current/templates.html
  - https://twig.symfony.com/doc/3.x/
---

# Concept Overview

Twig is Symfony's default templating engine, providing a clean syntax for creating dynamic HTML. Twig templates are compiled to optimized PHP code, offering both developer-friendly syntax and excellent performance.

Best practices for Twig focus on maintainability, reusability, and security - leveraging Twig's features like template inheritance, blocks, filters, and auto-escaping to create robust view layers.

## Best Practices

### 1. Use Template Inheritance with base.html.twig

**Create a base template** for site-wide layout:

```twig
{# templates/base.html.twig #}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{% block title %}My Application{% endblock %}</title>
    {% block stylesheets %}
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    {% endblock %}
</head>
<body>
    <header>
        {% block header %}
            <nav>{# Navigation #}</nav>
        {% endblock %}
    </header>

    <main>
        {% block body %}{% endblock %}
    </main>

    <footer>
        {% block footer %}
            <p>&copy; {{ 'now'|date('Y') }} My Company</p>
        {% endblock %}
    </footer>

    {% block javascripts %}
        <script src="{{ asset('js/app.js') }}"></script>
    {% endblock %}
</body>
</html>
```

**Extend in child templates**:

```twig
{# templates/blog/show.html.twig #}
{% extends 'base.html.twig' %}

{% block title %}{{ post.title }} - {{ parent() }}{% endblock %}

{% block body %}
    <article>
        <h1>{{ post.title }}</h1>
        <p>{{ post.content }}</p>
    </article>
{% endblock %}
```

### 2. Use Snake Case for Template Names

**Name templates** using snake_case:

```
templates/
├── base.html.twig
├── blog/
│   ├── index.html.twig
│   ├── show.html.twig
│   └── _post_item.html.twig  # Partial with underscore prefix
├── user/
│   ├── profile.html.twig
│   └── edit_profile.html.twig
└── security/
    └── login.html.twig
```

**Render templates** from controllers:

```php
return $this->render('blog/show.html.twig', [
    'post' => $post,
]);
```

### 3. Use Twig Filters and Functions

**Leverage built-in filters** for data formatting:

```twig
{# Date formatting #}
<time>{{ post.publishedAt|date('Y-m-d H:i') }}</time>

{# String manipulation #}
<h2>{{ post.title|upper }}</h2>
<p>{{ post.content|truncate(100) }}</p>

{# Number formatting #}
<span>{{ product.price|number_format(2, '.', ',') }}</span>

{# Default values #}
<p>{{ post.summary|default('No summary available') }}</p>

{# URL encoding #}
<a href="/search?q={{ query|url_encode }}">Search</a>

{# Translation #}
<h1>{{ 'welcome.message'|trans }}</h1>
```

**Use Symfony-specific functions**:

```twig
{# Generate URLs #}
<a href="{{ path('blog_show', {'slug': post.slug}) }}">Read more</a>
<a href="{{ url('blog_show', {'slug': post.slug}) }}">Full URL</a>

{# Asset management #}
<img src="{{ asset('images/logo.png') }}" alt="Logo">

{# Controller rendering #}
{{ render(controller('App\\Controller\\SidebarController::recent')) }}

{# Check if user is granted role #}
{% if is_granted('ROLE_ADMIN') %}
    <a href="{{ path('admin_dashboard') }}">Admin</a>
{% endif %}
```

### 4. Use Includes and Embeds for Reusable Components

**Extract reusable** template parts:

```twig
{# templates/blog/_post_item.html.twig #}
<article class="post-item">
    <h3>{{ post.title }}</h3>
    <p>{{ post.summary }}</p>
    <a href="{{ path('blog_show', {'id': post.id}) }}">Read more</a>
</article>
```

**Include in parent template**:

```twig
{# templates/blog/index.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
    <h1>Blog Posts</h1>

    {% for post in posts %}
        {% include 'blog/_post_item.html.twig' %}
    {% endfor %}
{% endblock %}
```

**Use `with` to pass only specific variables**:

```twig
{% include 'blog/_post_item.html.twig' with {'post': post} only %}
```

### 5. Leverage Auto-Escaping (Never Disable Without Reason)

**Twig auto-escapes** by default - trust it:

```twig
{# ✅ Good - auto-escaped #}
<h1>{{ post.title }}</h1>
{# Automatically prevents XSS: <script>alert('XSS')</script> becomes &lt;script&gt;... #}

{# Use |raw filter ONLY for trusted, pre-sanitized HTML #}
{% if post.htmlContent is defined %}
    {{ post.htmlContent|raw }}
{% endif %}
```

**Escaping strategies** by context:

```twig
{# HTML context - default #}
<div>{{ user.name }}</div>

{# JavaScript context - use json_encode #}
<script>
    const userData = {{ user|json_encode|raw }};
</script>

{# URL context - use url_encode #}
<a href="/search?q={{ query|url_encode }}">Search</a>

{# CSS context - escape manually if needed #}
<style>
    .user-color { color: {{ userColor|e('css') }}; }
</style>
```

## Common Pitfalls

### ⚠️ Don't Put Business Logic in Templates

**Avoid complex logic** in Twig:

```twig
{# ❌ Bad - business logic in template #}
{% set total = 0 %}
{% for item in cart.items %}
    {% set total = total + (item.price * item.quantity * (1 - item.discount / 100)) %}
{% endfor %}
<p>Total: ${{ total }}</p>
```

```twig
{# ✅ Good - logic in controller/service #}
<p>Total: ${{ cart.total }}</p>
```

**Keep templates** focused on presentation, not calculation.

### ⚠️ Don't Use raw Filter on User Input

**Never trust user input** without sanitization:

```twig
{# ❌ Bad - XSS vulnerability #}
<div>{{ comment.text|raw }}</div>
```

```twig
{# ✅ Good - auto-escaped #}
<div>{{ comment.text }}</div>

{# Or sanitize first in PHP #}
<div>{{ comment.sanitizedHtml|raw }}</div>
```

### ⚠️ Avoid Excessive Template Nesting

**Don't over-nest** includes and extends:

```twig
{# ❌ Bad - too many levels #}
base.html.twig
  └─ layout.html.twig
      └─ section.html.twig
          └─ page.html.twig
              └─ content.html.twig  # 5 levels deep!
```

```twig
{# ✅ Good - reasonable nesting #}
base.html.twig
  └─ blog/show.html.twig  # 2 levels
```

**Aim for** 2-3 levels of nesting maximum.

## Version-Specific Notes

### Symfony 6.4+
- Twig 3.x is standard
- `{{ app.user }}` for current user
- `{{ app.request }}` for current request
- Asset Mapper integration: `{{ asset('app.css') }}`

### Symfony 8.0+
- Enhanced Twig component caching
- Improved error messages for template errors
- Better integration with Symfony UX components

**Example - accessing current user**:

```twig
{% if app.user %}
    <p>Welcome, {{ app.user.username }}!</p>
    <a href="{{ path('app_logout') }}">Logout</a>
{% else %}
    <a href="{{ path('app_login') }}">Login</a>
{% endif %}
```

## Further Reading

- [Symfony Templates Documentation](https://symfony.com/doc/current/templates.html)
- [Twig Documentation](https://twig.symfony.com/doc/3.x/)
- [Twig Best Practices](https://symfony.com/doc/current/best_practices.html#templates)
- [Form Classes](form-classes.md)
- [Template Naming Conventions](template-naming-conventions.md)

## FAQ/Examples

**Q: How do I create a custom Twig filter?**

**A:** Create a Twig extension:

```php
// src/Twig/AppExtension.php
namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('price', [$this, 'formatPrice']),
        ];
    }

    public function formatPrice(float $price): string
    {
        return '$' . number_format($price, 2);
    }
}
```

**Use in templates**:

```twig
<span>{{ product.price|price }}</span>
{# Output: $19.99 #}
```

**Q: How do I pass global variables to all templates?**

**A:** Configure in `config/packages/twig.yaml`:

```yaml
twig:
    globals:
        app_name: '%env(APP_NAME)%'
        ga_tracking_id: '%env(GA_TRACKING_ID)%'
```

**Use in any template**:

```twig
<title>{{ page_title }} - {{ app_name }}</title>
```

**Q: How do I debug variables in Twig?**

**A:** Use the `dump()` function:

```twig
{# Dump single variable #}
{{ dump(post) }}

{# Dump all variables #}
{{ dump() }}
```

**Note**: Only works when `debug: true` in `config/packages/twig.yaml`.

**Q: How do I loop with a counter?**

**A:** Use Twig's `loop` variable:

```twig
{% for post in posts %}
    <p>{{ loop.index }}. {{ post.title }}</p>  {# 1-indexed #}
    <p>Item {{ loop.index0 }} of {{ loop.length }}</p>  {# 0-indexed #}

    {% if loop.first %}<div>First item</div>{% endif %}
    {% if loop.last %}<div>Last item</div>{% endif %}
{% endfor %}
```
