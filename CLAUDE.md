# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a **Symfony 8.0 MCP (Model Context Protocol) Server** playground that provides AI assistants with structured access to Symfony best practices documentation. It's a console-focused application built with the MicroKernel pattern, designed specifically for MCP integration rather than traditional web serving.

## Essential Commands

### Dependency Management
```bash
composer install              # Install dependencies
composer update               # Update dependencies (auto-runs cache:clear and assets:install)
```

### Symfony Console
```bash
php bin/console              # Main CLI entry point
php bin/console list         # List all available commands
php bin/console cache:clear  # Clear application cache
```

### MCP Server
```bash
./vendor/bin/mate serve      # Start MCP server (configured in mcp.json)
./vendor/bin/mate discover   # Discover available MCP tools and resources
```

## Accessing Symfony Best Practices Documentation

### ⚠️ IMPORTANT: Use MCP Tools, Not Direct File Access

**DO NOT** read files in `mate/resources/` directly. Instead, **USE the MCP server tools**:

#### 1. Search Tool: `search-symfony-docs`

Use this tool to search across all Symfony best practices documentation:

```
search-symfony-docs "your search query"
```

**Features**:
- Intelligent relevance scoring
- Category filtering: `project-setup`, `dependency-injection`, `controllers-and-routing`, `security`, `templates-and-forms`, `testing-and-debugging`
- Version filtering: `6.4`, `8.0`
- Returns 200-character context snippets with headings

**Examples**:
```
search-symfony-docs "autowiring"
search-symfony-docs "security" --category="security"
search-symfony-docs "attributes" --version="8.0"
```

#### 2. MCP Resources

Access documentation via URI pattern:
```
symfony://best-practices/{category}/{topic}
```

**Examples**:
- `symfony://best-practices/README`
- `symfony://best-practices/dependency-injection/autowiring`
- `symfony://best-practices/security/authentication`
- `symfony://best-practices/controllers-and-routing/attribute-routing`

**Available Categories**:
- `project-setup` - Directory structure, environment variables, configuration
- `dependency-injection` - Autowiring, manual configuration, compiler passes, service tags
- `controllers-and-routing` - Base controllers, attribute routing, DI in controllers, entity value resolvers
- `security` - Authentication, authorization voters, firewall configuration, CSRF protection
- `templates-and-forms` - Twig best practices, form classes, validation, naming conventions
- `testing-and-debugging` - Smoke testing, PHPUnit, Symfony Profiler, Blackfire profiling

**Why use MCP tools?**
- Proper indexing and search functionality
- Relevance scoring for better results
- Version and category filtering
- Consistent access pattern
- Context extraction for quick reference

## Architecture Overview

### MicroKernel Pattern
- Minimal Symfony setup using `MicroKernelTrait` in `src/Kernel.php`
- Only `FrameworkBundle` enabled (see `config/bundles.php`)
- Console-first application - **no HTTP routes configured**
- Designed for CLI and programmatic/MCP usage

### MCP Integration Architecture

This project has **two MCP components**:

1. **Search Tool** (`mate/src/SymfonyDocsSearchTool.php`)
   - Marked with `#[McpTool]` attribute
   - Implements intelligent search with relevance scoring
   - Parses YAML frontmatter for metadata
   - Extracts headings and context snippets
   - Supports category and version filtering

2. **Resource Provider** (`mate/src/SymfonyBestPracticesResources.php`)
   - Marked with `#[McpResource]` attribute
   - Exposes documentation via `symfony://best-practices/*` URIs
   - MIME type: `text/markdown`
   - Maps URIs to filesystem paths in `mate/resources/`

### Directory Structure (Key Locations)

```
mate/                                    # MCP extension (separate from main app)
├── config.php                           # Custom DI configuration
├── extensions.php                       # Extension registry
├── resources/                           # Symfony best practices knowledge base
│   ├── README.md                        # Overview and quick start guide
│   ├── project-setup/                   # 3 documentation files
│   ├── dependency-injection/            # 4 documentation files
│   ├── controllers-and-routing/         # 4 documentation files
│   ├── security/                        # 4 documentation files
│   ├── templates-and-forms/             # 4 documentation files
│   └── testing-and-debugging/           # 4 documentation files
└── src/
    ├── SymfonyDocsSearchTool.php        # MCP search tool implementation
    └── SymfonyBestPracticesResources.php # MCP resource provider

config/                                  # Symfony configuration
├── services.yaml                        # Service container DI config
├── packages/                            # Environment-specific configs
└── routes/                              # Routing config (minimal)

src/
├── Kernel.php                           # MicroKernel implementation
└── Controller/                          # Empty (for future use)
```

### Service Container Configuration

- **Autowiring**: Enabled by default for all services
- **Auto-configuration**: Enabled for `App\` namespace
- **Custom DI**: Override parameters in `mate/config.php` if needed
- **PSR-4 Autoloading**:
  - `App\` → `src/`
  - `App\Mate\` → `mate/src/`
  - `App\Tests\` → `tests/`

## Documentation Structure

Each markdown file in `mate/resources/` includes:

**YAML Frontmatter**:
```yaml
---
category: "dependency-injection"
title: "Autowiring in Symfony"
description: "Automatic service configuration with autowiring"
version: "6.4+"
---
```

**Content**: Best practices, code examples, explanations

**Access Method**: Via MCP tools only (not direct file reads)

## Development Patterns

### Adding New Documentation

1. Create markdown file in `mate/resources/{category}/`
2. Include YAML frontmatter with: `category`, `title`, `description`, `version`
3. Use consistent code formatting
4. Search index auto-rebuilds on changes
5. **Access via MCP tools** (`search-symfony-docs` or resource URIs)

### Extending MCP Tools

1. Create new tool/resource in `mate/src/`
2. Add `#[McpTool]` or `#[McpResource]` attribute
3. Register in `mate/extensions.php` if needed
4. Configure custom services in `mate/config.php` if needed
5. Test with `./vendor/bin/mate discover`

## Technical Constraints

- **PHP 8.4+** required (strict typing, modern features)
- **Symfony 8.0 only** (not backward compatible)
- **No HTTP/web routes** (console application only)
- **MCP protocol** designed for AI assistant integration
- **No database** configured in current setup

## Important Notes

1. **The Symfony best practices tool is critical** - It's the core value of this project
2. Always use MCP tools to access documentation, never read `mate/resources/` files directly
3. This is not a web application - it's a console app with MCP server capabilities
4. The MicroKernel pattern keeps the setup minimal and focused
5. Search functionality includes intelligent relevance scoring and filtering
