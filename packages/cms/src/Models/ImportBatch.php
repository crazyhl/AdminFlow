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
}
