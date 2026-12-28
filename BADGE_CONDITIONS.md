# Sistema de condiciones para insignias

Esta fase añade condiciones automáticas a insignias independientes. No incluye familias, niveles ni exclusividad entre insignias.

## Condiciones disponibles

| Identificador | Condición | Parámetro | Unidad |
|---|---|---:|---|
| `manual` | Asignación manual | Ninguno | — |
| `role` | Pertenencia a uno o varios roles | Roles | — |
| `posts_count` | Publicaciones visibles publicadas | Entero >= 1 | Publicaciones |
| `questions_count` | Preguntas visibles publicadas | Entero >= 1 | Preguntas |
| `contributions_count` | Aportes visibles publicados | Entero >= 1 | Aportes |
| `comments_count` | Comentarios visibles realizados | Entero >= 1 | Comentarios |
| `replies_count` | Respuestas visibles a comentarios | Entero >= 1 | Respuestas |
| `answers_count` | Respuestas visibles publicadas | Entero >= 1 | Respuestas |
| `solutions_count` | Comentarios visibles marcados como solución | Entero >= 1 | Soluciones |
| `resolved_posts_count` | Preguntas propias con un comentario marcado como solución | Entero >= 1 | Preguntas resueltas |
| `likes_received_count` | Me gusta en publicaciones y respuestas visibles | Entero >= 1 | Me gusta |
| `followers_count` | Seguidores actuales | Entero >= 1 | Seguidores |
| `bookmarks_received_count` | Guardados de publicaciones propias por otros usuarios | Entero >= 1 | Guardados |
| `account_age_days` | Antigüedad de la cuenta | Entero >= 1 | Días |
| `account_age_months` | Antigüedad de la cuenta | Entero >= 1 | Meses |
| `account_age_years` | Antigüedad de la cuenta | Entero >= 1 | Años |

Las publicaciones, comentarios, respuestas, likes y guardados solo cuentan si sus registros son visibles y no están eliminados. Los borradores no cuentan. `solutions_count` usa comentarios visibles marcados como `is_answer`; `resolved_posts_count` cuenta preguntas propias que tienen uno de esos comentarios.

## Variables de leyenda

Las condiciones numéricas permiten:

- `{cantidad}`: requisito configurado.
- `{progreso}`: valor actual del usuario.
- `{faltantes}`: diferencia restante, nunca negativa.
- `{usuario}`: nombre del usuario.
- `{otorgadas}`: poseedores actuales de la insignia.
- `{unidad}`: unidad declarada por la condición.

Las condiciones manuales y por rol solo permiten `{usuario}` y `{otorgadas}`. Las variables desconocidas se rechazan; no se interpretan expresiones ni código.

## Arquitectura

- `BadgeConditionCatalog` es el catálogo centralizado. Contiene identificador, etiqueta, descripción, tipo, unidad, variables y eventos afectados.
- `EvaluateBadgeConditions` obtiene la métrica una vez por condición durante cada evaluación, determina elegibilidad y registra la asignación con `source=condition`.
- Las asignaciones manuales y por rol conservan sus fuentes (`manual` y `role`) y sus mecanismos actuales.
- `is_permanent` permite conservar una insignia automática aunque el progreso vuelva a estar por debajo del requisito. Por defecto es falso.
- Las evaluaciones automáticas se ejecutan solo después de eventos relevantes. La antigüedad se revisa mediante `forum:evaluate-badge-conditions`, programado diariamente.
- La evaluación administrativa de una insignia existente usa lotes de 100 usuarios.

## Añadir una condición

1. Agregar la definición al método `BadgeConditionCatalog::all()`.
2. Añadir su resolución en `BadgeConditionCatalog::value()`.
3. Declarar sus variables, unidad y eventos.
4. Conectar el evento relevante con `EvaluateBadgeConditions::forUser()`.
5. Añadir pruebas para el umbral, valores inferiores/superiores, pérdida de progreso y asignaciones repetidas.

El campo existente `rule_type` almacena los identificadores estables y `rule_value` el requisito numérico. Esto permite incorporar posteriormente familias que compartan la misma condición sin cambiar el motor de evaluación.
