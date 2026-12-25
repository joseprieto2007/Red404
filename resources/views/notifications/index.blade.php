<x-layout title="Notificaciones">
    <section class="reading">
        <h1>Notificaciones</h1>
        @if($notifications->isNotEmpty())
            <form method="post" action="{{ route('notifications.read-all') }}">
                @csrf @method('PATCH')
                <button type="submit">Marcar todas como leídas</button>
            </form>
        @endif
        <div data-bulk-scope>
            <x-bulk-action-bar :action="route('notifications.bulk-read')" submit-label="Marcar seleccionadas como leídas" />
            <ul class="notification-list">
            @forelse($notifications as $group)
                @php($item = $group['notification'])
                @php($isUnread = $group['unread'] > 0)
                <li @class(['notification-item', 'is-unread' => $isUnread])>
                    @if($isUnread)<input type="checkbox" name="selected[]" value="{{ $item->id }}" data-bulk-item aria-label="Seleccionar notificación">@endif
                    <div class="post-meta">
                        <time datetime="{{ $item->created_at?->toAtomString() }}">{{ $item->created_at?->format('d/m/Y H:i') }} UTC</time>
                        @if($isUnread)<strong>Sin leer</strong>@else<span>Leída</span>@endif
                    </div>
                    <p>
                        @if(isset($item->data['answer_id']))
                            <a href="{{ route('answers.show', [$item->data['post_id'], $item->data['answer_id']]) }}{{ isset($item->data['comment_id']) ? '#comentarios' : '' }}">{{ $labels[$item->type] }}</a>
                        @elseif(isset($item->data['post_id']))
                            <a href="{{ route('posts.show', $item->data['post_id']) }}#comentarios">
                                @if($item->type === 'like' && $group['count'] > 1)
                                    A {{ $group['count'] }} personas les gustó tu publicación.
                                @else
                                    {{ $labels[$item->type] }}
                                @endif
                            </a>
                        @else
                            {{ $labels[$item->type] }}
                        @endif
                    </p>
                    @if(isset($item->data['reason']))<p>{{ $item->data['reason'] }}</p>@endif
                    @if($isUnread)
                        <form method="post" action="{{ route('notifications.read', $item->id) }}">
                            @csrf @method('PATCH')
                            <button class="notification-read-button icon-label" type="submit" aria-label="Marcar como leída">
                                <x-ui-icon name="mail" /> Marcar como leída
                            </button>
                        </form>
                    @else
                        <span class="notification-read-state icon-label"><x-ui-icon name="mail" /> Leída</span>
                    @endif
                </li>
            @empty
                <li class="muted">No hay notificaciones.</li>
            @endforelse
            </ul>
        </div>
        {{ $notifications->links() }}
    </section>
</x-layout>
