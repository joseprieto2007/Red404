<div class="contents">
    @if($canLike)
        <button type="button" class="post-stat post-like-toggle" wire:click="toggle" wire:loading.attr="disabled" wire:loading.class="is-actioning" wire:target="toggle"
            aria-pressed="{{ $liked ? 'true' : 'false' }}"
            aria-label="{{ $liked ? 'Quitar Me gusta' : 'Dar Me gusta' }} · {{ $count }} Me gusta">
            <strong><span class="action-icon"><x-ui-icon name="heart" /></span> {{ $count }}</strong>
            <span>Me gusta</span>
        </button>
    @else
        <div class="post-stat">
            <strong>{{ $count }}</strong>
            <span>Me gusta</span>
        </div>
    @endif
</div>
