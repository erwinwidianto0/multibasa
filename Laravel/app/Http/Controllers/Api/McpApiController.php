<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\McpAuditLog;
use App\Services\Mcp\McpGuideServerService;
use App\Services\Mcp\McpSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Stateless Streamable HTTP MCP Endpoint (`POST /api/mcp`).
 */
class McpApiController extends Controller
{
    public function __construct(
        private readonly McpSettingsService $settings,
        private readonly McpGuideServerService $server,
    ) {}

    public function handle(Request $request): JsonResponse|Response
    {
        $startedAt = microtime(true);

        if (! $this->settings->isEnabled()) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => [
                    'code' => -32001,
                    'message' => 'MCP Server endpoint is disabled in MultiBasa Admin Settings.',
                ],
            ], 503, $this->mcpHeaders());
        }

        $token = $this->extractToken($request);
        if (! $this->settings->verifyToken($token)) {
            $elapsed = (int) round((microtime(true) - $startedAt) * 1000);
            McpAuditLog::record(
                'auth',
                null,
                null,
                McpAuditLog::STATUS_ERROR,
                'Rejected unauthorized MCP request',
                $request->ip(),
                $elapsed,
            );

            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => [
                    'code' => -32002,
                    'message' => 'Unauthorized: provide a valid Bearer MCP token.',
                ],
            ], 401, $this->mcpHeaders([
                'WWW-Authenticate' => 'Bearer realm="MultiBasa MCP"',
            ]));
        }

        $decoded = json_decode($request->getContent(), true);
        if (! is_array($decoded)) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => [
                    'code' => -32700,
                    'message' => 'Parse error: invalid JSON payload.',
                ],
            ], 400, $this->mcpHeaders());
        }

        // JSON-RPC 2.0 batch request support
        if (array_is_list($decoded)) {
            if ($decoded === []) {
                return response()->json([
                    'jsonrpc' => '2.0',
                    'id' => null,
                    'error' => [
                        'code' => -32600,
                        'message' => 'Invalid Request: empty batch array.',
                    ],
                ], 400, $this->mcpHeaders());
            }

            $responses = [];
            foreach ($decoded as $item) {
                if (! is_array($item)) {
                    $responses[] = [
                        'jsonrpc' => '2.0',
                        'id' => null,
                        'error' => ['code' => -32600, 'message' => 'Invalid Request object in batch.'],
                    ];
                    continue;
                }

                $itemStart = microtime(true);
                $res = $this->server->handleMessage($item);
                $elapsed = (int) round((microtime(true) - $itemStart) * 1000);
                McpAuditLog::record(
                    $res['method'],
                    $res['tool_name'],
                    $res['guide_id'],
                    $res['status'],
                    $res['summary'],
                    $request->ip(),
                    $elapsed,
                );

                if (! $res['is_notification'] && $res['response'] !== null) {
                    $responses[] = $res['response'];
                }
            }

            if ($responses === []) {
                return response('', 202, $this->mcpHeaders());
            }

            return response()->json($responses, 200, $this->mcpHeaders());
        }

        $res = $this->server->handleMessage($decoded);
        $elapsed = (int) round((microtime(true) - $startedAt) * 1000);
        McpAuditLog::record(
            $res['method'],
            $res['tool_name'],
            $res['guide_id'],
            $res['status'],
            $res['summary'],
            $request->ip(),
            $elapsed,
        );

        $extraHeaders = [];
        if ($res['method'] === 'initialize') {
            $extraHeaders['Mcp-Session-Id'] = 'mlbs_' . bin2hex(random_bytes(12));
        }

        if ($res['is_notification'] || $res['response'] === null) {
            return response('', 202, $this->mcpHeaders($extraHeaders));
        }

        return response()->json($res['response'], 200, $this->mcpHeaders($extraHeaders));
    }

    public function methodNotAllowed(): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => null,
            'error' => [
                'code' => -32000,
                'message' => 'This stateless MCP HTTP endpoint accepts POST requests only.',
            ],
        ], 405, $this->mcpHeaders([
            'Allow' => 'POST',
        ]));
    }

    /**
     * @param  array<string, string>  $extra
     * @return array<string, string>
     */
    private function mcpHeaders(array $extra = []): array
    {
        return array_merge([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ], $extra);
    }

    private function extractToken(Request $request): string
    {
        $bearer = trim((string) ($request->bearerToken() ?? ''));
        if ($bearer !== '') {
            return $bearer;
        }

        return trim((string) $request->header('X-MCP-Api-Key', ''));
    }
}
