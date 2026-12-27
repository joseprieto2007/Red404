<x-admin-layout :title="'Cuenta de '.$target->name">
    <div class="reading">
        <section class="admin-user-summary" aria-labelledby="account-summary">
            <x-avatar :user="$target" class="admin-user-avatar" />
            <div class="admin-user-details">
                <h2 id="account-summary">{{ $target->name }}</h2>
                <p class="admin-user-role">{{ '@'.$target->username }} · {{ $target->roleLabel() }}</p>
                @if($admin)
                    <p class="admin-user-email">{{ $target->email }} · {{ $target->hasVerifiedEmail() ? 'Correo verificado' : 'Correo pendiente' }}</p>
                @endif
            </div>
        </section>
        @if($target->disabled_at)<p class="notice">Cuenta deshabilitada.</p>@endif
        @if($target->suspended_until?->isFuture())
            <p class="notice">Suspendida hasta {{ $target->suspended_until->format('d/m/Y H:i') }} UTC.</p>
        @endif
        @if($admin)
            <section class="section-rule">
                <h2>Insignias</h2>
                @if($target->badges->isNotEmpty())
                    <div class="admin-badge-list" aria-label="Insignias asignadas">
                        @foreach($target->badges as $badge)
                            <div class="admin-badge-item">
                                <span class="badge-icon" style="--badge-color: {{ $badge->color }}">
                                    @if($badge->icon_path)
                                        <img src="{{ $badge->iconUrl() }}" loading="lazy" alt="">
                                    @else
                                        {!! $badge->icon_svg !!}
                                    @endif
                                </span>
                                <span>{{ $badge->name }}</span>
                                <form method="post" action="{{ route('admin.users.badges.destroy', [$target, $badge]) }}" data-confirm="¿Retirar esta insignia de la cuenta?" data-confirm-danger="true">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="danger">Retirar</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="muted">Esta cuenta todavía no tiene insignias.</p>
                @endif
                @php($availableBadges = $badges->reject(fn ($badge) => $target->badges->contains($badge)))
                @if($availableBadges->isNotEmpty())
                    <form method="post" action="{{ route('admin.users.badges.store', $target) }}" class="form-stack">
                        @csrf
                        <div>
                            <label for="account-badges">Agregar insignias por nombre</label>
                            <div class="admin-badge-picker" id="account-badges">
                                @foreach($availableBadges as $badge)
                                    <label class="admin-badge-option">
                                        <input type="checkbox" name="badge_ids[]" value="{{ $badge->id }}">
                                        <span class="badge-icon" style="--badge-color: {{ $badge->color }}">
                                            @if($badge->icon_path)
                                                <img src="{{ $badge->iconUrl() }}" loading="lazy" alt="">
                                            @else
                                                {!! $badge->icon_svg !!}
                                            @endif
                                        </span>
                                        <span>{{ $badge->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <small>Selecciona una o varias insignias para agregarlas en un solo envío.</small>
                        </div>
                        <button type="submit">Agregar insignias seleccionadas</button>
                    </form>
                @else
                    <p class="muted">No hay más insignias disponibles para asignar.</p>
                    <a class="button primary" href="{{ route('admin.badges.create') }}">Crear nueva insignia</a>
                @endif
            </section>
        @endif
        @can('suspend', $target)
            <section class="section-rule">
                <h2>Suspensión temporal</h2>
                <form method="post" action="{{ route('admin.users.update', $target) }}" class="form-stack" data-confirm="¿Confirmar esta acción sobre la participación?">
                    @csrf @method('PATCH')
                    <div>
                        <label for="suspension-action">Acción</label>
                        <select id="suspension-action" name="action">
                            <option value="suspend">Suspender temporalmente</option>
                            <option value="lift">Levantar suspensión</option>
                        </select>
                    </div>
                    <div><label for="hours">Duración en horas (para suspender)</label><input id="hours" name="hours" type="number" min="1" max="8760" value="24"></div>
                    <div><label for="suspension-reason">Motivo</label><textarea id="suspension-reason" name="reason" rows="2" maxlength="1500" required></textarea></div>
                    <button type="submit">Aplicar acción sobre la participación</button>
                </form>
            </section>
        @endcan
        @if($admin)
            <section class="section-rule">
                <h2>Rol y permisos</h2>
                <form method="post" action="{{ route('admin.users.update', $target) }}" class="form-stack" data-confirm="¿Cambiar el rol de esta cuenta?">
                    @csrf @method('PATCH')
                    <input type="hidden" name="action" value="role">
                    <div>
                        <label for="account-role">Asignar rol</label>
                        <select id="account-role" name="role">
                            @foreach($roles as $key => $label)
                                <option value="{{ $key }}" @selected($target->role === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label for="role-reason">Motivo</label><textarea id="role-reason" name="reason" rows="2" maxlength="1500" required></textarea></div>
                    <button type="submit">Guardar rol</button>
                </form>
            </section>
            <section class="section-rule">
                <h2>Permisos de participación</h2>
                <p>Selecciona los permisos que se deben retirar a esta cuenta. Los permisos de moderación y administración dependen del rol.</p>
                <form method="post" action="{{ route('admin.users.update', $target) }}" class="form-stack" data-confirm="¿Aplicar estas restricciones de participación?">
                    @csrf @method('PATCH')
                    <input type="hidden" name="action" value="permissions">
                    <fieldset>
                        <legend>Permisos retirados</legend>
                        @foreach($permissions as $key => $label)
                            <label><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $target->denied_permissions ?? [], true))> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <div><label for="permissions-reason">Motivo</label><textarea id="permissions-reason" name="reason" rows="2" maxlength="1500" required></textarea></div>
                    <button type="submit">Guardar permisos</button>
                </form>
            </section>
            <section class="section-rule">
                <h2>Acceso a la cuenta</h2>
                <form method="post" action="{{ route('admin.users.update', $target) }}" class="form-stack" data-confirm="¿Cambiar el acceso de esta cuenta?">
                    @csrf @method('PATCH')
                    <input type="hidden" name="action" value="{{ $target->disabled_at ? 'enable' : 'disable' }}">
                    <div><label for="account-reason">Motivo</label><textarea id="account-reason" name="reason" rows="2" maxlength="1500" required></textarea></div>
                    <button type="submit">{{ $target->disabled_at ? 'Habilitar cuenta' : 'Deshabilitar cuenta' }}</button>
                </form>
            </section>
            <section class="section-rule">
                <h2>Eliminar cuenta</h2>
                <p class="muted">Esta acción elimina definitivamente la cuenta, sus publicaciones y toda su actividad relacionada.</p>
                <form method="post" action="{{ route('admin.users.destroy', $target) }}" class="form-stack" data-confirm="¿Eliminar definitivamente esta cuenta y todo su contenido? Esta acción no se puede deshacer." data-confirm-danger="true">
                    @csrf @method('DELETE')
                    <div><label for="delete-account-reason">Motivo</label><textarea id="delete-account-reason" name="reason" rows="2" maxlength="1500" required data-autosize></textarea></div>
                    <button type="submit" class="danger">Eliminar definitivamente</button>
                </form>
            </section>
        @endif
    </div>
</x-admin-layout>
