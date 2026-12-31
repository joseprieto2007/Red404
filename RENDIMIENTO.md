# Optimizaciones de rendimiento de Red404

Comparativa real antes/después de la auditoría de rendimiento y de las ocho fases de
optimización integradas en `develop`. Todas las cifras de este documento proceden de
mediciones ejecutadas sobre este mismo repositorio y esta misma base de datos; no son
estimaciones.

- **Punto de restauración:** etiqueta `red404-before-performance` (commit `c2547a9`).
- **Rama base de trabajo:** `develop`. `master` no se ha tocado (`abb7312`).
- **Ninguna optimización cambia la experiencia visual, las reglas de negocio ni la
  seguridad:** las capturas y las pruebas funcionales están detalladas más abajo.

---

## 1. Cómo se midió

| Herramienta | Qué mide | Condiciones |
| --- | --- | --- |
| `redbench.php` | Consultas SQL, bytes HTML, gzip y mediana por ruta | CLI (sin opcache), 6 repeticiones, sesión y caché en array |
| `redscale.php` | Escalabilidad con SQLite en memoria (1.000 notificaciones, 205 seguidores, 207 usuarios) | No altera los registros MySQL |
| `rededge.mjs` | DOM, alturas, bytes de avatar, desbordamiento y capturas | Edge headless con CDP, 390/768/1440 px, ambos temas |
| `redinteraction.mjs` | Skeleton inicial, escaneos de `textarea`, sincronización del editor, resultados de búsqueda | Edge headless con CDP |
| `php artisan test --compact` | Regresión funcional | Suite completa |
| `vendor/bin/phpstan analyse` | Regresiones de tipos estáticos | Nivel 7, comparado con el punto de restauración |

Los tiempos de CLI (`redbench`, `redscale`) se ejecutan **sin opcache**, así que sirven
para comparar en condiciones idénticas, no como latencia real de producción. La latencia
real se mide con Edge sobre nginx + php-cgi (opcache activo).

---

## 2. Comparativa antes/después

### 2.1 Consultas SQL por petición (mismas rutas, mismo script)

| Ruta | Consultas antes | Consultas después | HTML antes | HTML después | gzip después |
| --- | --- | --- | --- | --- | --- |
| `/login` | — | **1** | 913.449 B | **35.746 B** | 4.705 B |
| `/` (portada) | 62 | **9** | 1.010.596 B | **133.920 B** | 12.561 B |
| `/?q=Laravel` | 27 | **9** | — | **82.633 B** | 9.296 B |
| `/posts/101` | 18 | **15** | — | **56.204 B** | 7.434 B |
| `/users/joseprieto` | 22 | **10** | — | **46.451 B** | 6.677 B |
| `/users/joseprieto?tab=answers` | 14 | **9** | — | **41.951 B** | 6.176 B |

Consultas que tocan la tabla `roles` en la portada: **54 → 2** (antes se resolvía el rol
de cada autor de forma individual).

### 2.2 Footer binario (aislado, compilación de la vista)

| Métrica | Antes | Después |
| --- | --- | --- |
| Bytes del componente | 901.942 B | **24.239 B** |
| Bytes con gzip | 7.573 B | **1.207 B** |
| Mediana de generación | 48,83 ms | **1,192 ms** |
| Memoria incremental | 1.823.888 B | **103.672 B** |
| Elementos internos del DOM | 3.699 | **1.494** |

La salida es **idéntica byte a byte** respecto a la versión anterior en capturas de 390 y
1440 px, en ambos temas (patrón, dígitos y guías de opacidad 17 % / 7,5 % conservados).

### 2.3 Navegador (Edge headless, mismo guion antes y después)

| Métrica | Antes | Después |
| --- | --- | --- |
| Elementos del DOM en la portada | ≈ 4.616 | **2.410** |
| Solicitudes de avatar en móvil (390 px) | 24 | **4** |
| Bytes de avatar en móvil (primera carga) | 1.393.205 B | **44.511 B** |
| Bytes de avatar en navegaciones siguientes | — | **0 B** (caché reutilizada) |
| Skeleton artificial al abrir la portada | 601 ms | **0 ms** |
| Escaneos globales de `textarea` | 5 | **0** |
| Eventos de sincronización del editor (escribir + mover cursor ×10) | 11 | **1** |
| Resultados de búsqueda (Laravel / sin coincidencias / vacío) | 9 / 0 / 25 | **9 / 0 / 25** (inalterados) |
| Desbordamiento horizontal (390/768/1440) | 0 | **0** |
| Alturas 390 px / 1440 px | 7.458 / 4.759 px | **7.458 / 4.759 px** (iguales) |

Tablet 768 px: la columna de texto pasó de **0 px a 536,891 px** y la altura de la página
de **39.221 px a 5.563 px** (antes el diseño de tres columnas se estrangulaba a 768 px).
Este es el único cambio de disposición visible y es intencionado: el salto a tres columnas
se movió de 48 rem a 64 rem.

### 2.4 Escalabilidad (SQLite en memoria, datos sintéticos)

| Escenario | Consultas antes | Después | Resultado |
| --- | --- | --- | --- |
| Bandeja con 1.000 notificaciones | 6 | **4** | 20 elementos en pantalla, total 1.000, memoria incremental caliente ≈ 2.841.328 → **89.520 B** |
| Publicación con 205 seguidores | 206 | **6** | 205 notificaciones creadas en lotes de 100 |
| Insignia con 207 usuarios | 831 | **7** | 207 asignaciones, por lotes |
| Listado «siguiendo» (20 usuarios) | 28 | **9** | — |
| Listado «seguidores» (20 usuarios) | 24 | **5** | — |
| Listado «me gusta» (20 usuarios) | 27 | **8** | — |

### 2.5 Calidad

| Comprobación | Antes | Después |
| --- | --- | --- |
| Pruebas (`php artisan test --compact`) | 135 pruebas / 968 aserciones | **139 pruebas / 989 aserciones, todas en verde** |
| PHPStan (nivel 7) | 21 errores | **17 errores, todos preexistentes** (ninguno introducido por estas optimizaciones) |
| `vendor/bin/pint --dirty` | — | **pasa** |
| `npm run build` | — | **pasa** (`syntax.js` y `editor.js` siguen cargándose por demanda) |
| `php artisan view:cache` / `git diff --check` | — | **pasan** |

---

## 3. Qué se hizo en cada fase

| Rama | Commit | Cambio interno |
| --- | --- | --- |
| `feature/perf-queries` | `e5fb569` | Roles de autor resueltos con relaciones Eloquent anticipadas; contadores agrupados; totales de perfil y notificaciones reutilizados; contador de notificaciones compartido por petición (sin caché persistente de permisos) |
| `feature/perf-footer` | `26f1acd` | Directiva Blade `@binaryMatrix` + `BinaryFooter::compile()`: la matriz se compila una vez y se omiten las celdas vacías |
| `feature/perf-avatars` | `7ed29e3` | Avatares pequeños diferidos (`loading="lazy"`), miniaturas PNG de 96 px con caché privada versionada, iconos de insignia con URL versionada; se conservan originales, SVG y formatos animados |
| `feature/perf-rendering` | `f4abb29` | Salto a tres columnas a 64 rem; eliminación del skeleton artificial de 2,5 s; observación acotada del DOM; skeletons/insignias visibles solo cuando corresponde; el editor solo serializa al cambiar el contenido |
| `feature/perf-notifications` | `24991fb` | Paginación de notificaciones en SQL (la visibilidad ya excluye `like`); relaciones de reserva recuperadas solo si falta el actor o el título; notificaciones a seguidores en lotes de 100 (entrega síncrona e inmediata conservada) |
| `feature/perf-administration` | `3aa458a` | Sincronización de insignias afectadas por lotes; borrado de publicaciones/roles con `lazyById`/`eachById` para acotar memoria |
| `feature/perf-listings` | `8904a1d` | `Post::forListing()` compartido, autor del perfil reutilizado, roles resueltos en cuenta/moderación, proyecciones de columnas reducidas |
| `feature/perf-validation` | `02e59ec` | Corrección de las regresiones de análisis estático introducidas por las fases anteriores (agregados del perfil, tipos del pivot, paginación por lotes de roles, carrera de escritura de miniaturas) |

Cada rama se integró en `develop` con `--no-ff` y un commit de merge propio.

---

## 4. Qué se conserva (verificado)

- **Páginas y funcionalidades:** todas las rutas, pestañas de perfil, moderación,
  administración, cuentas, notificaciones y editor siguen funcionando (139 pruebas).
- **Diseño, temas y animaciones:** capturas comparadas píxel a píxel en 390/768/1440 px
  en claro y oscuro. Únicas diferencias:
  1. los avatares pequeños usan la miniatura de 96 px (re-muestreo distinto, mismo tamaño
     y recorte circular);
  2. el cambio intencionado de breakpoint a 768 px;
  3. un artefacto de captura: al cambiar de tema, `.category-badge` tiene
     `transition: background-color .15s` y las capturas en oscuro se tomaban a mitad de la
     transición. Con la transición asentada el fondo vuelve a `#0d1117`, igual que en la
     versión original (la regla CSS no cambió).
- **Footer ASCII, insignias animadas y editor enriquecido:** idénticos (footer byte a
  byte; `highlight.js` y el editor siguen cargándose de forma diferida).
- **Autorizaciones y seguridad:** sin cambios en políticas, reglas de validación, rutas,
  CSRF, autorización ni integridad de datos. Los permisos se resuelven en cada petición a
  través de Eloquent, no desde una caché persistente.
- **Respuestas y mensajes:** la apertura local de las respuestas sigue siendo inmediata y
  los medios privados siguen sirviéndose desde su controlador.

---

## 5. Riesgos y limitaciones

- **Sin pruebas de carga concurrente en producción**, sin medición de latencia SMTP real
  y sin grandes volúmenes de MySQL: las cifras de escalabilidad proceden de SQLite en
  memoria y no deben presentarse como rendimiento de producción.
- **Los tiempos de CLI no incluyen opcache.** La comparación es válida en condiciones
  idénticas, pero la latencia real debe medirse contra nginx + php-cgi.
- **Miniaturas de avatar:** se generan bajo demanda con GD. Si GD no está disponible, el
  original es pequeño, está animado o contiene metadatos `eXIf`, se sirve el original. Dos
  peticiones simultáneas pueden generar dos archivos temporales; se conserva el primero y
  el resto se descarta, sin datos corruptos.
- **Conteos del feed** (tipos y categorías) se calculan en cada petición: dos de las nueve
  consultas de la portada. Añadir caché obligaría a invalidarla en cada alta, baja,
  ocultamiento y restauración; solo se justificará si el volumen crece.
- **17 errores PHPStan preexistentes** (anteriores a esta tarea): `AppealController`,
  `BadgeController`, `CatalogController`, `ModerationController`,
  `AnswersSection::toggleMembership()` (método privado sin uso), `Appeal`, `Role` y
  `RoleColor`. Están documentados como deuda pendiente; no se han suprimido con
  anotaciones ni con un baseline.

---

## 6. Trabajo pendiente (evaluado, no realizado)

| Idea | Por qué no se hizo |
| --- | --- |
| Caché de resultados del feed | 2 consultas agregadas de 9; la caché añadiría invalidación y riesgo de datos obsoletos sin beneficio medible actual |
| `loading="lazy"` en imágenes del contenido multimedia | Solo 10 registros de medios; retrasaría la carga de imágenes visibles sin ahorro medible |
| Resaltado de código | Ya está diferido: `syntax.js` (90 kB) solo se descarga si hay bloques `pre code` y termina sin hacer nada cuando no los hay |
| Comentarios ocultos | La visibilidad ya se resuelve en SQL (`Comment::visible()`), con autor y respuestas eager y el total en una consulta |
| Redis, Octane, índices nuevos, motor de búsqueda, microservicios | Requieren evidencia de cuello de botella; introducir dependencias nuevas está fuera del alcance aprobado |
| Corrección de los 17 errores PHPStan preexistentes | Deuda ajena a esta tarea; se puede abordar en una rama dedicada |

---

## 7. Cómo restaurar o repetir

```powershell
# Volver al estado anterior a las optimizaciones
git switch -c restauracion red404-before-performance

# Mediciones (desde la raíz del proyecto)
php "$env:TEMP/opencode/redbench.php"
php "$env:TEMP/opencode/redscale.php"
node "$env:TEMP/opencode/rededge.mjs" final
node "$env:TEMP/opencode/redinteraction.mjs"

# Validación
php artisan test --compact --no-interaction
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse --no-progress --memory-limit=1G --error-format=raw
npm run build
```
