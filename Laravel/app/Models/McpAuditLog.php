<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class McpAuditLog extends Model
{
    public const STATUS_OK = 'ok';
    public const STATUS_ERROR = 'error';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'method',
        'tool_name',
        'guide_id',
        'status',
        'summary',
        'ip_address',
        'latency_ms',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'guide_id' => 'integer',
            'latency_ms' => 'integer',
        ];
    }

    /**
     * Auto-heal missing `mcp_audit_logs` table on shared/cPanel deployments before migrate runs.
     */
    public static function ensureTableExists(): bool
    {
        try {
            if (Schema::hasTable('mcp_audit_logs')) {
                return true;
            }

            Schema::create('mcp_audit_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('method', 64)->index();
                $table->string('tool_name', 80)->nullable()->index();
                $table->unsignedBigInteger('guide_id')->nullable()->index();
                $table->string('status', 20)->default('ok')->index();
                $table->string('summary', 255);
                $table->string('ip_address', 64)->nullable();
                $table->unsignedInteger('latency_ms')->default(0);
                $table->timestamps();
            });

            return Schema::hasTable('mcp_audit_logs');
        } catch (\Throwable) {
            return Schema::hasTable('mcp_audit_logs');
        }
    }

    public static function record(
        string $method,
        ?string $toolName,
        ?int $guideId,
        string $status,
        string $summary,
        ?string $ipAddress = null,
        int $latencyMs = 0,
    ): void {
        if (! self::ensureTableExists()) {
            return;
        }

        try {
            self::query()->create([
                'method' => mb_substr($method, 0, 64),
                'tool_name' => $toolName !== null ? mb_substr($toolName, 0, 80) : null,
                'guide_id' => $guideId,
                'status' => $status === self::STATUS_ERROR ? self::STATUS_ERROR : self::STATUS_OK,
                'summary' => mb_substr(trim($summary) !== '' ? trim($summary) : $method, 0, 255),
                'ip_address' => $ipAddress !== null ? mb_substr($ipAddress, 0, 64) : null,
                'latency_ms' => max(0, $latencyMs),
            ]);
        } catch (\Throwable) {
            // Audit logging failure must never abort MCP responses.
        }
    }
}
