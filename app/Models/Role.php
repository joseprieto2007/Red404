<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property string|null $label
 * @property string|null $post_color
 * @property bool $post_color_enabled
 */
#[Fillable(['name', 'label', 'description', 'color', 'post_color_enabled', 'post_color', 'guard_name', 'sort_order'])]
class Role extends SpatieRole
{
    public const PERMISSION_GROUPS = [
        'participation' => [
            'label' => 'Participación',
            'permissions' => User::PARTICIPATION_PERMISSIONS,
        ],
        'moderation' => [
            'label' => 'Moderación',
            'permissions' => [
                'moderate-content' => 'Revisar reportes, moderar hilos y corregir clasificaciones',
                'review-reports' => 'Revisar, aceptar y descartar reportes',
                'moderate-posts' => 'Ocultar, restaurar y gestionar publicaciones',
                'classify-posts' => 'Corregir categorías y etiquetas de publicaciones',
                'suspend-users' => 'Suspender temporalmente cuentas regulares',
            ],
        ],
        'administration' => [
            'label' => 'Administración',
            'permissions' => [
                'administer' => 'Gestionar cuentas, roles, permisos y catálogos',
                'manage-users' => 'Crear, editar y eliminar cuentas',
                'manage-catalog' => 'Gestionar categorías y etiquetas',
                'manage-badges' => 'Crear, asignar y administrar insignias',
                'manage-roles' => 'Crear y configurar roles y permisos',
                'pin-posts' => 'Fijar y desfijar publicaciones',
                'delete-posts' => 'Eliminar publicaciones definitivamente',
            ],
        ],
    ];

    protected function casts(): array
    {
        return [
            'post_color_enabled' => 'boolean',
        ];
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return self::query()->orderBy('label')->pluck('label', 'name')->all();
    }

    public function displayLabel(): string
    {
        return $this->label ?: str($this->name)->headline()->toString();
    }

    public function postColor(): ?string
    {
        return $this->post_color_enabled ? $this->post_color : null;
    }
}
