<x-admin-layout :title="'Apelación #'.$appeal->id">
    <div class="admin-target-actions">
        <section class="section-rule">
            <h2>Detalle de la apelación</h2>
            <p><strong>{{ $appeal->user ? '@'.$appeal->user->username : 'Cuenta eliminada' }}</strong></p>
            <p>{{ $appeal->reason }}</p>
            <p class="muted">{{ $appeal->created_at }} UTC</p>
        </section>
        <section class="section-rule">
            @if($appeal->status === \App\Models\Appeal::STATUS_PENDING)
                <h2>Gestionar apelación</h2>
                <form method="post" action="{{ route('admin.appeals.review', $appeal) }}" class="form-stack" data-confirm="¿Registrar esta decisión?">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="appeal-resolution">Resolución</label>
                        <textarea id="appeal-resolution" name="resolution" rows="4" maxlength="2000" required></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="decision" value="accepted" class="primary">Aceptar apelación</button>
                        <button type="submit" name="decision" value="rejected" class="danger">Rechazar apelación</button>
                    </div>
                </form>
            @else
                <h2>Resolución registrada</h2>
                <p><strong>{{ $statuses[$appeal->status] }}</strong></p>
                <p>{{ $appeal->resolution }}</p>
                <p class="muted">{{ $appeal->reviewer?->username ?? 'Cuenta eliminada' }} · {{ $appeal->reviewed_at }} UTC</p>
            @endif
        </section>
    </div>
</x-admin-layout>
