<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');
        if ($post instanceof Post && ! $post->isVisible()) {
            abort(404);
        }

        return $this->user()?->mayParticipate('publish')
            && (! $post || $this->user()->can('update', $post));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => $this->route('post') ? ['prohibited'] : ['required', Rule::in(array_keys(Post::TYPE_LABELS))],
            'title' => ['required', 'string', 'min:15', 'max:150'],
            'document' => ['required', 'string', 'max:1200000'],
            'category_id' => ['required', 'integer'],
            'tags' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'tags.*' => ['required', 'integer', 'distinct'],
        ];
    }
}
