# Revisión previa a la publicación

**Sitio:** Odontología Estética | Pablo López Requena
**Fecha de revisión:** 3 de diciembre de 2026
**Estado:** implementación completa para revisión. **No publicar** hasta resolver
los datos pendientes y validar las afirmaciones con el profesional.

---

## 1. Resumen de esta revisión

Se revisó el sitio completo en escritorio y móvil, se probó el formulario de
punta a punta y se ajustaron puntos de cumplimiento y experiencia:

- Se limitó la difusión a las dos especialidades indicadas: **estética dental**
  e **implantes y prótesis**. Se quitaron “rehabilitación oral”, “control y
  prevención”, “ortodoncia”, “odontopediatría” y “limpieza” de las tarjetas de
  tratamientos y del selector del formulario.
- Se reemplazó el descriptor “estética y rehabilitación oral” por “estética
  dental e implantes” en metadatos, hero, footer, manifest y JSON-LD. También se
  regeneró la imagen Open Graph.
- Se corrigió el foco del menú móvil y el desplazamiento al formulario y al
  panel de éxito.
- Se verificó que no haya fotografías de pacientes ni textos de reseñas.
- Se mantienen visibles los placeholders de matrícula y las imágenes abstractas
  hasta recibir el material real.

---

## 2. Checklist de reglas de comunicación

| Regla | Estado | Dónde se verifica |
| --- | --- | --- |
| Español rioplatense y tono sobrio, profesional | Cumple | Todo el sitio. |
| Sin superlativos, garantías ni promesas de curación | Cumple | Hero, tratamientos, primera consulta y FAQ. |
| Sin precios, descuentos ni promociones | Cumple | No hay importes ni ofertas. |
| Sin llamados de urgencia comercial (“reservá ya”) | Cumple | CTAs: “Solicitar turno”, “Consultá por tu caso”. |
| Frase “Consultá por tu caso” | Cumple | Hero, tratamientos, coberturas, valoración, FAQ. |
| Frase “La primera consulta incluye una evaluación” | Cumple | Primera consulta y panel de turnos. |
| Frase “La cobertura se verifica al confirmar el turno” | Cumple | Coberturas, formulario y primera consulta. |
| Frase “No incluyas datos clínicos en este formulario” | Cumple | Panel de turnos, éxito y FAQ. |
| Frase “Tu solicitud queda pendiente hasta que la clínica la confirme” | Cumple | Panel de éxito y legal del formulario. |
| Frase “La información de este sitio no reemplaza una consulta profesional” | Cumple | FAQ, footer y política de privacidad. |
| Nombre completo, profesión, matrícula y domicilio | Parcial | Nombre, “Odontólogo” y domicilio están. La matrícula sigue como `MP [completar]`. |
| Solo especialidades indicadas | Cumple | Tarjetas, formulario, equipo y metadatos. |
| Sin fotos de pacientes ni textos de reseñas | Cumple | Galería con placeholders abstractos; reseñas solo como número. |
| Galería reservada a espacio, equipo y equipamiento | Cumple | Cuatro imágenes de recepción, consultorio, equipamiento y detalle. |
| Secciones solicitadas | Cumple | Hero, enfoque, tratamientos, equipo, primera consulta, coberturas, tecnología, valoración, turnos, urgencias, ubicación, FAQ, footer. |
| Formulario sin texto libre clínico | Cumple | Solo selects, radio, fecha, nombre y teléfono. |
| Checkbox de privacidad obligatorio | Cumple | `required` en cliente y validación en servidor. |
| Backend con validación, honeypot y rate limit | Cumple | `reservar.php`. |
| Aviso por CallMeBot + respaldo | Implementado, sin probar con credenciales reales | `reservar.php` y `config.example.php`. |
| Almacenamiento fuera de la carpeta pública | Cumple | `data/` hermana de `public_html/`. |
| SEO y datos estructurados | Cumple | Título, meta, OG, JSON-LD `Dentist`, sitemap, robots. |
| Imágenes WebP con lazy loading | Cumple | Galería y equipo. |
| Estado abierto/cerrado con JavaScript | Cumple | Zona horaria `America/Argentina/Buenos_Aires`. |
| Botón de WhatsApp posterior al envío | Cumple | Panel de éxito con mensaje prearmado. |

---

## 3. Datos que debe confirmar el profesional

Completar antes de publicar. Los placeholders están pensados para que se vean a
simple vista y no pasen desapercibidos.

| Dato | Estado actual | Archivo(s) | Acción |
| --- | --- | --- | --- |
| Matrícula profesional | `MP [completar]` | `index.html` (equipo y footer) | Reemplazar por la matrícula real. |
| Teléfono de urgencias | Se usa el teléfono público `+54 261 276-9702` | `index.html` (urgencias) | Confirmar si hay línea dedicada y horario de urgencias. |
| Horario de urgencias | “Lunes a viernes, 9 a 19 h” | `index.html` | Confirmar o corregir. |
| Coberturas | Genéricas: obra social, prepaga, particular | `index.html` (coberturas y formulario) | Agregar prestadores solo si están confirmados. |
| Equipamiento y bioseguridad | Descripciones generales | `index.html` (tecnología) | Validar que reflejen la práctica real. |
| Otros profesionales | No incluidos | `index.html` (equipo) | Agregar si corresponde, con matrícula y especialidad. |
| Fotos reales | Placeholders abstractos | `assets/img/local-*.webp`, `equipo-pablo.webp` | Reemplazar por fotos del espacio/equipo, con autorización. |
| Dominio final | `https://pablolopezrequena.com/` | `index.html`, `sitemap.xml`, `robots.txt` | Confirmar y actualizar si es otro. |
| Puntaje y reseñas | `5.0` y `205` | `index.html`, JSON-LD, `og-image.jpg` | Verificar que sigan vigentes al publicar. |
| Ficha de Google | Enlace `share.google/...` | `index.html`, JSON-LD | Confirmar que sea la ficha correcta. |
| Instagram | `@pablolopezrequena.od` | `index.html` | Confirmar titularidad. |
| Correo de avisos | `turnos@ejemplo.com` | `config/config.php` | Usar una casilla real. |
| Privacidad | Política genérica | `privacidad.html` | Revisión legal y ajuste de plazo de conservación. |

---

## 4. Frases exactas y ubicación

Estas frases se conservaron literalmente. Si se edita el copy, no cambiar su
sentido ni su redacción sin volver a revisar el cumplimiento.

| Frase | Ubicación |
| --- | --- |
| “Consultá por tu caso” | Hero, tratamientos, coberturas, valoración, FAQ. |
| “La primera consulta incluye una evaluación” | Sección primera consulta y panel de turnos. |
| “La cobertura se verifica al confirmar el turno” | Coberturas, formulario y paso “Decidir”. |
| “No incluyas datos clínicos en este formulario” | Panel de turnos y FAQ. |
| “Tu solicitud queda pendiente hasta que la clínica la confirme” | Panel de éxito y legal del formulario. |
| “La información de este sitio no reemplaza una consulta profesional” | FAQ, footer y privacidad. |

---

## 5. Decisiones de contenido

- **Dos especialidades, no cuatro.** El brief indica difundir solo implantes y
  prótesis, y estética dental. Por eso se quitaron las tarjetas de
  rehabilitación oral y control/prevención. La consulta general sigue disponible
  como “Consulta o control” en el formulario, sin presentarla como especialidad.
- **Sin listado de obras sociales.** No se inventaron prestadores. Se usa la
  fórmula “consultanos por tu cobertura” y la verificación al confirmar.
- **Sin casos ni testimonios.** La valoración se muestra como número y enlace a
  Google; no se reproducen textos ni imágenes de pacientes.
- **Galería abstracta.** Las imágenes actuales son placeholders generados, no
  fotos reales ni de stock. Los `alt` aclaran “Imagen de referencia”.
- **Urgencias.** Se usa el teléfono público y el horario de la clínica. Si existe
  una línea específica, debe reemplazarse.
- **Formulario.** Se removieron tipos de consulta ajenos a las especialidades
  indicadas; quedan consulta/control, estética dental, implantes y prótesis, y
  urgencia.

### Decisiones que puede tomar el profesional

- **“Profesional preferido”.** Hoy el consultorio muestra un solo profesional y
  el campo queda como opcional con “Sin preferencia”. Si no se prevén más
  profesionales, se puede quitar para simplificar el formulario.
- **Coberturas.** Si hay prestadores confirmados, agregarlos solo con autorización
  y con la leyenda de verificación al confirmar el turno.
- **Urgencias.** Si existe una línea dedicada, reemplazar el teléfono público y
  ajustar el horario.

---

## 6. Pruebas realizadas

| Prueba | Resultado |
| --- | --- |
| `php -l reservar.php` | Sin errores. |
| `node --check main.js` | Sin errores. |
| POST válido | `200`, `ok:true`, mensaje y `whatsapp_url`. |
| Sin checkbox de privacidad | `422` con error en `privacidad`. |
| Tipo de consulta no permitido | `422` con error en `tipo`. |
| Fecha pasada | `422` con error en `fecha`. |
| Sábado | `422` con error en `fecha`. |
| Honeypot | `200` simulado, sin guardar. |
| Envío demasiado rápido | `200` simulado, sin guardar. |
| Rate limit | `429` con `Retry-After` después de 4 envíos por hora. |
| UTF-8 | Nombres con acentos guardados correctamente. |
| Formulario en navegador | Envío válido, panel de éxito y enlace de WhatsApp. |
| Menú móvil | Abre, cierra con Escape, foco dentro y retorno al botón. |
| Estado abierto/cerrado | Se muestra y actualiza según hora de Mendoza. |
| Preselección de tratamiento | “Consultar” selecciona la especialidad y lleva al formulario. |
| Imágenes lazy | Cargan al hacer scroll; sin errores de consola. |
| Mapa | Carga el iframe de Google Maps y muestra la dirección. |
| Responsive | Sin scroll horizontal a 1440, 1024, 768 y 390 px. |
| Consola | Sin errores de JavaScript en las pruebas. |
| Privacidad | `200`, título correcto. |
| Lighthouse local (móvil emulado) | Performance 95 · Accessibility 100 · Best Practices 100 · SEO 100. |

Las advertencias de Lighthouse sobre compresión, caché y CSS sin usar corresponden
al servidor de desarrollo de PHP, que no aplica `.htaccess`; Apache las resuelve
en producción. El LCP local fue 2,2 s y el CLS 0.

No se probó la entrega real de CallMeBot, Telegram ni email porque no hay
credenciales válidas. Esa prueba debe hacerse en el hosting antes de publicar.

---

## 7. Limitaciones y riesgos

1. **Matrícula sin completar.** Es el bloqueo legal más importante. No publicar
   con `MP [completar]`.
2. **Fotos placeholder.** No representan el consultorio real. Reemplazarlas.
3. **Reseñas y puntaje.** `5.0` y `205` se tomaron del brief. Verificar que sigan
   siendo correctos; el JSON-LD también los declara.
4. **Coberturas genéricas.** Si el consultorio no atiende una obra social o
   prepaga, la redacción actual no lo afirma, pero conviene confirmarlo.
5. **Equipamiento y bioseguridad.** Las descripciones son generales; validar que
   no sugieran tecnología que no se usa.
6. **Privacidad.** La política es una base razonable, pero debe revisarla el
   responsable legal. Definir plazo de conservación y responsable de datos.
7. **Datos de solicitudes.** Se guardan en JSONL fuera de la web. No hay borrado
   automático; implementar una política de retención y backups cifrados.
8. **CallMeBot.** Depende de un servicio externo y de una API key. Si falla, la
   solicitud se guarda y se intenta el respaldo, pero conviene monitorear logs.
9. **Email.** `mail()` puede caer en spam o estar deshabilitado. Telegram es un
   respaldo más confiable.
10. **Mapa.** El iframe de Google puede cargar cookies de terceros; ya está
    declarado en privacidad. Ofrecer el enlace alternativo es correcto.
11. **Dominio.** `pablolopezrequena.com` es un placeholder de configuración.
12. **Datos estructurados.** `aggregateRating` es autodeclarado; Google puede no
    mostrarlo. No afecta la validez del sitio.

---

## 8. Checklist final antes de publicar

- [ ] Reemplazar `MP [completar]` por la matrícula real.
- [ ] Confirmar teléfono y horario de urgencias.
- [ ] Confirmar coberturas y equipamiento.
- [ ] Reemplazar imágenes por fotos reales autorizadas.
- [ ] Confirmar dominio y actualizar canonical, OG, JSON-LD, sitemap y robots.
- [ ] Crear `config/config.php` con datos reales y `IP_SALT` aleatorio.
- [ ] Configurar CallMeBot y probar el aviso.
- [ ] Configurar Telegram o email como respaldo y probarlo.
- [ ] Verificar permisos de `config/` y `data/`.
- [ ] Activar SSL y redirección HTTPS.
- [ ] Probar el formulario en desktop y móvil.
- [ ] Revisar la política de privacidad con el responsable legal.
- [ ] Definir plazo de conservación de solicitudes.
- [ ] Ejecutar Lighthouse o PageSpeed y revisar el resultado.
- [ ] Borrar datos de prueba de `data/` antes de publicar.
- [ ] Confirmar que `config/config.php` no está en el repositorio ni en la web.

---

## 9. Contacto técnico

Este paquete se entrega con `README.md` (instalación, Hostinger, CallMeBot,
Telegram, pruebas y mantenimiento) y este `REVISION.md` (cumplimiento y datos
pendientes).

Ante cualquier cambio de copy, revisar especialmente:

- que no se agreguen especialidades no indicadas;
- que no se prometan resultados;
- que no se publiquen precios ni descuentos;
- que no se incorporen datos clínicos al formulario;
- que las frases exactas se mantengan.
