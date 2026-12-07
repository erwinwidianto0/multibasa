<?php

declare(strict_types=1);

namespace App\Services\Mcp;

use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\GuideCategoryTranslation;
use App\Services\Guides\GuideEditorialService;
use App\Services\Seo\GuideSeoScorer;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Stateless Model Context Protocol (MCP) JSON-RPC 2.0 server for managing MultiBasa Guides.
 *
 * Implements Streamable HTTP compatible handshake (`initialize`, `notifications/initialized`,
 * `ping`, `tools/list`, `tools/call`) tailored for Antigravity IDE AI agents.
 */
class McpGuideServerService
{
    private const SUPPORTED_PROTOCOLS = ['2025-03-26', '2024-11-05'];

    public function __construct(
        private readonly McpSettingsService $settings,
        private readonly GuideEditorialService $editorial,
        private readonly GuideSeoScorer $scorer,
    ) {}

    /**
     * Execute a single JSON-RPC 2.0 message and return an associative summary containing
     * optional JSON-RPC response payload plus audit metadata.
     *
     * @param  array<string, mixed>  $message
     * @return array{
     *     is_notification: bool,
     *     response: array<string, mixed>|null,
     *     method: string,
     *     tool_name: string|null,
     *     guide_id: int|null,
     *     status: string,
     *     summary: string
     * }
     */
    public function handleMessage(array $message): array
    {
        $hasId = array_key_exists('id', $message);
        $id = $message['id'] ?? null;
        $jsonrpc = (string) ($message['jsonrpc'] ?? '');
        $method = trim((string) ($message['method'] ?? ''));

        if ($jsonrpc !== '2.0' || $method === '') {
            return [
                'is_notification' => false,
                'response' => $this->jsonRpcError($id, -32600, 'Invalid JSON-RPC 2.0 request.'),
                'method' => $method !== '' ? $method : 'invalid',
                'tool_name' => null,
                'guide_id' => null,
                'status' => 'error',
                'summary' => 'Invalid JSON-RPC 2.0 request',
            ];
        }

        // JSON-RPC notifications (no `id`) do not expect a JSON payload back.
        if (! $hasId || str_starts_with($method, 'notifications/')) {
            return [
                'is_notification' => true,
                'response' => null,
                'method' => $method,
                'tool_name' => null,
                'guide_id' => null,
                'status' => 'ok',
                'summary' => 'Notification: ' . $method,
            ];
        }

        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        return match ($method) {
            'initialize' => $this->handleInitialize($id, $params),
            'ping' => [
                'is_notification' => false,
                'response' => $this->jsonRpcResult($id, (object) []),
                'method' => 'ping',
                'tool_name' => null,
                'guide_id' => null,
                'status' => 'ok',
                'summary' => 'Ping acknowledged',
            ],
            'tools/list' => $this->handleToolsList($id),
            'tools/call' => $this->handleToolsCall($id, $params),
            default => [
                'is_notification' => false,
                'response' => $this->jsonRpcError($id, -32601, "Method '{$method}' not found."),
                'method' => $method,
                'tool_name' => null,
                'guide_id' => null,
                'status' => 'error',
                'summary' => 'Unsupported method: ' . $method,
            ],
        };
    }

    /**
     * Return tool definitions without requiring HTTP request overhead (used by Admin UI & tests).
     *
     * @return list<array<string, mixed>>
     */
    public function getToolDefinitions(): array
    {
        $cfg = $this->settings->getPublicConfig();
        $schemaTypes = ['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'];
        $targetLocales = locale_manager()->translationTargetLocales();

        $tools = [
            [
                'name' => 'list_guide_categories',
                'description' => 'List all MultiBasa Guide categories, preset cover image paths, author avatars, schema types, and target translation locales.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'list_guides',
                'description' => 'Search and list existing MultiBasa Guides with live URLs, categories, SEO scores, and available translations.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Optional search keyword across title, slug, excerpt.'],
                        'status' => ['type' => 'string', 'enum' => ['all', 'published', 'draft'], 'description' => 'Filter status (default: all).'],
                        'category_id' => ['type' => 'integer', 'description' => 'Optional guide_category_id filter.'],
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'description' => 'Max items returned (default: 20).'],
                    ],
                ],
            ],
            [
                'name' => 'get_guide',
                'description' => 'Retrieve full editorial content HTML, SEO audit checks, and translations for a specific guide by id or slug.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Guide numeric ID.'],
                        'slug' => ['type' => 'string', 'description' => 'Guide Indonesian or localized slug.'],
                    ],
                ],
            ],
            [
                'name' => 'create_guide',
                'description' => 'Create a new MultiBasa Guide post with sanitized semantic HTML, SEO metadata, cover image preset, and optional translations. Returns live website URL when published.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['title', 'content_html'],
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Article title in Indonesian (default site language).'],
                        'slug' => ['type' => 'string', 'description' => 'Optional URL slug (auto-generated from title if omitted).'],
                        'excerpt' => ['type' => 'string', 'description' => 'Concise 1-2 sentence summary (auto-extracted from body if omitted).'],
                        'content_html' => ['type' => 'string', 'description' => 'Rich HTML body using h2, h3, p, ul, ol, pre/code, table, and div.arc-blog-reader-callout. Avoid H1 inside body.'],
                        'guide_category_id' => ['type' => 'integer', 'description' => 'Existing category ID from list_guide_categories.'],
                        'category_slug' => ['type' => 'string', 'description' => 'Alternative category lookup by slug if guide_category_id is omitted.'],
                        'status' => ['type' => 'string', 'enum' => ['published', 'draft'], 'description' => 'Publication status (defaults to published when allowed by MCP settings).'],
                        'is_featured' => ['type' => 'boolean', 'description' => 'Pin guide as featured on docs index.'],
                        'image_path' => ['type' => 'string', 'description' => 'Preset image path from list_guide_categories preset_images (e.g., images/guides/guide-quickstart.svg).'],
                        'image_alt' => ['type' => 'string', 'description' => 'Accessible alt text including focus keyword.'],
                        'author_name' => ['type' => 'string', 'description' => 'Optional author display name.'],
                        'author_role' => ['type' => 'string', 'description' => 'Optional author role subtitle.'],
                        'meta_title' => ['type' => 'string', 'description' => 'Optional SEO meta title (recommended 25-65 chars).'],
                        'meta_description' => ['type' => 'string', 'description' => 'Optional SEO meta description (recommended 120-160 chars).'],
                        'focus_keywords' => ['type' => 'string', 'description' => 'Comma-separated focus keywords (up to 5).'],
                        'schema_type' => ['type' => 'string', 'enum' => $schemaTypes, 'description' => 'JSON-LD schema type (default: TechArticle).'],
                        'translations' => [
                            'type' => 'object',
                            'description' => 'Optional map keyed by locale (' . implode(', ', $targetLocales) . ') containing {title, slug, excerpt, content_html, meta_title, meta_description, focus_keywords}. Providing en makes /docs/... immediately live.',
                        ],
                        'auto_translate' => ['type' => 'boolean', 'description' => 'Allow background AI Translator job for any missing non-default locales when configured.'],
                    ],
                ],
            ],
            [
                'name' => 'update_guide',
                'description' => 'Update an existing MultiBasa Guide post by id or slug. Automatically creates 301 SEO redirects if a published slug changes.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Guide numeric ID.'],
                        'slug' => ['type' => 'string', 'description' => 'Existing guide slug lookup (used when id is omitted).'],
                        'new_slug' => ['type' => 'string', 'description' => 'Optional new slug when renaming URL permalink.'],
                        'title' => ['type' => 'string'],
                        'excerpt' => ['type' => 'string'],
                        'content_html' => ['type' => 'string'],
                        'guide_category_id' => ['type' => 'integer'],
                        'status' => ['type' => 'string', 'enum' => ['published', 'draft']],
                        'is_featured' => ['type' => 'boolean'],
                        'image_path' => ['type' => 'string'],
                        'image_alt' => ['type' => 'string'],
                        'meta_title' => ['type' => 'string'],
                        'meta_description' => ['type' => 'string'],
                        'focus_keywords' => ['type' => 'string'],
                        'schema_type' => ['type' => 'string', 'enum' => $schemaTypes],
                        'translations' => ['type' => 'object'],
                    ],
                ],
            ],
            [
                'name' => 'set_guide_status',
                'description' => 'Publish a draft guide or revert a published guide to draft status.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['status'],
                    'properties' => [
                        'id' => ['type' => 'integer'],
                        'slug' => ['type' => 'string'],
                        'status' => ['type' => 'string', 'enum' => ['published', 'draft']],
                    ],
                ],
            ],
            [
                'name' => 'save_guide_translations',
                'description' => 'Save localized translations (' . implode(', ', $targetLocales) . ') directly for an existing MultiBasa Guide so localized /docs/... and other language routes go live immediately.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['translations'],
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Target guide ID.'],
                        'slug' => ['type' => 'string', 'description' => 'Target guide Indonesian slug (used when id is omitted).'],
                        'translations' => [
                            'type' => 'object',
                            'description' => 'Object keyed by locale code with {title, slug, excerpt, content_html, meta_title, meta_description, focus_keywords}.',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'create_guide_category',
                'description' => 'Create a new Guide Category when an article introduces a new documentation topic.',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['name'],
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => 'Category display name (Indonesian).'],
                        'slug' => ['type' => 'string'],
                        'color' => ['type' => 'string', 'enum' => array_keys(GuideCategory::COLORS)],
                        'description' => ['type' => 'string'],
                    ],
                ],
            ],
        ];

        if ($cfg['allow_delete']) {
            $tools[] = [
                'name' => 'delete_guide',
                'description' => 'Soft-delete a MultiBasa Guide by id or slug (moves to CMS Trash).',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer'],
                        'slug' => ['type' => 'string'],
                    ],
                ],
            ];
        }

        return $tools;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function handleInitialize(mixed $id, array $params): array
    {
        $clientVersion = (string) ($params['protocolVersion'] ?? '');
        $negotiated = in_array($clientVersion, self::SUPPORTED_PROTOCOLS, true)
            ? $clientVersion
            : '2025-03-26';

        $instructions = 'You are connected to MultiBasa Documentation & Guides CMS MCP Server. '
            . 'When asked to write or publish a guide: '
            . '1) Call list_guide_categories first to obtain valid category IDs, preset cover images, and existing slug conventions. '
            . '2) Optionally call list_guides to discover existing /id/panduan/{slug} and /docs/{slug} links you can reference as internal links. '
            . '3) Call create_guide with well-structured Indonesian semantic HTML (h2, h3, p, ul, ol, pre/code, div.arc-blog-reader-callout), concise meta_title, meta_description, focus_keywords, and optionally pass translations.en (plus other locales) so English and multilingual /docs pages publish immediately.';

        return [
            'is_notification' => false,
            'response' => $this->jsonRpcResult($id, [
                'protocolVersion' => $negotiated,
                'capabilities' => [
                    'tools' => [
                        'listChanged' => false,
                    ],
                ],
                'serverInfo' => [
                    'name' => 'multibasa-guides-mcp',
                    'version' => '1.0.0',
                ],
                'instructions' => $instructions,
            ]),
            'method' => 'initialize',
            'tool_name' => null,
            'guide_id' => null,
            'status' => 'ok',
            'summary' => 'Initialized MCP session (' . $negotiated . ')',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function handleToolsList(mixed $id): array
    {
        return [
            'is_notification' => false,
            'response' => $this->jsonRpcResult($id, [
                'tools' => $this->getToolDefinitions(),
            ]),
            'method' => 'tools/list',
            'tool_name' => null,
            'guide_id' => null,
            'status' => 'ok',
            'summary' => 'Listed MCP guide tools',
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function handleToolsCall(mixed $id, array $params): array
    {
        $toolName = trim((string) ($params['name'] ?? ''));
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        if ($toolName === '') {
            return [
                'is_notification' => false,
                'response' => $this->jsonRpcError($id, -32602, 'Tool name is required.'),
                'method' => 'tools/call',
                'tool_name' => null,
                'guide_id' => null,
                'status' => 'error',
                'summary' => 'Missing tool name',
            ];
        }

        try {
            $exec = match ($toolName) {
                'list_guide_categories' => $this->toolListCategories(),
                'list_guides' => $this->toolListGuides($args),
                'get_guide' => $this->toolGetGuide($args),
                'create_guide' => $this->toolCreateGuide($args),
                'update_guide' => $this->toolUpdateGuide($args),
                'set_guide_status' => $this->toolSetGuideStatus($args),
                'save_guide_translations' => $this->toolSaveGuideTranslations($args),
                'create_guide_category' => $this->toolCreateCategory($args),
                'delete_guide' => $this->toolDeleteGuide($args),
                default => throw new \InvalidArgumentException("Unknown MCP tool: {$toolName}"),
            };

            $text = (string) json_encode($exec['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return [
                'is_notification' => false,
                'response' => $this->jsonRpcResult($id, [
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => $text,
                        ],
                    ],
                    'isError' => false,
                ]),
                'method' => 'tools/call',
                'tool_name' => $toolName,
                'guide_id' => $exec['guide_id'] ?? null,
                'status' => 'ok',
                'summary' => (string) ($exec['summary'] ?? $toolName),
            ];
        } catch (\Throwable $e) {
            return [
                'is_notification' => false,
                'response' => $this->jsonRpcResult($id, [
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => $e->getMessage(),
                        ],
                    ],
                    'isError' => true,
                ]),
                'method' => 'tools/call',
                'tool_name' => $toolName,
                'guide_id' => null,
                'status' => 'error',
                'summary' => Str::limit($e->getMessage(), 220),
            ];
        }
    }

    /**
     * @return array{guide_id: int|null, summary: string, data: array<string, mixed>}
     */
    private function toolListCategories(): array
    {
        Guide::ensureBootstrapped();

        $categories = GuideCategory::query()
            ->with(GuideCategory::translationRelations())
            ->withCount('guides')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(static fn (GuideCategory $cat): array => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'color' => $cat->color,
                'description' => $cat->description,
                'guides_count' => (int) ($cat->guides_count ?? 0),
            ])
            ->values()
            ->all();

        return [
            'guide_id' => null,
            'summary' => 'Listed ' . count($categories) . ' guide categories',
            'data' => [
                'categories' => $categories,
                'preset_images' => Guide::PRESET_IMAGES,
                'preset_avatars' => Guide::PRESET_AVATARS,
                'schema_types' => ['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'],
                'supported_locales' => locale_manager()->translationTargetLocales(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{guide_id: int|null, summary: string, data: array<string, mixed>}
     */
    private function toolListGuides(array $args): array
    {
        Guide::ensureBootstrapped();

        $search = trim((string) ($args['search'] ?? ''));
        $status = (string) ($args['status'] ?? 'all');
        $limit = max(1, min(50, (int) ($args['limit'] ?? 20)));
        $categoryId = isset($args['category_id']) && (int) $args['category_id'] > 0 ? (int) $args['category_id'] : null;

        $query = Guide::query()->with(array_merge(['category'], Guide::translationRelations()));

        if ($status === Guide::STATUS_PUBLISHED) {
            $query->where('status', Guide::STATUS_PUBLISHED);
        } elseif ($status === Guide::STATUS_DRAFT) {
            $query->where('status', Guide::STATUS_DRAFT);
        }

        if ($categoryId !== null) {
            $query->where('guide_category_id', $categoryId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        $guides = $query->orderByDesc('is_featured')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Guide $g): array => $this->formatGuideSummary($g))
            ->values()
            ->all();

        return [
            'guide_id' => null,
            'summary' => 'Listed ' . count($guides) . ' guides',
            'data' => [
                'count' => count($guides),
                'guides' => $guides,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{guide_id: int|null, summary: string, data: array<string, mixed>}
     */
    private function toolGetGuide(array $args): array
    {
        $guide = $this->findGuideByArgs($args);
        $guide->load(array_merge(['category'], Guide::translationRelations()));
        $seo = $this->scorer->score($guide);

        $translations = [];
        if (Guide::hasTranslationsTable()) {
            foreach ($guide->translations as $tr) {
                $translations[$tr->locale] = [
                    'title' => $tr->title,
                    'slug' => $tr->slug,
                    'excerpt' => $tr->excerpt,
                    'content_html' => $tr->content_html,
                    'meta_title' => $tr->meta_title,
                    'meta_description' => $tr->meta_description,
                    'focus_keywords' => $tr->focus_keywords,
                    'url' => $guide->status === Guide::STATUS_PUBLISHED
                        ? lroute('docs.show', ['slug' => $tr->slug], $tr->locale)
                        : null,
                ];
            }
        }

        return [
            'guide_id' => $guide->id,
            'summary' => 'Fetched guide #' . $guide->id . ' (' . $guide->slug . ')',
            'data' => [
                'guide' => array_merge($this->formatGuideSummary($guide), [
                    'excerpt' => $guide->excerpt,
                    'content_html' => $guide->content_html,
                    'meta_title' => $guide->meta_title,
                    'meta_description' => $guide->meta_description,
                    'focus_keywords' => $guide->focus_keywords,
                    'schema_type' => $guide->schema_type,
                    'image_path' => $guide->image_path,
                    'image_alt' => $guide->image_alt,
                    'author_name' => $guide->author_name,
                    'author_role' => $guide->author_role,
                    'seo_analysis' => [
                        'score' => $seo['score'],
                        'grade' => $seo['grade'],
                        'word_count' => $seo['word_count'],
                    ],
                    'translations' => $translations,
                ]),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{guide_id: int, summary: string, data: array<string, mixed>}
     */
    private function toolCreateGuide(array $args): array
    {
        Guide::ensureBootstrapped();

        $title = trim((string) ($args['title'] ?? ''));
        $contentHtml = trim((string) ($args['content_html'] ?? ''));
        if ($title === '' || $contentHtml === '') {
            throw new \InvalidArgumentException('Both title and content_html are required to create a guide.');
        }

        $cfg = $this->settings->getPublicConfig();
        $requestedStatus = (string) ($args['status'] ?? ($cfg['allow_publish'] ? Guide::STATUS_PUBLISHED : Guide::STATUS_DRAFT));
        if (! in_array($requestedStatus, [Guide::STATUS_PUBLISHED, Guide::STATUS_DRAFT], true)) {
            $requestedStatus = Guide::STATUS_DRAFT;
        }

        $policyNote = null;
        if ($requestedStatus === Guide::STATUS_PUBLISHED && ! $cfg['allow_publish']) {
            $requestedStatus = Guide::STATUS_DRAFT;
            $policyNote = 'Direct publishing via MCP is disabled in Admin Settings; guide was saved as draft for review.';
        }

        $categoryId = $this->resolveCategoryId($args);
        $author = $this->settings->resolveDefaultAuthor();

        $submittedImage = isset($args['image_path']) ? (string) $args['image_path'] : 'images/guides/guide-quickstart.svg';
        $imagePath = $this->editorial->resolvePresetOrExistingMediaPath($submittedImage, 'images/guides/guide-quickstart.svg');

        $payload = [
            'guide_category_id' => $categoryId,
            'user_id' => $author['user_id'],
            'title' => Str::limit($title, 255, ''),
            'slug' => isset($args['slug']) ? (string) $args['slug'] : '',
            'excerpt' => isset($args['excerpt']) ? Str::limit((string) $args['excerpt'], 600, '') : '',
            'content_html' => $contentHtml,
            'author_name' => isset($args['author_name']) ? (string) $args['author_name'] : $author['name'],
            'author_role' => isset($args['author_role']) ? (string) $args['author_role'] : 'Tim Teknis MultiBasa',
            'author_avatar' => isset($args['author_avatar']) ? (string) $args['author_avatar'] : null,
            'image_alt' => isset($args['image_alt']) ? (string) $args['image_alt'] : $title,
            'is_featured' => ! empty($args['is_featured']),
            'meta_title' => $args['meta_title'] ?? null,
            'meta_description' => $args['meta_description'] ?? null,
            'focus_keywords' => $args['focus_keywords'] ?? null,
            'schema_type' => $this->normalizeSchemaType($args['schema_type'] ?? null),
            'translations' => is_array($args['translations'] ?? null) ? $args['translations'] : [],
        ];

        $triggerAi = array_key_exists('auto_translate', $args)
            ? (! empty($args['auto_translate']) && $cfg['auto_translate'])
            : $cfg['auto_translate'];

        $publishedAt = $this->editorial->resolvePublishedAt(null, $requestedStatus, null);
        $guide = $this->editorial->createGuide(
            $payload,
            $imagePath,
            $requestedStatus,
            $publishedAt,
            $author['user_id'],
            $author['name'],
            $triggerAi,
        );

        return [
            'guide_id' => $guide->id,
            'summary' => 'Created ' . $guide->status . ' guide #' . $guide->id . ' (' . $guide->slug . ')',
            'data' => [
                'ok' => true,
                'policy_note' => $policyNote,
                'guide' => $this->formatGuideSummary($guide),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{guide_id: int, summary: string, data: array<string, mixed>}
     */
    private function toolUpdateGuide(array $args): array
    {
        $cfg = $this->settings->getPublicConfig();
        if (! $cfg['allow_update']) {
            throw new \RuntimeException('Updating guides via MCP is disabled in Admin Settings.');
        }

        $guide = $this->findGuideByArgs($args);
        $requestedStatus = isset($args['status']) ? (string) $args['status'] : (string) $guide->status;
        if (! in_array($requestedStatus, [Guide::STATUS_PUBLISHED, Guide::STATUS_DRAFT], true)) {
            $requestedStatus = (string) $guide->status;
        }

        $policyNote = null;
        if ($requestedStatus === Guide::STATUS_PUBLISHED && ! $cfg['allow_publish']) {
            $requestedStatus = Guide::STATUS_DRAFT;
            $policyNote = 'Direct publishing via MCP is disabled in Admin Settings; status kept as draft.';
        }

        $imagePath = array_key_exists('image_path', $args)
            ? $this->editorial->resolvePresetOrExistingMediaPath((string) $args['image_path'], $guide->image_path)
            : $guide->image_path;

        $categoryId = (array_key_exists('guide_category_id', $args) || array_key_exists('category_slug', $args))
            ? $this->resolveCategoryId($args)
            : $guide->guide_category_id;

        $payload = [
            'guide_category_id' => $categoryId,
            'user_id' => $guide->user_id,
            'title' => array_key_exists('title', $args) ? Str::limit((string) $args['title'], 255, '') : $guide->title,
            'slug' => array_key_exists('new_slug', $args) ? (string) $args['new_slug'] : $guide->slug,
            'excerpt' => array_key_exists('excerpt', $args) ? Str::limit((string) $args['excerpt'], 600, '') : $guide->excerpt,
            'content_html' => array_key_exists('content_html', $args) ? (string) $args['content_html'] : $guide->content_html,
            'author_name' => $args['author_name'] ?? $guide->author_name,
            'author_role' => array_key_exists('author_role', $args) ? $args['author_role'] : $guide->author_role,
            'author_avatar' => $args['author_avatar'] ?? $guide->author_avatar,
            'image_alt' => $args['image_alt'] ?? $guide->image_alt,
            'is_featured' => array_key_exists('is_featured', $args) ? ! empty($args['is_featured']) : (bool) $guide->is_featured,
            'meta_title' => array_key_exists('meta_title', $args) ? $args['meta_title'] : $guide->meta_title,
            'meta_description' => array_key_exists('meta_description', $args) ? $args['meta_description'] : $guide->meta_description,
            'focus_keywords' => array_key_exists('focus_keywords', $args) ? $args['focus_keywords'] : $guide->focus_keywords,
            'seo_robots' => $guide->seo_robots,
            'canonical_url' => $guide->canonical_url,
            'og_title' => $guide->og_title,
            'og_description' => $guide->og_description,
            'og_image' => $guide->og_image,
            'schema_type' => array_key_exists('schema_type', $args)
                ? $this->normalizeSchemaType($args['schema_type'])
                : ($guide->schema_type ?: 'TechArticle'),
            'translations' => is_array($args['translations'] ?? null) ? $args['translations'] : [],
        ];

        $publishedAt = $this->editorial->resolvePublishedAt(null, $requestedStatus, $guide->published_at);
        $updated = $this->editorial->updateGuide($guide, $payload, $imagePath, $requestedStatus, $publishedAt, $cfg['auto_translate']);

        return [
            'guide_id' => $updated->id,
            'summary' => 'Updated guide #' . $updated->id . ' (' . $updated->slug . ')',
            'data' => [
                'ok' => true,
                'policy_note' => $policyNote,
                'guide' => $this->formatGuideSummary($updated),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{guide_id: int, summary: string, data: array<string, mixed>}
     */
    private function toolSetGuideStatus(array $args): array
    {
        $cfg = $this->settings->getPublicConfig();
        if (! $cfg['allow_update']) {
            throw new \RuntimeException('Changing guide status via MCP is disabled in Admin Settings.');
        }

        $guide = $this->findGuideByArgs($args);
        $status = (string) ($args['status'] ?? '');
        if (! in_array($status, [Guide::STATUS_PUBLISHED, Guide::STATUS_DRAFT], true)) {
            throw new \InvalidArgumentException("Invalid status '{$status}'. Allowed: published, draft.");
        }

        if ($status === Guide::STATUS_PUBLISHED && ! $cfg['allow_publish']) {
            throw new \RuntimeException('Publishing via MCP is disabled in Admin Settings (allow_publish = false).');
        }

        $guide->status = $status;
        if ($status === Guide::STATUS_PUBLISHED && $guide->published_at === null) {
            $guide->published_at = now();
        }
        $guide->save();

        if ($status === Guide::STATUS_PUBLISHED) {
            if ($cfg['auto_translate']) {
                $this->editorial->dispatchMissingTranslationsIfEnabled($guide);
            }
            $this->editorial->safeAutoPing($guide);
        }

        return [
            'guide_id' => $guide->id,
            'summary' => 'Set guide #' . $guide->id . ' status to ' . $status,
            'data' => [
                'ok' => true,
                'guide' => $this->formatGuideSummary($guide->fresh(['category', 'translations']) ?? $guide),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{guide_id: int, summary: string, data: array<string, mixed>}
     */
    private function toolSaveGuideTranslations(array $args): array
    {
        $cfg = $this->settings->getPublicConfig();
        if (! $cfg['allow_update']) {
            throw new \RuntimeException('Saving guide translations via MCP is disabled in Admin Settings.');
        }

        $guide = $this->findGuideByArgs($args);
        $translations = $args['translations'] ?? null;
        if (! is_array($translations) || $translations === []) {
            throw new \InvalidArgumentException('translations object with at least one target locale is required.');
        }

        if (! Guide::hasTranslationsTable()) {
            Guide::ensureBootstrapped();
        }

        $allowed = locale_manager()->translationTargetLocales();
        $savedLocales = [];
        $skippedLocales = [];

        foreach ($translations as $loc => $row) {
            if (! in_array((string) $loc, $allowed, true) || ! is_array($row)) {
                $skippedLocales[] = (string) $loc;
                continue;
            }

            if ($this->editorial->persistTranslation($guide, (string) $loc, $row)) {
                $savedLocales[] = (string) $loc;
            } else {
                $skippedLocales[] = (string) $loc;
            }
        }

        if ($savedLocales === []) {
            throw new \InvalidArgumentException('No valid translations saved. Ensure each locale provides non-empty title and content_html.');
        }

        $fresh = $guide->fresh(['category', 'translations']) ?? $guide;
        if ($fresh->status === Guide::STATUS_PUBLISHED) {
            $this->editorial->safeAutoPing($fresh);
        }

        return [
            'guide_id' => $fresh->id,
            'summary' => 'Saved ' . count($savedLocales) . ' translation(s) for guide #' . $fresh->id,
            'data' => [
                'ok' => true,
                'saved_locales' => $savedLocales,
                'skipped_locales' => $skippedLocales,
                'guide' => $this->formatGuideSummary($fresh),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{guide_id: int|null, summary: string, data: array<string, mixed>}
     */
    private function toolCreateCategory(array $args): array
    {
        $cfg = $this->settings->getPublicConfig();
        if (! $cfg['allow_update']) {
            throw new \RuntimeException('Creating categories via MCP is disabled in Admin Settings.');
        }

        Guide::ensureBootstrapped();

        $name = trim((string) ($args['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Category name is required.');
        }

        $existing = GuideCategory::query()->where('name', $name)->first();
        if ($existing !== null) {
            return [
                'guide_id' => null,
                'summary' => 'Found existing category #' . $existing->id . ' (' . $existing->slug . ')',
                'data' => [
                    'ok' => true,
                    'already_existed' => true,
                    'category' => [
                        'id' => $existing->id,
                        'name' => $existing->name,
                        'slug' => $existing->slug,
                        'color' => $existing->color,
                    ],
                ],
            ];
        }

        $slugInput = trim((string) ($args['slug'] ?? ''));
        $slug = GuideCategory::generateUniqueSlug($slugInput !== '' ? $slugInput : $name);
        $color = (string) ($args['color'] ?? 'teal');
        if (! array_key_exists($color, GuideCategory::COLORS)) {
            $color = 'teal';
        }
        $desc = trim((string) ($args['description'] ?? ''));

        $category = GuideCategory::query()->create([
            'name' => Str::limit($name, 100, ''),
            'slug' => $slug,
            'color' => $color,
            'description' => $desc !== '' ? Str::limit($desc, 500, '') : null,
            'sort_order' => (int) GuideCategory::query()->max('sort_order') + 1,
        ]);

        if (is_array($args['translations'] ?? null) && Schema::hasTable('guide_category_translations')) {
            foreach (locale_manager()->translationTargetLocales() as $loc) {
                $row = $args['translations'][$loc] ?? null;
                if (! is_array($row) || trim((string) ($row['name'] ?? '')) === '') {
                    continue;
                }
                $locName = Str::limit(trim((string) $row['name']), 120, '');
                $locSlug = GuideCategory::generateUniqueTranslationSlug(
                    trim((string) ($row['slug'] ?? '')) !== '' ? (string) $row['slug'] : $locName,
                    $loc,
                    $category->id
                );
                GuideCategoryTranslation::query()->updateOrCreate(
                    ['guide_category_id' => $category->id, 'locale' => $loc],
                    [
                        'name' => $locName,
                        'slug' => $locSlug,
                        'description' => trim((string) ($row['description'] ?? '')) !== '' ? trim((string) $row['description']) : null,
                    ]
                );
            }
        }

        return [
            'guide_id' => null,
            'summary' => 'Created category #' . $category->id . ' (' . $category->slug . ')',
            'data' => [
                'ok' => true,
                'already_existed' => false,
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'color' => $category->color,
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{guide_id: int, summary: string, data: array<string, mixed>}
     */
    private function toolDeleteGuide(array $args): array
    {
        $cfg = $this->settings->getPublicConfig();
        if (! $cfg['allow_delete']) {
            throw new \RuntimeException('Deleting guides via MCP is disabled in Admin Settings.');
        }

        $guide = $this->findGuideByArgs($args);
        $guideId = $guide->id;
        $slug = $guide->slug;
        $guide->delete();

        return [
            'guide_id' => $guideId,
            'summary' => 'Soft-deleted guide #' . $guideId . ' (' . $slug . ')',
            'data' => [
                'ok' => true,
                'deleted_id' => $guideId,
                'slug' => $slug,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private function findGuideByArgs(array $args): Guide
    {
        $id = isset($args['id']) && (int) $args['id'] > 0 ? (int) $args['id'] : null;
        $slug = trim((string) ($args['slug'] ?? ''));

        if ($id !== null) {
            $guide = Guide::query()->find($id);
            if ($guide !== null) {
                return $guide;
            }
        }

        if ($slug !== '') {
            $guide = Guide::query()->where('slug', $slug)->first();
            if ($guide !== null) {
                return $guide;
            }

            if (Guide::hasTranslationsTable()) {
                $trGuideId = \App\Models\GuideTranslation::query()->where('slug', $slug)->value('guide_id');
                if ($trGuideId) {
                    $guide = Guide::query()->find((int) $trGuideId);
                    if ($guide !== null) {
                        return $guide;
                    }
                }
            }
        }

        throw new \InvalidArgumentException('Guide not found. Provide a valid id or slug.');
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private function resolveCategoryId(array $args): ?int
    {
        if (! empty($args['guide_category_id'])) {
            $catId = (int) $args['guide_category_id'];
            if (GuideCategory::query()->where('id', $catId)->exists()) {
                return $catId;
            }
        }

        $catSlug = trim((string) ($args['category_slug'] ?? ''));
        if ($catSlug !== '') {
            $cat = GuideCategory::query()->where('slug', $catSlug)->first();
            if ($cat !== null) {
                return $cat->id;
            }
        }

        return GuideCategory::query()->orderBy('sort_order')->orderBy('id')->value('id');
    }

    private function normalizeSchemaType(mixed $value): string
    {
        $candidate = trim((string) ($value ?? ''));
        $allowed = ['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'];

        return in_array($candidate, $allowed, true) ? $candidate : 'TechArticle';
    }

    /**
     * @return array<string, mixed>
     */
    private function formatGuideSummary(Guide $guide): array
    {
        $isPublished = $guide->status === Guide::STATUS_PUBLISHED;
        $translatedLocales = [];
        $localizedUrls = [];

        if (Guide::hasTranslationsTable() && $guide->relationLoaded('translations')) {
            foreach ($guide->translations as $tr) {
                $translatedLocales[] = $tr->locale;
                if ($isPublished) {
                    $localizedUrls[$tr->locale] = lroute('docs.show', ['slug' => $tr->slug], $tr->locale);
                }
            }
        }

        return [
            'id' => $guide->id,
            'title' => $guide->title,
            'slug' => $guide->slug,
            'status' => $guide->status,
            'is_featured' => (bool) $guide->is_featured,
            'category_id' => $guide->guide_category_id,
            'category_name' => $guide->category?->name,
            'read_time' => $guide->read_time,
            'seo_score' => $guide->seo_score,
            'live_url' => $isPublished ? lroute('docs.show', ['slug' => $guide->slug], 'id') : null,
            'preview_url' => lroute('docs.show', ['slug' => $guide->slug], 'id') . '?preview=1',
            'admin_edit_url' => lroute('admin.guides.edit', ['guide' => $guide->id], 'id'),
            'translated_locales' => $translatedLocales,
            'localized_urls' => $localizedUrls,
            'published_at' => $guide->published_at?->toIso8601String(),
            'updated_at' => $guide->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonRpcResult(mixed $id, mixed $result): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonRpcError(mixed $id, int $code, string $message): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
    }
}
