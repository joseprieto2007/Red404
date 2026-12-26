<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ModerationLog
{
    public const TARGETS = [
        'post' => 'Publicación', 'answer' => 'Respuesta', 'comment' => 'Comentario',
        'user' => 'Cuenta', 'report' => 'Reporte', 'categories' => 'Categoría', 'tags' => 'Etiqueta',
    ];

    public const ACTIONS = [
        'hide' => 'Ocultar', 'restore' => 'Restaurar', 'remove' => 'Retirar', 'delete' => 'Eliminar definitivamente',
        'close' => 'Cerrar hilo', 'reopen' => 'Reabrir hilo', 'classify' => 'Corregir clasificación',
        'resolved' => 'Resolver reporte', 'dismissed' => 'Desestimar reporte',
        'suspend' => 'Suspender', 'lift' => 'Levantar suspensión', 'disable' => 'Deshabilitar',
        'enable' => 'Habilitar', 'create' => 'Crear', 'update' => 'Actualizar',
        'permissions' => 'Actualizar permisos de participación',
        'role:user' => 'Asignar Usuario', 'role:moderator' => 'Asignar Moderador',
        'role:administrator' => 'Asignar Administrador',
    ];

    public function record(?User $actor, string $type, int $id, string $action, string $reason): void
    {
        DB::table('moderation_actions')->insert([
            'actor_id' => $actor?->id,
            'target_type' => $type,
            'target_id' => $id,
            'action' => $action,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}
