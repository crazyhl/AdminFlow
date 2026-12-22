<?php

namespace AdminFlow\CMS\Models;

use AdminFlow\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Hugo 导入批次记录
 *
 * @property int $id
 * @property string $mode
 * @property string $status
 * @property string $source_path
 * @property string $source_type
 * @property string|null $source_name
 * @property int|null $source_batch_id
 * @property int|null $user_id
 * @property array<string, int>|null $stats
 * @property array<int, array<string, mixed>>|null $report
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 */
class ImportBatch extends Model
{
    public const SOURCE_PATH = 'path';

    public const SOURCE_UPLOAD = 'upload';

    public const MODE_DRY_RUN = 'dry_run';

    public const MODE_APPLY = 'apply';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    /**
     * @var string
     */
    protected $table = 'cms_import_batches';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'mode',
        'status',
        'source_path',
        'source_type',
        'source_name',
        'source_batch_id',
        'user_id',
        'stats',
        'report',
        'started_at',
        'finished_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stats' => 'array',
            'report' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sourceLabel(): string
    {
        if ($this->source_name !== null && trim($this->source_name) !== '') {
            return $this->source_name;
        }

        return $this->source_path;
    }

    public function sourceTypeLabel(): string
    {
        return $this->source_type === self::SOURCE_UPLOAD ? '上传 ZIP' : '服务器目录';
    }
}
