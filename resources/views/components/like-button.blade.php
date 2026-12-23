@props(['route', 'liked' => false, 'count', 'ownerId'])
@if(auth()->user()?->mayParticipate('like') && auth()->id() !== $ownerId)
    <form action="{{ $route }}" method="post">
        @csrf @method($liked ? 'DELETE' : 'PUT')
        <button type="submit" aria-pressed="{{ $liked ? 'true' : 'false' }}" aria-label="{{ $liked ? 'Quitar Me gusta' : 'Dar Me gusta' }}">Me gusta · {{ $count }}</button>
    </form>
@else
    <span class="muted">{{ $count }} Me gusta</span>
@endif
