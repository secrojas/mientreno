# Mejoras de entrenamientos: estado y cómo retomar

Estado al 2026-12-29. Fases 0 a 3 en producción (`fe50a8f`). Fase 4 en pausa. No hay trabajo a medias.

## Hecho

| Fase | Commit | Contenido |
|---|---|---|
| 0 | `9b715fd` | Objetivos y totales cuentan solo completados; la duración no se pierde al fallar la validación; distancia de carrera libre. |
| 1 | `a009b07` | Disciplina running/funcional, hora de inicio, calorías, cadencia, duración en un solo campo y formulario único. Con migración. |
| 2 | `e4c1a5b` | Dashboard semana y mes contra el mismo tramo anterior, salud del mes, recientes solo completados. |
| 3 | `fe50a8f` | Sección Metas, tiempos en `h:mm:ss`, formularios a dos columnas, migración de los objetivos de carrera. |

Detalle funcional: [WORKOUTS.md](WORKOUTS.md) y [METAS.md](METAS.md).

## Decisiones

- **Carreras + Objetivos → "Metas".** La carrera ya es el objetivo.
- **Funcional** sin ejercicios, series ni pesos.
- **Disciplina** derivada del tipo.
- **Sincronización:** sin API de Huawei y sin Strava por ahora.

## Pendiente

### En pausa

- Fase 4, importación desde el reloj. Las opciones están en [WORKOUTS.md](WORKOUTS.md).

### Correcciones menores

- `/{business}/races/{id}/edit` devuelve 500 (revisar el resto de los recursos bajo business).
- Las sugerencias de distancia muestran 21 y 42 en lugar de 21,1 y 42,2.
- Las carreras próximas no tienen botón Eliminar.
- Las distribuciones de los reportes muestran funcional con 0%.
- Las vistas de coach suman distancias sin revisar el filtro por completados.
- Favicons `images/favicon-16x16.png` y `32x32` con 404 (visto en local).
- La carrera "Sierra de los Difuntos 2024" tiene fecha 2027: corregir desde la app.
- `error_log` del servidor muestra un warning de `session.gc_divisor`, de la configuración del hosting.

### Del módulo de salud (anterior a este plan)

- Controles médicos periódicos, credencial a pantalla completa y fecha límite de indicaciones en zona local. Ver [SALUD_MEDICA.md](SALUD_MEDICA.md).

## Cómo trabajar

- **Antes de empezar:** `git fetch`; a veces hay cambios hechos en otras sesiones.
- **Tests:** `C:\laragon\bin\php\php-8.2.11\php.exe artisan test` (MySQL de Laragon, base `mientreno_testing`). Última corrida: 265 en verde, unos 6 minutos.
- **CSS:** `public/build` está commiteado. Una clase de Tailwind que no esté compilada no se ve sin `npm run build`.
- **Deploy:** push a `main` (no hay `master`); cualquier push despliega, también los de documentación. Verificar el commit en el servidor; si el webhook devolvió HTML, ver [AUTO_DEPLOY.md](AUTO_DEPLOY.md).

### Cambios con migración sobre datos reales

El procedimiento usado en las fases 1 y 3:

1. Consulta de solo lectura en producción para conocer los datos afectados.
2. Migración que frene sin tocar nada ante un caso no previsto, con respaldo de lo que borre.
3. Backup y ensayo en una base temporal local.
4. Push, y verificación de commit, migración y datos en el servidor.

Los scripts están en `C:\backups\mientreno\scripts\` (fuera del repo, solo en la PC de desarrollo). No manejan credenciales; usan la conexión de la app.

```bash
# Backup (desde Git Bash)
ssh mientreno-prod 'cd ~/public_html/mientreno/app && /opt/cpanel/ea-php84/root/usr/bin/php' < /c/backups/mientreno/scripts/dump.php > db.sql.gz

# Ensayo en una base temporal local (desde la raíz del proyecto)
C:/laragon/bin/php/php-8.2.11/php.exe C:/backups/mientreno/scripts/rehearse.php <ruta>/db.sql.gz
```

El ensayo solo muestra conteos: los valores migrados hay que mirarlos aparte.
