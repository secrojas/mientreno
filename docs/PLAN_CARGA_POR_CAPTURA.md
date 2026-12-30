# Carga de entrenamientos por captura: plan

Armado el 2026-12-30.

## Estado y cómo retomar

Al 2026-12-30: **fase 1 programada, sin probar contra la API real.** Rama `feat/carga-por-captura`, publicada en `origin` (el deploy solo se dispara con `main`). Fases 2 a 5 sin empezar.

Hecho en la fase 1:

- `app/Contracts/WorkoutImageReader.php`, enlazado en `AppServiceProvider`.
- `app/Services/GeminiWorkoutImageReader.php`: API Interactions (`/v1beta/interactions`), `store: false` porque por defecto Google conserva el pedido, sin `temperature` (deprecada).
- `app/Support/WorkoutCapture/`: `CaptureImage` y `WorkoutReading` (normaliza y descarta valores imposibles).
- `app/Exceptions/WorkoutImageException.php`: mensajes para mostrar a la persona.
- `app/Console/Commands/ReadWorkoutCapture.php` y `gemini` en `config/services.php`.
- `tests/Unit/WorkoutReadingTest.php` y `tests/Feature/GeminiWorkoutImageReaderTest.php`: 19 en verde. La suite completa no se corrió.

Siguiente paso:

1. Tener `GEMINI_API_KEY` en el `.env` local (no está confirmado).
2. Correr, desde Git Bash en la raíz del proyecto:

   ```bash
   /c/laragon/bin/php/php-8.2.11/php.exe artisan workouts:read-capture "D:/Descargas/mientreno/WhatsApp Image 2026-12-29 at 11.48.56.jpeg"
   ```

3. Comparar con la tabla de [Muestras](#muestras) y repetir con la de `11.48.18`.
4. Si pasa, seguir con la fase 2.

Sin verificar contra la API real: la forma de la respuesta y `null` dentro de los `enum` del esquema. Si la primera prueba falla, mirar `storage/logs/laravel.log`.

## Objetivo

Subir la imagen que comparte la app del reloj, leerla con IA, revisar los datos y guardar el entrenamiento.

## Decisiones

| Tema | Decisión |
|---|---|
| Proveedor | Gemini `gemini-3.5-flash-lite`, plan gratuito, detrás de una interfaz |
| Límite | 1 por día y 5 por semana, solo para cargas por imagen. La manual queda libre |
| Sin límite | Marca en el usuario, no el mail en el código |
| Suscripción | Más adelante. Por ahora, botón "quiero más" |
| Guardado | Siempre después de que la persona revisa |
| Imagen | No se guarda |

**Condición para difundirlo (fase 4):** en el plan gratuito Google usa el contenido para mejorar sus productos, puede verlo un revisor humano y pide no enviar datos personales. Antes de publicitarlo a otros usuarios, pasar a plan pago. Además: solo mayores de 18, y usuarios de EEE, Reino Unido o Suiza exigen plan pago.

## Muestras

En `D:\Descargas\mientreno\` (fuera del repo, no commitear: tienen datos personales). Huawei Watch GT 6, solo running. Falta una de funcional.

| Campo | Tarjeta para compartir | Pantalla "Detalles" | Valor esperado |
|---|---|---|---|
| `date` | sí | sí | 2026-12-11 |
| `start_time` | no | sí | 10:45 |
| `distance` | sí | sí | 10.01 |
| `duration` | sí | sí | 3804 |
| `avg_heart_rate` | sí | sí | 149 |
| `elevation_gain` | sí | sí | 58 (de 57,6) |
| `calories` | no | sí | 689 (totales, no las 609 activas) |
| `cadence` | no | sí | 174 |

## Reglas de lectura

- "Carrera (exterior)" es salir a correr: `training_run`. Nunca `race`.
- Gimnasio, fuerza o similar: `functional`. Otro deporte (bici, natación): se rechaza con aviso.
- Dato que no está en la imagen: queda vacío. No se estima.
- Coma decimal y punto de miles. Millas se convierten a km.
- El ritmo no se toma de la imagen: se calcula como en la carga manual.
- El esfuerzo percibido lo completa la persona.

## Fases

### 1. Prueba de lectura

Sin base de datos ni pantallas.

- `App\Contracts\WorkoutImageReader` y `App\Services\GeminiWorkoutImageReader`, con respuesta JSON de esquema fijo y la key en el encabezado, no en la URL.
- `config/services.php`: `gemini.api_key`, `gemini.model`.
- Comando `workouts:read-capture {archivos*}` que imprime lo leído.
- Tests con `Http::fake`: respuesta correcta, imagen que no es un entrenamiento, error, cuota agotada (429).

**Listo cuando** las dos muestras dan los valores de la tabla. Si fallan, se cambia de modelo antes de seguir.

### 2. Carga, revisión y guardado

Datos:

- `workouts.source`: `manual` (por defecto) o `image`, enum `WorkoutSource`. Lo pone el servidor, no llega del formulario. Editar a mano no lo cambia.
- `workout_imports`: `user_id`, `workout_id` (nullable), estado, hash de las imágenes, JSON leído, modelo, `saved_at`.
- `users.ai_consent_at`: aceptación del aviso de privacidad y de ser mayor de 18.

Pantallas:

1. **Subir:** botón "Cargar desde captura" junto a "Nuevo entrenamiento". Galería en el celular; arrastrar o pegar en la compu. De 1 a 3 imágenes, reducidas en el navegador antes de enviar.
2. **Analizar:** animación de escaneo sobre la captura.
3. **Revisar:** reutiliza `workouts/partials/form-fields`, con lo no leído resaltado. Esfuerzo obligatorio.
4. **Guardar:** recalcula ritmo y objetivos como hoy.

Casos:

- Hay un planificado en esa fecha: ofrecer completarlo (`markAsCompleted`) en lugar de crear otro.
- Posible duplicado (misma fecha, distancia y duración): avisar antes de guardar.
- Falla la lectura: mensaje claro y enlace a la carga manual.
- En el listado, marca visible para los cargados por imagen.

Las rutas van en el grupo individual y en `{business}`; probar ambas (ya hay un 500 conocido en recursos bajo business).

### 3. Límites

- `users.unlimited_imports`, fuera de `$fillable`, activado con un comando.
- Cuentan las cargas **guardadas** (`saved_at`), en hora de `app.local_timezone`, semana de lunes a domingo. Borrar el entrenamiento no devuelve el cupo.
- Aparte, máximo 5 análisis por día y por usuario, para proteger la cuota gratuita.
- El cupo restante se muestra antes de subir.
- Al agotarlo: botón "Quiero más", que guarda `users.premium_interest_at`.
- Tests: límites diario y semanal, cambio de semana, usuario sin límite, dos guardados simultáneos.

### 4. Home

- Demo animada en el hero: captura, línea de escaneo, tarjeta armada. Respeta `prefers-reduced-motion`.
- Texto base: "Sacale captura. Nosotros lo anotamos.", "1 por día gratis", "Probado con Huawei".
- La demo usa datos ficticios, no tus capturas.
- **Antes de publicar:** plan pago de Gemini activo y aviso de privacidad revisado.

### 5. Compartir directo desde Android

- `share_target` en `site.webmanifest` más un service worker que reciba el archivo y abra la pantalla de carga.
- Requiere la web instalada como app. No funciona en iPhone.
- Va al final: hay que probarlo en un celular real contra un sitio con HTTPS.

## Puesta en producción

- Trabajar en una rama: cualquier push a `main` despliega.
- Agregar `GEMINI_API_KEY` y `GEMINI_MODEL` al `.env` local y al del servidor.
- Migraciones solo agregan columnas y tabla; igual, backup antes (ver [PLAN_ENTRENAMIENTOS.md](PLAN_ENTRENAMIENTOS.md)).
- `public/build` está commiteado: compilar antes de publicar cambios de estilos.
- Verificar en el servidor el límite de subida de PHP.

## Cuenta por confirmar

- Más marcas: capturas de Garmin, Samsung, Amazfit, Apple.
- Límites gratuitos reales: se ven en AI Studio.
