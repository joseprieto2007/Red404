@props(['route', 'liked' => false, 'count', 'ownerId'])
@if(auth()->user()?->mayParticipate('like') && auth()->id() !== $ownerId)
    <form action="{{ $route }}" method="post">
        @csrf @method($liked ? 'DELETE' : 'PUT')
        <button class="discussion-action icon-label" type="submit" aria-pressed="{{ $liked ? 'true' : 'false' }}" aria-label="{{ $liked ? 'Quitar Me gusta' : 'Dar Me gusta' }}{{ $count ? ' · '.$count : '' }}">
            <x-ui-icon name="heart" /> Me gusta @if($count)<span>{{ $count }}</span>@endif
        </button>
    </form>
@elseif(auth()->guest())
    <a class="discussion-action action-like icon-label" href="{{ route('login') }}" aria-label="Inicia sesión para dar Me gusta">
        <x-ui-icon name="heart" /> Me gusta @if($count)<span class="action-count">{{ $count }}</span>@endif
    </a>
@elseif($count)
    <span class="discussion-count icon-label"><x-ui-icon name="heart" /> {{ $count }} Me gusta</span>
@endif
