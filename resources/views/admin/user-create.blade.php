<x-admin-layout title="Crear cuenta">
    <div class="reading admin-create-account">
        <section class="section-rule">
            <h2>Datos de la cuenta</h2>
            <form method="post" action="{{ route('admin.users.store') }}" class="form-stack">
                @csrf
                <div>
                    <label for="account-name">Nombre</label>
                    <input id="account-name" name="name" value="{{ old('name') }}" maxlength="22" required autofocus>
                </div>
                <div>
                    <label for="account-username">Nombre de usuario</label>
                    <input id="account-username" name="username" value="{{ old('username') }}" minlength="3" maxlength="12"
                        pattern="[a-z0-9][a-z0-9_-]*" autocomplete="username" required>
                    <p class="muted">Usa minúsculas, números, guiones o guiones bajos.</p>
                </div>
                <div>
                    <label for="account-email">Correo electrónico</label>
                    <input id="account-email" type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
                </div>
                <div>
                    <label for="account-role">Rol</label>
                    <select id="account-role" name="role" required>
                        @foreach($roles as $key => $label)
                            <option value="{{ $key }}" @selected(old('role', \App\Models\User::ROLE_USER) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="account-password">Contraseña</label>
                    <input id="account-password" type="password" name="password" minlength="8" maxlength="64" autocomplete="new-password" required>
                </div>
                <div>
                    <label for="account-password-confirmation">Confirmar contraseña</label>
                    <input id="account-password-confirmation" type="password" name="password_confirmation" maxlength="64" autocomplete="new-password" required>
                </div>
                <div class="form-actions">
                    <a class="button" href="{{ route('admin.users') }}">Cancelar</a>
                    <button type="submit" class="primary">Crear cuenta</button>
                </div>
            </form>
        </section>
    </div>
</x-admin-layout>
