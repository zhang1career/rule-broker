<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventMeta extends Model
{
    /**
     * @var string
     */
    protected $table = 'event_meta';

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
        'code',
        'name',
        'description',
    ];

    /**
     * @param string $eventCode
     * @return int|null
     */
    public static function getEventIdByEventCode(string $eventCode): ?int
    {
        $eventMeta = self::where('code', $eventCode)->first();
        return $eventMeta ? $eventMeta->id : null;
    }
}

