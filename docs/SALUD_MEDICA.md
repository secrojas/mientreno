# Salud Médica y Foco de Perfil

Guía funcional y técnica del módulo de salud (`/salud`).

## Foco de perfil

`users.focus` (`App\Enums\ProfileFocus`): `training` o `health`. Se elige al registrarse y se cambia en el perfil.

`User::prioritizesHealth()` es verdadero con foco `health` y rol distinto de coach o admin. En ese caso:

- `/dashboard` muestra `dashboard-health`
- el menú pone Salud primero y agrupa Entrenamiento aparte

El foco **no es un permiso**: todas las secciones siguen accesibles.

`HealthSummaryService` arma el resumen de ambos dashboards. Las alertas de vencimiento miran solo el vencimiento más lejano de cada tipo de documento, así un certificado renovado silencia al anterior.

## Secciones

| Sección | Ruta | Contenido |
|---|---|---|
| Estudios | `/salud` | Documentos, grupos para compartir, ZIP |
| Órdenes | `/salud/ordenes` | Órdenes médicas |
| Turnos | `/salud/turnos` | Turnos, indicaciones, pendientes, `.ics` |
| Profesionales | `/salud/medicos` | Agenda, lugares de atención, cobertura |
| Preparar consulta | `/salud/turnos/{turno}/preparar` | Preguntas, estudios, link compartible |
| Reporte | `/salud/reporte` | Reporte, PDF y link público |

## Agenda de profesionales

- `doctors.specialties` (JSON) es la fuente; `doctors.specialty` queda como texto para mostrar y se sincroniza en el evento `saving`. Sugerencias en `config/specialties.php`
- Estado (`DoctorStatus`): `active`, `interested`, `former`
- `doctor_locations`: un profesional puede tener varios lugares. Cobertura (`CoverageType`): `covers`, `reimbursement`, `private`, `unknown`
- `DoctorLocation::isCoverageOutdatedFor()` marca la cobertura como desactualizada si se verificó con otra obra social. El filtro "me cubre" la excluye

## Preparar consulta

Guarda las preguntas en `medical_appointments.questions` y crea o actualiza un `MedicalDocumentGroup` ligado al turno. La preselección incluye los estudios vinculados al turno, los del mismo médico y los del último año. Compartir reutiliza el link público de grupos, válido por 168 horas.

## Fechas y horas

`config('app.timezone')` es UTC, pero la hora de un turno se guarda tal como la escribe el usuario. Para comparar turnos hay que usar `MedicalAppointment::localNow()`, nunca `now()`.

Pendiente: la fecha límite de las indicaciones todavía usa `today()` en UTC.

## Privacidad

Los archivos viven en `storage/app/private`, fuera de git. Cada acceso verifica que el registro sea del usuario. Un link compartido es público para quien lo tenga hasta que vence.

## Tests

`ProfileFocusTest`, `ProfessionalAgendaTest`, `ConsultationPreparationTest`, `AppointmentLocalTimeTest` y los `Medical*Test`.

---

**Última actualización**: 2026-12-28
