# Sistema de Invitaciones - MiEntreno

## Descripción

MiEntreno soporta dos tipos de usuarios:

1. **Usuarios Individuales**: Corredores que se registran sin pertenecer a ningún grupo (`business_id = null`)
2. **Usuarios en un Business**: Miembros de un grupo de entrenamiento que se registran mediante un link de invitación

## Flujos de Registro

### Registro Individual

1. El usuario accede a `/register`
2. Completa el formulario (nombre, email, password, foco del perfil y, si corresponde, la casilla de coach)
3. Se crea con `business_id = null`
4. Puede usar la app de forma individual

### Registro con Invitación

1. Un coach/admin genera un link de invitación para su business
2. Comparte el link con el nuevo miembro
3. El usuario accede al link (ej: `/register?invitation=TOKEN`)
4. Ve un mensaje indicando a qué grupo se está uniendo
5. Completa el formulario
6. Se crea automáticamente vinculado al business

## Generar Links de Invitación

### Opción 1: Comando Artisan (Recomendado)

```bash
php artisan invitation:generate {business_slug}
```

El comando imprime el link completo (`/register?invitation=TOKEN`). El link usa la URL y la clave del entorno donde se ejecuta: para invitar a producción hay que generarlo **en producción**.

### Opción 2: Desde Código PHP

```php
use App\Support\InvitationToken;

$url = url('/register?invitation='.InvitationToken::for($business->id));
```

## Formato del Token

`{business_id}.{firma}`, donde la firma es un HMAC-SHA256 (32 caracteres) calculado con `APP_KEY`.

- No se puede fabricar ni modificar sin la clave de la aplicación
- No requiere tabla de tokens
- No expira y puede reutilizarse
- El `business_id` es visible en el link; lo que se protege es su autenticidad

> Cambiado el 2026-12-28. El formato anterior (`base64("business:{id}")`) se podía falsificar. Los links viejos ya no funcionan: hay que generarlos de nuevo.

## Casos de Uso

### Caso 1: Grupo de Running
Un coach crea su business "Running Team BA" y quiere que sus alumnos se registren:

```bash
php artisan invitation:generate running-team-ba
```

Comparte el link por WhatsApp al grupo de alumnos. Todos se registran automáticamente en el business.

### Caso 2: Usuario Individual
Un corredor accede directamente a `/register` sin invitación. Se registra como usuario individual y usa la app para sus entrenamientos personales.

### Caso 3: Migración de Individual a Business
Un usuario individual puede posteriormente ser agregado a un business por un admin (funcionalidad futura).

## Validaciones

- Un token inválido o alterado rechaza el registro con un mensaje de error
- El business debe tener cupo de alumnos según su plan
- El email debe ser único

## Seguridad

- Los tokens son reutilizables: quien tenga el link puede registrarse en ese business
- Hoy no se puede invalidar un link puntual. Cambiar `APP_KEY` invalida todos, pero también las sesiones y cualquier dato cifrado, así que no es una opción práctica

---

## Roadmap Futuro

**Mejoras posibles:**
1. Tokens con expiración
2. Límite de usos por token
3. Tokens de un solo uso
4. Panel de admin para generar y gestionar invitaciones desde la UI
5. Envío automático de invitaciones por email
6. Invitaciones con rol predefinido (invitar como "runner" o "coach")

---

**Última actualización**: 2026-12-28
