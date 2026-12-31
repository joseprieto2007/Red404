<?php

namespace App\Models;

use Database\Factories\MediaUploadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property int|null $user_id
 * @property int|null $post_id
 * @property int|null $answer_id
 * @property string $path
 */
#[Fillable(['user_id', 'path'])]
class MediaUpload extends Model
{
    /** @use HasFactory<MediaUploadFactory> */
    use HasFactory, HasUuids;

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @return BelongsTo<Answer, $this> */
    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class);
    }
}
