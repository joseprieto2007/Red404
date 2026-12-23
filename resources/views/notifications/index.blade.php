<x-layout title="Notificaciones">
    <section class="reading">
        <h1>Notificaciones</h1>
        @if($notifications->isNotEmpty())
            <form method="post" action="{{ route('notifications.read-all') }}">
                @csrf @method('PATCH')
                <button type="submit">Marcar todas como leídas</button>
            </form>
        @endif
        <ul class="post-list">
            @forelse($notifications as $item)
                <li>
                    <div class="post-meta">
                        <time datetime="{{ $item->created_at?->toAtomString() }}">{{ $item->created_at?->format('d/m/Y H:i') }} UTC</time>
                        @unless($item->read_at)<strong>Sin leer</strong>@endunless
                    </div>
                    <p>
                        @if(isset($item->data['answer_id']))
                            <a href="{{ route('answers.show', [$item->data['post_id'], $item->data['answer_id']]) }}{{ isset($item->data['comment_id']) ? '#comentarios' : '' }}">{{ $labels[$item->type] }}</a>
                        @elseif(isset($item->data['post_id']))
                            <a href="{{ route('posts.show', $item->data['post_id']) }}#comentarios">{{ $labels[$item->type] }}</a>
                        @else
                            {{ $labels[$item->type] }}
                        @endif
                    </p>
                    @if(isset($item->data['reason']))<p>{{ $item->data['reason'] }}</p>@endif
                    @unless($item->read_at)
                        <form method="post" action="{{ route('notifications.read', $item->id) }}">
                            @csrf @method('PATCH')
                            <button type="submit">Marcar como leída</button>
                        </form>
                    @endunless
                </li>
            @empty
                <li class="muted">No hay notificaciones.</li>
            @endforelse
        </ul>
        {{ $notifications->links() }}
    </section>
</x-layout>
