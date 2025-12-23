---
title: "Template Naming Conventions"
description: "Organizing and naming Twig templates in Symfony applications"
symfony_version: "6.4+"
related_topics:
  - twig-best-practices.md
  - form-classes.md
  - ../controllers-and-routing/base-controller.md
sources:
  - https://symfony.com/doc/current/best_practices.html#templates
  - https://symfony.com/doc/current/templates.html#template-naming
---

# Concept Overview

Consistent template naming and organization improves maintainability and helps developers quickly locate templates. Symfony recommends organizing templates by controller/feature and using snake_case for file names.

## Best Practices

### 1. Use Snake Case for Template Names

**Name templates** with snake_case:

```
templates/
├── base.html.twig
├── blog/
│   ├── index.html.twig
│   ├── show.html.twig
│   ├── edit_form.html.twig
│   └── _post_item.html.twig
├── user/
│   ├── profile.html.twig
│   └── edit_profile.html.twig
└── admin/
    ├── dashboard.html.twig
    └── user_list.html.twig
```

### 2. Prefix Partials with Underscore

**Partial templates** (includes) start with `_`:

```
templates/blog/
├── index.html.twig
├── _post_item.html.twig     # Partial
├── _sidebar.html.twig        # Partial
└── _pagination.html.twig     # Partial
```

**Usage**:

```twig
{% include 'blog/_post_item.html.twig' with {'post': post} %}
```

### 3. Organize by Feature/Controller

**Mirror controller structure**:

```
src/Controller/
├── BlogController.php
├── UserController.php
└── Admin/
    └── DashboardController.php

templates/
├── blog/           # BlogController templates
├── user/           # UserController templates
└── admin/          # Admin templates
    └── dashboard/
```

### 4. Use Consistent Naming Patterns

**CRUD operations**:
- `index.html.twig` - List view
- `show.html.twig` - Detail view
- `new.html.twig` - Create form
- `edit.html.twig` - Edit form

**Forms**:
- `_form.html.twig` - Reusable form partial

## Further Reading

- [Template Best Practices](https://symfony.com/doc/current/best_practices.html#templates)
- [Twig Best Practices](twig-best-practices.md)
