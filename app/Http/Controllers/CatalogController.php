<?php

namespace App\Http\Controllers;

use App\Actions\ModerationLog;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private ModerationLog $log) {}

    public function index(Request $request, string $catalog): View
    {
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', Rule::in(['active', 'disabled'])],
        ]);
        $query = $this->model($catalog)->newQuery();
        if (isset($input['q'])) {
            $query->whereLike('name', '%'.$input['q'].'%');
        }
        $query->when($input['state'] ?? null, fn ($entries, string $state) => $entries->where('is_active', $state === 'active'));

        return view('admin.catalog', [
            'catalog' => $catalog,
            'entries' => $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(string $catalog): View
    {
        return view('admin.catalog-create', ['catalog' => $catalog]);
    }

    public function manage(string $catalog, int $item): View
    {
        return view('admin.catalog-manage', [
            'catalog' => $catalog,
            'entry' => $this->model($catalog)->newQuery()->findOrFail($item),
        ]);
    }

    public function store(Request $request, string $catalog): RedirectResponse
    {
        return $this->save($request, $catalog, $this->model($catalog));
    }

    public function bulk(Request $request, string $catalog): RedirectResponse
    {
        $input = $request->validate([
            'selected' => ['required', 'array', 'list', 'min:1'],
            'selected.*' => ['required', 'integer', 'distinct'],
            'action' => ['required', Rule::in(['disable', 'enable', 'remove'])],
            'reason' => ['required', 'string', 'max:1500'],
        ]);

        DB::transaction(function () use ($request, $catalog, $input): void {
            $entryModel = $this->model($catalog);
            foreach ($entryModel->newQuery()->whereIn('id', $input['selected'])->lockForUpdate()->get() as $entry) {
                $assigned = $entry instanceof Category
                    ? Post::withTrashed()->where('category_id', $entry->id)->exists()
                    : DB::table('post_tag')->where('tag_id', $entry->id)->exists();
                if ($input['action'] === 'remove' && $assigned) {
                    throw ValidationException::withMessages(['selected' => 'No se puede eliminar un elemento asignado a publicaciones.']);
                }

                if ($input['action'] === 'remove') {
                    $entry->delete();
                } else {
                    $isActive = $input['action'] === 'enable';
                    $entry->forceFill([
                        'is_active' => $isActive,
                        'disabled_at' => $isActive ? null : ($entry->disabled_at ?? now()),
                    ])->save();
                }

                $this->log->record($request->user(), $catalog, $entry->id, $input['action'], $input['reason']);
            }
        }, 3);

        return back()->with('status', count($input['selected']).' elementos actualizados.');
    }

    public function update(Request $request, string $catalog, int $item): RedirectResponse
    {
        return $this->save($request, $catalog, $this->model($catalog)->newQuery()->findOrFail($item));
    }

    private function save(Request $request, string $catalog, Category|Tag $record): RedirectResponse
    {
        $isCategory = $record instanceof Category;
        $input = $request->validate([
            'name' => ['required', 'string', 'max:'.($isCategory ? 100 : 80)],
            'is_active' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1500'],
        ]);
        $name = Str::squish($input['name']);
        $column = $isCategory ? 'slug' : 'key';
        $key = $isCategory ? Str::slug($name) : Str::lower($name);
        $unique = Rule::unique($catalog, $column);
        if ($record->exists) {
            $unique->ignore($record);
        }
        validator(['name' => $key], ['name' => ['required', 'max:'.($isCategory ? 100 : 80), $unique]])->validate();

        DB::transaction(function () use ($request, $catalog, $record, $input, $name, $key, $column): void {
            $action = $record->exists ? 'update' : 'create';
            $entry = $record->exists ? $record->newQuery()->lockForUpdate()->findOrFail($record->id) : $record;
            $isActive = $request->boolean('is_active');
            $entry->fill([
                'name' => $name,
                $column => $key,
                'is_active' => $isActive,
                ...($entry instanceof Category ? ['disabled_at' => $isActive ? null : ($entry->disabled_at ?? now())] : []),
            ])->save();
            $this->log->record($request->user(), $catalog, $entry->id, $action, $input['reason']);
        }, 3);

        return back()->with('status', 'Se guardó el elemento del catálogo.');
    }

    public function destroy(Request $request, string $catalog, int $item): RedirectResponse
    {
        $input = $request->validate(['reason' => ['required', 'string', 'max:1500']]);

        DB::transaction(function () use ($request, $catalog, $item, $input): void {
            $entry = $this->model($catalog)->newQuery()->lockForUpdate()->findOrFail($item);
            $assigned = $entry instanceof Category
                ? Post::withTrashed()->where('category_id', $entry->id)->exists()
                : DB::table('post_tag')->where('tag_id', $entry->id)->exists();

            if ($assigned) {
                throw ValidationException::withMessages(['name' => 'Reasigna las publicaciones que usan este elemento antes de eliminarlo.']);
            }

            $entry->delete();
            $this->log->record($request->user(), $catalog, $item, 'remove', $input['reason']);
        }, 3);

        return back()->with('status', 'Se eliminó el elemento del catálogo.');
    }

    private function model(string $catalog): Category|Tag
    {
        return $catalog === 'categories' ? new Category : new Tag;
    }
}
