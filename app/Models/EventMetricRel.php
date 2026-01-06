<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventMetricRel extends Model
{
    /**
     * @var string
     */
    protected $table = 'em';

    /**
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @var array
     */
    protected $fillable = [
        'eid',
        'mc',
    ];

    /**
     * 根据 eventId 查询 metric_code 数组
     *
     * @param int $eventId
     * @return array
     */
    public static function getMetricCodesByEventId(int $eventId): array
    {
        return self::where('eid', $eventId)
            ->pluck('mc')
            ->toArray();
    }
}

