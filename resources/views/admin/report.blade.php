<x-admin-layout :title="'Reporte #'.$report->id">
    <div class="admin-target-grid">
        <section class="admin-target-preview" aria-labelledby="reported-content-title">
            <header class="post-heading">
                <div class="post-kicker">
                    <span class="post-type">{{ $kindLabel }} #{{ $report->target_id }}</span>
                    @if($post->category)<span>{{ $post->category->name }}</span>@endif
                    <span>{{ $post->trashed() ? 'Retirada' : ($post->hidden_at ? 'Oculta' : 'Visible') }}</span>
                </div>
                <h2 id="reported-content-title" class="admin-target-title">{{ $post->title }}</h2>
                <div class="post-meta">
                    <x-author :user="$post->author" />
                    <a href="{{ route('admin.target', [$kind, $report->target_id]) }}">Gestionar publicación</a>
                </div>
            </header>
            <div class="rich-text post-body">{{ $body }}</div>
            @if($post->tags->isNotEmpty())
                <ul class="post-tags admin-target-tags" aria-label="Etiquetas">
                    @foreach($post->tags as $tag)
                        <li><span class="tag">{{ $tag->name }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
        <aside class="admin-target-actions admin-report-details" aria-label="Gestión del reporte">
            <section class="section-rule">
                <h2>Detalle del reporte</h2>
                <p><strong>{{ $reasons[$report->reason] }}</strong></p>
                @if($report->detail)<p>{{ $report->detail }}</p>@endif
                <p class="muted">{{ $report->reporter ? '@'.$report->reporter : 'Cuenta eliminada' }} · {{ $report->created_at }} UTC</p>
            </section>
            <section class="section-rule">
                @if($report->status === 'pending')
                    <h2>Registrar revisión</h2>
                    <form method="post" action="{{ route('admin.reports.review', $report->id) }}" class="form-stack" data-confirm="¿Registrar esta decisión?">
                        @csrf @method('PATCH')
                        <div>
                            <label for="decision-{{ $report->id }}">Decisión</label>
                            <select id="decision-{{ $report->id }}" name="status">
                                <option value="resolved">Resolver</option>
                                <option value="dismissed">Desestimar</option>
                            </select>
                        </div>
                        <div>
                            <label for="resolution-{{ $report->id }}">Resolución</label>
                            <textarea name="resolution" id="resolution-{{ $report->id }}" rows="3" maxlength="2000" required></textarea>
                        </div>
                        <button type="submit" class="primary">Registrar revisión</button>
                    </form>
                @else
                    <h2>Revisión registrada</h2>
                    <p><strong>{{ $statuses[$report->status] }}</strong></p>
                    <p>{{ $report->resolution }}</p>
                    <p class="muted">{{ $report->reviewer ?? 'Cuenta eliminada' }} · {{ $report->reviewed_at }} UTC</p>
                @endif
            </section>
        </aside>
    </div>
</x-admin-layout>
