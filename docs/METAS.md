# Metas: carreras y constancia

En producción desde el 2026-12-29 (`fe50a8f`). Reemplaza a las antiguas secciones "Carreras" y "Objetivos".

## Idea

- **Carreras:** el objetivo es la carrera misma (fecha, distancia, tiempo objetivo y resultado).
- **Constancia:** objetivos que se miden con los entrenamientos (distancia, pace, frecuencia).

El tipo de objetivo `race` ya no existe. Duplicaba a la carrera.

## Rutas

| Ruta | Destino |
|---|---|
| `GET /metas` (`metas.index`) | `MetasController@index` |
| `GET /races`, `GET /goals` | Redirigen a `/metas`, conservando el prefijo de business |
| `races.*`, `goals.*` sin `index` ni `show` | Alta, edición y baja |

Las mismas rutas existen bajo `/{business}`.

## Carreras

- Estados: `upcoming`, `completed`, `dns`, `dnf`.
- **Próximas:** estado `upcoming` y fecha de hoy en adelante.
- **Pasadas:** cualquier otro estado, o fecha anterior a hoy.
- `target_time` y `actual_time` se guardan en segundos y se cargan como `h:mm:ss` (trait `ParsesDurations`, compartido con los entrenamientos).
- Validación en `RaceRequest`. Las notas admiten 20000 caracteres porque acumulan las de los objetivos migrados.

## Constancia

| Tipo | `target_value` | Progreso (solo entrenamientos completados) |
|---|---|---|
| `distance` | `{distance, period}` | Km del período en curso |
| `pace` | `{pace}` en segundos por km | Promedio de los últimos 5 con pace |
| `frequency` | `{sessions, period}` | Sesiones del período en curso |

- Estados: `active`, `completed`, `abandoned`, `paused`.
- Validación en `GoalRequest`; el formulario arma el JSON `target_value` con JavaScript.
- El progreso se recalcula al crear, editar o borrar entrenamientos (`GoalProgressService`).
- La columna `goals.race_id` se conserva, pero ningún formulario la usa.

## Vínculo entrenamiento–carrera

`workouts.race_id` solo admite carreras del propio usuario. Antes del 2026-12-29, editar un entrenamiento de una carrera pasada borraba el vínculo; lo cubre `tests/Feature/WorkoutRaceLinkTest.php`.

## Migración de los objetivos de carrera

`database/migrations/2026_12_29_000002_move_race_goals_to_races.php`:

1. Busca la carrera de cada objetivo: `race_id` propio o, si no, la única carrera del usuario a 2 días o menos de `target_date`.
2. Si alguno no tiene destino claro, falla sin modificar nada.
3. Copia cada objetivo a `goals_race_backup`, pasa tiempo y descripción a la carrera y borra el objetivo.
4. Quita `race` del enum `goals.type`.

En producción migró 5 objetivos a 6 carreras existentes. La tabla `goals_race_backup` sigue ahí; se puede borrar cuando ya no haga falta poder revertir.

## Archivos

- `app/Http/Controllers/{Metas,Race,Goal}Controller.php`
- `app/Http/Requests/{Race,Goal}Request.php`, `app/Http/Requests/Concerns/ParsesDurations.php`
- `resources/views/metas/index.blade.php`, `resources/views/{races,goals}/`
- `tests/Feature/{MetasController,RaceController,GoalController,RaceGoalMigration}Test.php`

## Pendientes conocidos

- `/{business}/races/{id}/edit` devuelve 500. Se infiere que el slug llega al controller en lugar del modelo; podría afectar también a editar y borrar carreras, objetivos y entrenamientos bajo business.
- `Race::commonDistances()` usa claves decimales: las sugerencias muestran 21 y 42 en lugar de 21,1 y 42,2.
- Las carreras próximas no tienen botón Eliminar.
- El tiempo real registrado en el progreso de un objetivo viejo no se copió a `races.actual_time`; queda en la tabla de respaldo.
