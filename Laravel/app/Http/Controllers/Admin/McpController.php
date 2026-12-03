<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\McpAuditLog;
use App\Models\User;
use App\Services\Mcp\McpGuideServerService;
use App\Services\Mcp\McpSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class McpController extends Controller
{
    public function __construct(
        private readonly McpSettingsService $settings,
        private readonly McpGuideServerService $server,
    ) {}

    public function index(Request $request): Response
    {
        McpAuditLog::ensureTableExists();

        $config = $this->settings->getPublicConfig();
        $freshTokenRaw = $request->session()->pull('mcp_fresh_token');
        $freshToken = is_string($freshTokenRaw) && trim($freshTokenRaw) !== '' ? trim($freshTokenRaw) : null;
        $endpointUrl = route('api.mcp');

        return response()
            ->view('admin.settings.mcp', [
                'mcpConfig' => $config,
                'freshToken' => $freshToken,
                'endpointUrl' => $endpointUrl,
                'antigravitySnippet' => $this->settings->buildAntigravitySnippet($endpointUrl, $freshToken),
                'admins' => User::query()->where('is_admin', true)->orderBy('name')->get(['id', 'name', 'email']),
                'tools' => $this->server->getToolDefinitions(),
                'logs' => McpAuditLog::query()->latest('id')->limit(25)->get(),
            ])
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
                'Pragma' => 'no-cache',
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'allow_publish' => ['nullable', 'boolean'],
            'allow_update' => ['nullable', 'boolean'],
            'allow_delete' => ['nullable', 'boolean'],
            'auto_translate' => ['nullable', 'boolean'],
            'default_user_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->settings->saveConfig([
            'enabled' => $request->boolean('enabled'),
            'allow_publish' => $request->boolean('allow_publish'),
            'allow_update' => $request->boolean('allow_update'),
            'allow_delete' => $request->boolean('allow_delete'),
            'auto_translate' => $request->boolean('auto_translate'),
            'default_user_id' => $data['default_user_id'] ?? null,
        ]);

        return redirect()
            ->to(lroute('admin.mcp'))
            ->with('status', __('admin_mcp.flash_saved'));
    }

    public function generateToken(Request $request): RedirectResponse
    {
        $plain = $this->settings->generateToken();
        $request->session()->put('mcp_fresh_token', $plain);

        return redirect()
            ->to(lroute('admin.mcp'))
            ->with('status', __('admin_mcp.flash_token_generated'));
    }

    public function revokeToken(Request $request): RedirectResponse
    {
        $request->session()->forget('mcp_fresh_token');
        $this->settings->revokeToken();

        return redirect()
            ->to(lroute('admin.mcp'))
            ->with('status', __('admin_mcp.flash_token_revoked'));
    }

    public function testEndpoint(Request $request): RedirectResponse
    {
        $init = $this->server->handleMessage([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => ['protocolVersion' => '2025-03-26'],
        ]);
        $list = $this->server->handleMessage([
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
            'params' => [],
        ]);

        $protocol = (string) ($init['response']['result']['protocolVersion'] ?? '2025-03-26');
        $tools = is_array($list['response']['result']['tools'] ?? null)
            ? $list['response']['result']['tools']
            : [];

        McpAuditLog::record(
            'admin_test',
            'tools/list',
            null,
            McpAuditLog::STATUS_OK,
            'Verified MCP server in-process (' . count($tools) . ' tools)',
            $request->ip(),
            1,
        );

        return redirect()
            ->to(lroute('admin.mcp'))
            ->with('status', __('admin_mcp.flash_test_ok', [
                'count' => count($tools),
                'protocol' => $protocol,
            ]));
    }

    public function clearLogs(): RedirectResponse
    {
        if (McpAuditLog::ensureTableExists()) {
            McpAuditLog::query()->delete();
        }

        return redirect()
            ->to(lroute('admin.mcp'))
            ->with('status', __('admin_mcp.flash_logs_cleared'));
    }
}
