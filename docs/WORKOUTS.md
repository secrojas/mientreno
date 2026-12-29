# Entrenamientos

Estado al 2026-12-29.

## Disciplinas

| Disciplina | Tipos | Qué se registra |
|---|---|---|
| Running | `training_run`, `easy_run`, `long_run`, `intervals`, `tempo`, `recovery`, `race` | Distancia, duración, FC, calorías, cadencia, desnivel, zapatilla, carrera, esfuerzo, notas |
| Funcional | `functional` | Duración, FC, calorías, esfuerzo, notas |

- `discipline` se deriva de `type` al guardar (`Workout::booted`, enum `App\Enums\Discipline`). No se carga a mano.
- En funcional se fuerza `distance = 0` y se anulan desnivel, cadencia, carrera y zapatilla (`WorkoutRequest::prepareForValidation`).
- No se registran ejercicios, series ni pesos, por decisión.

## Tabla `workouts`

| Campo | Notas |
|---|---|
| `date`, `start_time` | La hora es opcional |
| `type`, `discipline` | Ver arriba |
| `status` | `planned`, `completed`, `skipped` |
| `distance`, `planned_distance` | km |
| `duration` | Segundos; se carga en un solo campo `h:mm:ss` |
| `avg_pace` | Segundos por km, calculado |
| `avg_heart_rate`, `calories`, `cadence`, `elevation_gain` | Opcionales |
| `difficulty` | Esfuerzo percibido, 1 a 5 |
| `race_id`, `shoe_id` | Solo del propio usuario |
| `notes`, `skip_reason` | Texto |
| `weather`, `route`, `is_race` | Columnas existentes; `route` queda para una futura importación |

## Reglas

- **Las métricas y los objetivos cuentan solo `completed`.**
- El pace agregado es tiempo total sobre distancia total, usando solo sesiones con ambos datos.
- Un entrenamiento planificado se completa o se saltea desde `workouts.mark-completed` y `workouts.mark-skipped`.

## Dashboard

- Semana y mes en curso, comparados contra el mismo tramo anterior (`MetricsService::getPeriodSummary`).
- Salud del mes: turnos y pendientes (`HealthSummaryService::agenda`).
- Recientes: solo completados.

## Archivos

- `app/Models/Workout.php`, `app/Enums/Discipline.php`
- `app/Http/Controllers/WorkoutController.php`
- `app/Http/Requests/{Workout,StoreWorkout,UpdateWorkout}Request.php`
- `resources/views/workouts/partials/form-fields.blade.php`

## Importación desde el reloj (en pausa)

El usuario usa un Huawei Watch GT 6. Se descartó por ahora la API de Huawei (aprobación por app, posible cuenta de empresa) y también Strava.

Para retomar:

- **Opción preferida:** importar TCX/GPX. Primero hace falta un archivo de muestra para ver si trae FC (Huawei Health: actividad → pestaña Ruta → compartir → Exportar ruta).
- **Alternativa:** leer con IA la captura de la pantalla "Detalles". Sirve también para funcional; tiene costo por uso.

## Pendientes conocidos

- Las distribuciones de los reportes miden por distancia: funcional figura con 0%.
- Las vistas de coach suman distancias sin revisar el filtro por completados.
- El formulario de carga no se probó en navegador antes de publicar.

Ver también [METAS.md](METAS.md).
