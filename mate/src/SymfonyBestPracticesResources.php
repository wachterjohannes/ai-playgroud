<?php

namespace App\Mate;

use Mcp\Capability\Attribute\McpResource;

/**
 * MCP Resources for Symfony Best Practices documentation.
 *
 * Exposes markdown documentation files as individual MCP resources that can be
 * accessed by AI assistants via the MCP protocol.
 */
class SymfonyBestPracticesResources
{
    private const RESOURCE_BASE_PATH = __DIR__ . '/../resources';

    // Project Setup Resources

    #[McpResource(
        uri: 'symfony://best-practices/README',
        name: 'symfony-best-practices-index',
        description: 'Main index and navigation for Symfony best practices knowledge base',
        mimeType: 'text/markdown'
    )]
    public function readme(): string
    {
        return $this->loadMarkdown('README.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/project-setup/directory-structure',
        name: 'directory-structure',
        description: 'Standard Symfony directory organization and file layout best practices',
        mimeType: 'text/markdown'
    )]
    public function directoryStructure(): string
    {
        return $this->loadMarkdown('project-setup/directory-structure.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/project-setup/environment-variables',
        name: 'environment-variables',
        description: 'Managing environment-specific configuration with .env files',
        mimeType: 'text/markdown'
    )]
    public function environmentVariables(): string
    {
        return $this->loadMarkdown('project-setup/environment-variables.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/project-setup/configuration-parameters',
        name: 'configuration-parameters',
        description: 'Defining and using configuration parameters in Symfony',
        mimeType: 'text/markdown'
    )]
    public function configurationParameters(): string
    {
        return $this->loadMarkdown('project-setup/configuration-parameters.md');
    }

    // Dependency Injection Resources

    #[McpResource(
        uri: 'symfony://best-practices/dependency-injection/autowiring',
        name: 'autowiring',
        description: 'Automatic dependency injection using type-hints and constructor injection',
        mimeType: 'text/markdown'
    )]
    public function autowiring(): string
    {
        return $this->loadMarkdown('dependency-injection/autowiring.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/dependency-injection/manual-configuration',
        name: 'manual-configuration',
        description: 'Explicit service definition and configuration in service container',
        mimeType: 'text/markdown'
    )]
    public function manualConfiguration(): string
    {
        return $this->loadMarkdown('dependency-injection/manual-configuration.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/dependency-injection/compiler-passes',
        name: 'compiler-passes',
        description: 'Advanced container manipulation with compiler passes',
        mimeType: 'text/markdown'
    )]
    public function compilerPasses(): string
    {
        return $this->loadMarkdown('dependency-injection/compiler-passes.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/dependency-injection/service-tags',
        name: 'service-tags',
        description: 'Organizing and grouping services using tags',
        mimeType: 'text/markdown'
    )]
    public function serviceTags(): string
    {
        return $this->loadMarkdown('dependency-injection/service-tags.md');
    }

    // Controllers and Routing Resources

    #[McpResource(
        uri: 'symfony://best-practices/controllers-and-routing/base-controller',
        name: 'base-controller',
        description: 'Controller fundamentals using AbstractController in Symfony',
        mimeType: 'text/markdown'
    )]
    public function baseController(): string
    {
        return $this->loadMarkdown('controllers-and-routing/base-controller.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/controllers-and-routing/attribute-routing',
        name: 'attribute-routing',
        description: 'Modern routing configuration using PHP attributes',
        mimeType: 'text/markdown'
    )]
    public function attributeRouting(): string
    {
        return $this->loadMarkdown('controllers-and-routing/attribute-routing.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/controllers-and-routing/dependency-injection-in-controllers',
        name: 'dependency-injection-in-controllers',
        description: 'Injecting services into controllers using constructor and action injection',
        mimeType: 'text/markdown'
    )]
    public function dependencyInjectionInControllers(): string
    {
        return $this->loadMarkdown('controllers-and-routing/dependency-injection-in-controllers.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/controllers-and-routing/entity-value-resolvers',
        name: 'entity-value-resolvers',
        description: 'Automatic entity parameter conversion in controller actions',
        mimeType: 'text/markdown'
    )]
    public function entityValueResolvers(): string
    {
        return $this->loadMarkdown('controllers-and-routing/entity-value-resolvers.md');
    }

    // Security Resources

    #[McpResource(
        uri: 'symfony://best-practices/security/authentication',
        name: 'authentication',
        description: 'User authentication strategies, login forms, and security best practices',
        mimeType: 'text/markdown'
    )]
    public function authentication(): string
    {
        return $this->loadMarkdown('security/authentication.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/security/authorization-voters',
        name: 'authorization-voters',
        description: 'Fine-grained access control with custom voters',
        mimeType: 'text/markdown'
    )]
    public function authorizationVoters(): string
    {
        return $this->loadMarkdown('security/authorization-voters.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/security/firewall-configuration',
        name: 'firewall-configuration',
        description: 'Configuring security firewalls for different application areas',
        mimeType: 'text/markdown'
    )]
    public function firewallConfiguration(): string
    {
        return $this->loadMarkdown('security/firewall-configuration.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/security/csrf-protection',
        name: 'csrf-protection',
        description: 'Cross-Site Request Forgery protection in forms and APIs',
        mimeType: 'text/markdown'
    )]
    public function csrfProtection(): string
    {
        return $this->loadMarkdown('security/csrf-protection.md');
    }

    // Templates and Forms Resources

    #[McpResource(
        uri: 'symfony://best-practices/templates-and-forms/twig-best-practices',
        name: 'twig-best-practices',
        description: 'Template organization, naming conventions, and Twig best practices',
        mimeType: 'text/markdown'
    )]
    public function twigBestPractices(): string
    {
        return $this->loadMarkdown('templates-and-forms/twig-best-practices.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/templates-and-forms/form-classes',
        name: 'form-classes',
        description: 'Creating reusable form classes with Symfony Form component',
        mimeType: 'text/markdown'
    )]
    public function formClasses(): string
    {
        return $this->loadMarkdown('templates-and-forms/form-classes.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/templates-and-forms/form-validation',
        name: 'form-validation',
        description: 'Validation constraints and error handling in Symfony forms',
        mimeType: 'text/markdown'
    )]
    public function formValidation(): string
    {
        return $this->loadMarkdown('templates-and-forms/form-validation.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/templates-and-forms/template-naming-conventions',
        name: 'template-naming-conventions',
        description: 'Organizing and naming Twig templates in Symfony applications',
        mimeType: 'text/markdown'
    )]
    public function templateNamingConventions(): string
    {
        return $this->loadMarkdown('templates-and-forms/template-naming-conventions.md');
    }

    // Testing and Debugging Resources

    #[McpResource(
        uri: 'symfony://best-practices/testing-and-debugging/smoke-testing',
        name: 'smoke-testing',
        description: 'Basic integration tests to verify critical application paths',
        mimeType: 'text/markdown'
    )]
    public function smokeTesting(): string
    {
        return $this->loadMarkdown('testing-and-debugging/smoke-testing.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/testing-and-debugging/phpunit-integration',
        name: 'phpunit-integration',
        description: 'Unit and functional testing with PHPUnit in Symfony',
        mimeType: 'text/markdown'
    )]
    public function phpunitIntegration(): string
    {
        return $this->loadMarkdown('testing-and-debugging/phpunit-integration.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/testing-and-debugging/symfony-profiler',
        name: 'symfony-profiler',
        description: 'Using Web Debug Toolbar and Profiler for debugging',
        mimeType: 'text/markdown'
    )]
    public function symfonyProfiler(): string
    {
        return $this->loadMarkdown('testing-and-debugging/symfony-profiler.md');
    }

    #[McpResource(
        uri: 'symfony://best-practices/testing-and-debugging/blackfire-profiling',
        name: 'blackfire-profiling',
        description: 'Performance profiling and optimization with Blackfire',
        mimeType: 'text/markdown'
    )]
    public function blackfireProfiling(): string
    {
        return $this->loadMarkdown('testing-and-debugging/blackfire-profiling.md');
    }

    /**
     * Load markdown file from resources directory.
     *
     * @param string $relativePath Relative path to markdown file
     * @return string Markdown content
     * @throws \RuntimeException If file not found
     */
    private function loadMarkdown(string $relativePath): string
    {
        $fullPath = self::RESOURCE_BASE_PATH . '/' . $relativePath;

        if (!file_exists($fullPath)) {
            throw new \RuntimeException(sprintf(
                'Markdown resource not found: %s (looking for: %s)',
                $relativePath,
                $fullPath
            ));
        }

        $content = file_get_contents($fullPath);

        if ($content === false) {
            throw new \RuntimeException(sprintf(
                'Failed to read markdown resource: %s',
                $relativePath
            ));
        }

        return $content;
    }
}
