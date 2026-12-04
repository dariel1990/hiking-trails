<?php

namespace App\Models;

use Database\Factories\LightsContestVoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's single vote in a contest. Changing the vote updates this row.
 */
class LightsContestVote extends Model
{
    /** @use HasFactory<LightsContestVoteFactory> */
    use HasFactory;

    protected $fillable = [
        'lights_contest_id',
        'lights_contest_entry_id',
        'user_id',
        'ip_address',
    ];

    public function contest(): BelongsTo
    {
        return $this->belongsTo(LightsContest::class, 'lights_contest_id');
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(LightsContestEntry::class, 'lights_contest_entry_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
