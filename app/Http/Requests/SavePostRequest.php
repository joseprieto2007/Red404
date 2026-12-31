<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePostRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('status')) {
            $this->merge(['status' => 'published']);
        }
        if (! $this->has('participation')) {
            $this->merge(['participation' => 'open']);
        }
    }

    public function authorize(): bool
    {
        $post = $this->route('post');
        if ($post instanceof Post && $post->trashed()) {
            abort(404);
        }

        return ($this->user()?->isAdministrator() || $this->user()?->mayParticipate('publish'))
            && (! $post || $this->user()->can('update', $post));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => $this->route('post') ? ['prohibited'] : ['required', Rule::in(array_keys(Post::TYPE_LABELS))],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'participation' => ['required', Rule::in(['open', 'closed'])],
            'title' => ['required', 'string', 'min:15', 'max:150'],
            'document' => ['required', 'string', 'max:1200000'],
            'category_id' => ['required_without:category_name', 'nullable', 'integer', 'prohibits:category_name'],
            'category_name' => ['required_without:category_id', 'nullable', 'string', 'max:100'],
            'tag_names' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'tag_names.*' => ['required', 'string', 'max:80'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tag_names.required' => 'Añade entre una y cinco etiquetas.',
            'tag_names.min' => 'Añade entre una y cinco etiquetas.',
            'tag_names.max' => 'Puedes añadir hasta cinco etiquetas por publicación.',
            'tag_names.*.max' => 'Cada etiqueta debe tener un nombre válido de hasta 80 caracteres.',
        ];
    }
}
