<?php

namespace App\Mate;

use Mcp\Capability\Attribute\McpTool;
use Symfony\Component\Yaml\Yaml;

/**
 * MCP Search Tool for Symfony Best Practices documentation.
 *
 * Provides intelligent search functionality with YAML frontmatter parsing,
 * relevance scoring, category filtering, and version filtering.
 */
class SymfonyDocsSearchTool
{
    private const RESOURCE_BASE_PATH = __DIR__ . '/../resources';

    /** @var array<string, mixed>|null Cached search index */
    private static ?array $searchIndex = null;

    /**
     * Search Symfony best practices documentation.
     *
     * Searches across titles, descriptions, content, and headings with relevance scoring.
     * Results can be filtered by category and Symfony version.
     *
     * @param string $query Search query (keywords to search for)
     * @param string|null $category Optional category filter (e.g., 'dependency-injection', 'security')
     * @param string|null $version Optional Symfony version filter (e.g., '8.0', '6.4')
     * @return array<int, array<string, mixed>> Array of matching documents with relevance scores
     */
    #[McpTool(name: 'search-symfony-docs')]
    public function searchDocs(string $query, ?string $category = null, ?string $version = null): array
    {
        $query = trim($query);
        if (empty($query)) {
            return [];
        }

        $results = [];
        $files = $this->getSearchIndex();
        $queryLower = mb_strtolower($query);
        $keywords = preg_split('/\s+/', $queryLower);

        foreach ($files as $file) {
            // Apply category filter
            if ($category !== null && $file['category'] !== $category) {
                continue;
            }

            // Apply version filter
            if ($version !== null && !$this->matchesVersion($file['metadata']['symfony_version'] ?? '', $version)) {
                continue;
            }

            $score = $this->calculateRelevance($file, $queryLower, $keywords);

            if ($score > 0) {
                $results[] = [
                    'title' => $file['metadata']['title'] ?? 'Untitled',
                    'description' => $file['metadata']['description'] ?? '',
                    'uri' => $file['uri'],
                    'category' => $file['category'],
                    'symfony_version' => $file['metadata']['symfony_version'] ?? '',
                    'relevance_score' => $score,
                    'context' => $this->extractContext($file['content'], $queryLower, $keywords),
                ];
            }
        }

        // Sort by relevance score descending
        usort($results, fn($a, $b) => $b['relevance_score'] <=> $a['relevance_score']);

        return $results;
    }

    /**
     * Calculate relevance score for a document.
     *
     * Scoring algorithm:
     * - Title exact match: 10 points
     * - Title partial match: 7 points
     * - Description match: 5 points
     * - Heading match: 3 points per heading
     * - Content match: 0.5 points per occurrence
     *
     * @param array<string, mixed> $file File data
     * @param string $queryLower Lowercase query string
     * @param array<int, string> $keywords Individual query keywords
     * @return float Relevance score
     */
    private function calculateRelevance(array $file, string $queryLower, array $keywords): float
    {
        $score = 0.0;
        $title = mb_strtolower($file['metadata']['title'] ?? '');
        $description = mb_strtolower($file['metadata']['description'] ?? '');
        $content = mb_strtolower($file['content']);

        // Title exact match
        if ($title === $queryLower) {
            $score += 10;
        }
        // Title contains all keywords
        elseif ($this->containsAllKeywords($title, $keywords)) {
            $score += 7;
        }
        // Title contains some keywords
        else {
            foreach ($keywords as $keyword) {
                if (str_contains($title, $keyword)) {
                    $score += 3;
                }
            }
        }

        // Description match
        if ($this->containsAllKeywords($description, $keywords)) {
            $score += 5;
        } else {
            foreach ($keywords as $keyword) {
                if (str_contains($description, $keyword)) {
                    $score += 2;
                }
            }
        }

        // Heading matches
        foreach ($file['headings'] as $heading) {
            $headingLower = mb_strtolower($heading);
            if ($this->containsAllKeywords($headingLower, $keywords)) {
                $score += 3;
            } elseif (str_contains($headingLower, $queryLower)) {
                $score += 2;
            }
        }

        // Content matches (limit to avoid over-scoring)
        $contentMatches = 0;
        foreach ($keywords as $keyword) {
            $contentMatches += substr_count($content, $keyword);
        }
        $score += min($contentMatches * 0.5, 10); // Cap at 10 points from content

        return $score;
    }

    /**
     * Check if text contains all keywords.
     *
     * @param string $text Text to search
     * @param array<int, string> $keywords Keywords to find
     * @return bool True if all keywords found
     */
    private function containsAllKeywords(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (!str_contains($text, $keyword)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Extract context snippet around keywords.
     *
     * @param string $content Full content
     * @param string $queryLower Lowercase query
     * @param array<int, string> $keywords Query keywords
     * @return string Context snippet (max 200 chars)
     */
    private function extractContext(string $content, string $queryLower, array $keywords): string
    {
        $contentLower = mb_strtolower($content);

        // Find first occurrence of any keyword
        $firstPos = false;
        foreach ($keywords as $keyword) {
            $pos = mb_strpos($contentLower, $keyword);
            if ($pos !== false && ($firstPos === false || $pos < $firstPos)) {
                $firstPos = $pos;
            }
        }

        if ($firstPos === false) {
            // No match in content, return beginning
            return mb_substr($content, 0, 200) . '...';
        }

        // Extract 50 chars before and 150 chars after
        $start = max(0, $firstPos - 50);
        $snippet = mb_substr($content, $start, 200);

        return ($start > 0 ? '...' : '') . trim($snippet) . '...';
    }

    /**
     * Check if document version matches query version.
     *
     * @param string $docVersion Document version (e.g., "6.4+", "8.0+")
     * @param string $queryVersion Query version (e.g., "8.0", "6.4")
     * @return bool True if versions match
     */
    private function matchesVersion(string $docVersion, string $queryVersion): bool
    {
        if (empty($docVersion)) {
            return true; // No version restriction
        }

        // Extract numeric version from query (8.0, 6.4)
        if (!preg_match('/^(\d+\.\d+)/', $queryVersion, $matches)) {
            return true; // Invalid version format, don't filter
        }
        $queryNumeric = (float) $matches[1];

        // Extract numeric version from document (6.4+, 8.0+)
        if (!preg_match('/^(\d+\.\d+)/', $docVersion, $matches)) {
            return true; // Invalid format, include anyway
        }
        $docNumeric = (float) $matches[1];

        // Document version "6.4+" means "6.4 and above"
        return $queryNumeric >= $docNumeric;
    }

    /**
     * Get or build search index with caching.
     *
     * @return array<int, array<string, mixed>> Array of indexed files
     */
    private function getSearchIndex(): array
    {
        if (self::$searchIndex !== null) {
            return self::$searchIndex;
        }

        self::$searchIndex = $this->buildSearchIndex();
        return self::$searchIndex;
    }

    /**
     * Build search index by scanning all markdown files.
     *
     * @return array<int, array<string, mixed>> Array of file data
     */
    private function buildSearchIndex(): array
    {
        $index = [];
        $basePath = self::RESOURCE_BASE_PATH;

        // Categories to scan
        $categories = [
            'project-setup',
            'dependency-injection',
            'controllers-and-routing',
            'security',
            'templates-and-forms',
            'testing-and-debugging',
        ];

        // Scan README.md
        $readmePath = $basePath . '/README.md';
        if (file_exists($readmePath)) {
            $index[] = $this->indexFile('README.md', 'index');
        }

        // Scan each category directory
        foreach ($categories as $category) {
            $categoryPath = $basePath . '/' . $category;
            if (!is_dir($categoryPath)) {
                continue;
            }

            $files = scandir($categoryPath);
            if ($files === false) {
                continue;
            }

            foreach ($files as $file) {
                if ($file === '.' || $file === '..' || !str_ends_with($file, '.md')) {
                    continue;
                }

                $relativePath = $category . '/' . $file;
                $index[] = $this->indexFile($relativePath, $category);
            }
        }

        return $index;
    }

    /**
     * Index a single markdown file.
     *
     * @param string $relativePath Relative path to file
     * @param string $category Category name
     * @return array<string, mixed> Indexed file data
     */
    private function indexFile(string $relativePath, string $category): array
    {
        $fullPath = self::RESOURCE_BASE_PATH . '/' . $relativePath;
        $content = file_get_contents($fullPath);

        if ($content === false) {
            return [
                'path' => $relativePath,
                'category' => $category,
                'uri' => $this->buildUri($relativePath),
                'metadata' => [],
                'content' => '',
                'headings' => [],
            ];
        }

        // Parse YAML frontmatter
        $metadata = $this->parseFrontmatter($content);

        // Extract headings
        $headings = $this->extractHeadings($content);

        // Strip frontmatter from content for search
        $contentWithoutFrontmatter = preg_replace('/^---\n.*?\n---\n/s', '', $content);

        return [
            'path' => $relativePath,
            'category' => $category,
            'uri' => $this->buildUri($relativePath),
            'metadata' => $metadata,
            'content' => $contentWithoutFrontmatter ?? $content,
            'headings' => $headings,
        ];
    }

    /**
     * Parse YAML frontmatter from markdown content.
     *
     * @param string $content Markdown content
     * @return array<string, mixed> Parsed frontmatter data
     */
    private function parseFrontmatter(string $content): array
    {
        if (!preg_match('/^---\n(.*?)\n---\n/s', $content, $matches)) {
            return [];
        }

        try {
            $yaml = Yaml::parse($matches[1]);
            return is_array($yaml) ? $yaml : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Extract heading text from markdown content.
     *
     * @param string $content Markdown content
     * @return array<int, string> Array of heading texts
     */
    private function extractHeadings(string $content): array
    {
        $headings = [];

        // Match markdown headings (# Heading, ## Heading, etc.)
        if (preg_match_all('/^#{1,6}\s+(.+)$/m', $content, $matches)) {
            $headings = $matches[1];
        }

        return $headings;
    }

    /**
     * Build MCP resource URI from file path.
     *
     * @param string $relativePath Relative file path
     * @return string MCP resource URI
     */
    private function buildUri(string $relativePath): string
    {
        // Convert path to URI format
        // README.md -> symfony://best-practices/README
        // project-setup/directory-structure.md -> symfony://best-practices/project-setup/directory-structure

        $uri = str_replace('.md', '', $relativePath);
        return 'symfony://best-practices/' . $uri;
    }
}
