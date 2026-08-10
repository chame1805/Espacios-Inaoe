# Manual de usuario — Sistema de Administración de Espacios (INAOE)

Este documento explica, **en español sencillo y sin tecnicismos**, qué pasa cada vez que alguien usa una función del sistema. No hace falta saber programar para entenderlo: cada acción se explica como si le estuvieras contando a alguien qué hace un trámite en una oficina de gobierno — quién lo pide, qué revisa el sistema antes de aceptarlo, y qué termina pasando.

Este manual complementa (no reemplaza) el documento técnico `DIAGRAMAS_SECUENCIA.md`, que trae el mismo contenido pero a nivel de código para quien programa. Aquí, cada sección tiene el mismo número que allá, por si alguien necesita cruzar la referencia.

Dos personas usan el sistema:

- **Alumno**: puede pedir un espacio de trabajo (cubículo, laboratorio, etc.), ver sus propias asignaciones, y editar su perfil.
- **Administrador**: además de todo lo del alumno, puede dar de alta edificios/oficinas/espacios, aprobar o rechazar solicitudes, crear/editar/eliminar usuarios, y llevar el control de periodos académicos.

---

## 1. Iniciar sesión

Cuando alguien escribe su correo y contraseña y da clic en "Entrar", el sistema hace una serie de revisiones **en orden**, deteniéndose en la primera que falle:

1. Revisa que el formulario no haya sido manipulado (una protección invisible llamada "token de seguridad" que se genera cada vez que se abre la página).
2. Revisa que esa persona no haya fallado su contraseña 5 veces seguidas en los últimos 15 minutos — si es así, la bloquea temporalmente 15 minutos más, sin importar si ahora sí escribe bien la contraseña. Esto evita que alguien intente adivinar contraseñas a la fuerza.
3. Revisa que el correo exista en el sistema.
4. Revisa que la contraseña sea correcta.
5. Revisa que la cuenta ya haya sido activada (ver sección 4) — si nunca confirmó su correo, no lo deja entrar aunque la contraseña sea correcta.

Si todo pasa, el sistema "recuerda" quién eres durante el resto de tu visita (esto es lo que técnicamente se llama una "sesión") y te manda a la pantalla principal según tu rol.

---

## 2. Cerrar sesión

Al dar clic en "Cerrar sesión" el sistema pregunta "¿seguro?" para evitar que sea un clic accidental. Si confirmas, borra por completo el recuerdo de que habías iniciado sesión y te regresa a la pantalla de login. A partir de ahí, cualquier intento de usar el sistema te pedirá iniciar sesión de nuevo.

---

## 3. Registro público de un alumno nuevo

Cuando un alumno llena el formulario público de registro (nombre, correo institucional, matrícula, grado, programa, fecha de ingreso, contraseña, teléfono), el sistema revisa uno por uno, en este orden, y se detiene en el primer problema que encuentre:

1. Que ningún campo obligatorio esté vacío.
2. Que el correo tenga formato de correo real.
3. Que la contraseña cumpla el mínimo de seguridad (8 caracteres, con al menos una mayúscula, una minúscula y un número).
4. Que el grado elegido sea uno de los tres que existen (Maestría, Doctorado, Especialidad).
5. Que el programa académico elegido de verdad corresponda a ese grado (por ejemplo, no se puede mezclar un programa de Maestría con el grado Doctorado).
6. Que ese correo o esa matrícula no estén ya registrados por otra persona activa en el sistema.

Si todo está bien, se crea la cuenta pero **todavía no puede usarse** — queda marcada como "pendiente de activar" y se le manda un correo con un enlace de activación. La contraseña nunca se guarda tal cual la escribiste; se guarda una versión cifrada que ni el propio sistema puede "leer al revés".

---

## 4. Activar la cuenta desde el correo

Cuando el alumno da clic en el enlace que llegó a su correo, el sistema revisa:

- Si el enlace no corresponde a ninguna cuenta → mensaje de "enlace inválido".
- Si la cuenta ya estaba activada (por ejemplo, si Gmail "revisó" el link automáticamente antes que el usuario le diera clic) → simplemente confirma que ya está activa, sin mostrar error.
- Si el enlace ya venció (pasaron más de 24 horas desde el registro) → mensaje de "el enlace expiró".
- Si todo está en orden → activa la cuenta de verdad, y desde ese momento el alumno ya puede iniciar sesión.

---

## 5. Recuperar una contraseña olvidada

Este proceso tiene dos pasos:

**Paso 1 — Pedir el enlace de recuperación:** el usuario escribe su correo. El sistema responde **exactamente el mismo mensaje** ("si el correo existe, recibirás instrucciones") sin importar si el correo está registrado o no. Esto es intencional: si el sistema dijera abiertamente "ese correo no existe", cualquiera podría usar ese formulario para averiguar qué correos institucionales están dados de alta. Si el correo sí existe, por detrás se le manda un enlace que solo sirve por 60 minutos.

**Paso 2 — Usar el enlace para poner una contraseña nueva:** el usuario entra al enlace y escribe su nueva contraseña. El sistema revisa que cumpla el mínimo de seguridad y que el enlace siga vigente (no hayan pasado más de 60 minutos ni se haya usado ya antes). Si todo está bien, la contraseña queda actualizada y el enlace deja de servir — no se puede reutilizar dos veces.

---

## 6. Módulo Usuarios

### 6.1 El administrador da de alta un usuario nuevo

El administrador llena el formulario de un usuario nuevo (puede ser alumno o incluso otro administrador — esta es la única forma de crear un administrador; el registro público de la sección 3 nunca lo permite). El sistema revisa que el correo y la matrícula no estén ya usados por otra cuenta activa, y limpia automáticamente cualquier resto de una cuenta vieja desactivada con esos mismos datos. A diferencia del registro público, esta cuenta **nace activa de inmediato** — no necesita confirmar ningún correo.

### 6.2 El administrador edita un usuario existente

El administrador abre el formulario ya precargado con los datos actuales de la persona, los modifica y guarda. El sistema actualiza esos datos directamente; la única protección contra, por ejemplo, poner un correo ya usado por otra persona, la da la base de datos misma (rechaza el cambio con un error si eso pasa).

### 6.3 El administrador elimina un usuario

Esta es la única acción de "eliminar" en todo el sistema que borra de verdad la información (todo lo demás solo la "desactiva", conservándola por si se necesita después). Antes de borrar al usuario, el sistema:

1. Libera cualquier espacio que tuviera asignado (queda disponible para otra persona).
2. Desliga las referencias donde ese usuario aparecía como "quien aprobó" alguna solicitud de otra persona (esas solicitudes se conservan, solo se les quita esa referencia).
3. Borra las asignaciones y solicitudes que eran propiedad de ese usuario.
4. Finalmente borra al usuario mismo.

### 6.4 El administrador activa una cuenta manualmente

Es un atajo para cuando un alumno nunca recibió o nunca encontró su correo de activación. El administrador da clic en "Activar cuenta" y el sistema la marca como activa sin pasar por el correo — el alumno ya puede entrar directo.

### 6.5 Un usuario edita sus propios datos ("Mi perfil")

Cualquier usuario puede editar su información desde su perfil. El sistema siempre sabe de quién son los datos por la sesión activa — nunca por algo que el navegador pudiera mandar manipulado, así que es imposible editar el perfil de alguien más por accidente o a propósito.

Si el usuario cambia su correo, ese cambio **no se aplica de inmediato**: queda "propuesto" y se le manda un enlace de confirmación al correo nuevo. Además, se le avisa por el correo viejo que se solicitó ese cambio, como medida de seguridad — así, si no fuiste tú quien lo pidió, te enteras a tiempo por el correo que sigue siendo válido.

### 6.6 Confirmar el cambio de correo, y cambiar la contraseña propia

Cuando el usuario da clic en el enlace que le llegó al correo nuevo, el sistema confirma el cambio y a partir de ese momento ese correo pasa a ser el oficial de la cuenta.

Para cambiar la contraseña (sin haberla olvidado, solo por gusto de cambiarla), el sistema exige primero escribir la contraseña actual correctamente — si no la sabes, no puedes ponerle una nueva, aunque hayas iniciado sesión.

---

## 7. Módulo Edificios

### 7.1 El administrador da de alta un edificio

Si ya existía un edificio con ese mismo nombre pero estaba desactivado, el sistema **lo reactiva** en vez de crear uno nuevo con el mismo nombre — así conserva el historial de oficinas y espacios que ya tenía ligados. Si el nombre está realmente libre, crea el edificio desde cero.

### 7.2 El administrador edita un edificio

Se actualizan los datos directamente. A diferencia de crearlo, aquí no se revisa si el nuevo nombre ya lo tiene otro edificio.

### 7.3 El administrador elimina (desactiva) un edificio

Eliminar un edificio nunca lo borra de verdad — lo desactiva, junto con **todas sus oficinas y todos sus espacios**, en cadena. No revisa si esos espacios tenían gente con una asignación vigente en ese momento.

---

## 8. Módulo Oficinas

### 8.1 El administrador da de alta una oficina

Cada oficina tiene un código único. Si el administrador intenta crear una oficina con un código que ya existía (aunque estuviera desactivada), el sistema simplemente actualiza esa oficina existente y la reactiva, en vez de rechazar la operación.

### 8.2 El administrador edita una oficina

El administrador puede cambiar cualquier dato, incluida la capacidad máxima de espacios que caben ahí. Importante: si baja o sube ese número, el sistema **no vuelve a revisar** cuántos espacios ya tiene esa oficina en ese momento — ese límite solo se aplica cuando se crea un espacio nuevo (ver 9.1), no de forma retroactiva.

### 8.3 El administrador elimina (desactiva) una oficina

Desactiva la oficina y todos los espacios que cuelgan de ella, en cadena. A diferencia de eliminar un espacio directamente (9.3), aquí el sistema **no cancela** ninguna asignación o solicitud vigente que hubiera en esos espacios — simplemente deja de mostrarlos, aunque por dentro sigan "aprobados".

---

## 9. Módulo Espacios

### 9.1 Crear un espacio de trabajo

Antes de crear el espacio, el sistema revisa dos cosas:

1. **Que la oficina no esté llena** — cada oficina tiene un límite máximo de espacios que se le puede asignar (configurado al crearla/editarla, ver 8.1/8.2). Si ya se alcanzó ese límite, no deja crear uno más.
2. **Que no haya ya otro espacio con el mismo nombre en esa misma oficina** — no importa si se escribió con mayúsculas o minúsculas distintas, cuenta como el mismo nombre.

Si pasa ambas revisiones, el espacio se crea.

### 9.2 Editar un espacio

Se pueden cambiar todos sus datos, incluso moverlo a otra oficina o edificio, o marcarlo manualmente como "disponible" aunque en ese momento tenga una asignación vigente. Al editar no se repiten las revisiones de capacidad de oficina ni de nombre duplicado que sí se hacen al crear.

### 9.3 Eliminar (desactivar) un espacio

Este es el más cuidadoso de los tres "eliminar" de este bloque (edificio/oficina/espacio): antes de desactivar el espacio, el sistema **sí cancela** cualquier asignación aprobada y cualquier solicitud pendiente que tuviera ese espacio en ese momento, para que no queden trámites "colgando" sobre algo que ya no existe.

---

## 10. Módulo Solicitudes

### 10.1 Un alumno pide un espacio

El alumno llena el formulario (tipo de trámite, espacio deseado, periodo, fechas, motivo) y lo envía. Antes de aceptar la solicitud, el sistema revisa en orden:

1. Si su límite de tiempo académico ya venció (cada nivel tiene un número máximo de periodos: Especialidad 2, Maestría 7, Doctorado 10) — si ya venció, no lo deja pedir ni renovar nada.
2. Si es una solicitud de espacio nuevo: que no tenga ya un espacio asignado activo, y que no tenga ya otra solicitud pendiente para ese mismo espacio (para evitar duplicados por doble clic).
3. Si es una renovación o cancelación: que no tenga ya otra solicitud pendiente del mismo tipo para esa misma asignación.
4. Que el periodo académico elegido esté habilitado por el administrador (ver 12.2) — un alumno solo puede elegir un periodo que el administrador ya haya "abierto" para recibir solicitudes.

Si todo pasa, la solicitud se guarda como "pendiente" y de inmediato se le muestra al alumno la confirmación en pantalla — el correo de aviso se manda por separado, sin hacerlo esperar a que ese correo termine de enviarse.

### 10.2 El administrador aprueba una solicitud

"Aprobar" no es solo cambiar una etiqueta — dispara efectos distintos según qué tipo de solicitud sea:

- **Espacio nuevo**: nace la asignación real, el espacio pasa a estar "ocupado", y automáticamente se cancelan otras solicitudes que hubiera pendientes de ese mismo alumno o de otros alumnos pidiendo ese mismo espacio (ya no aplica dárselo a alguien más).
- **Renovación**: se extiende la fecha de fin de la asignación que ya tenía.
- **Cancelación**: aprobar una cancelación en realidad **ejecuta** esa cancelación — libera el espacio y lo deja disponible.

Al aprobar, además se marca automáticamente el "Sí" del alumno en el reporte de asistencia del periodo elegido, y se le manda un correo avisándole que su solicitud fue aprobada.

### 10.3 El administrador rechaza una solicitud que aún estaba pendiente

Como la solicitud nunca llegó a convertirse en una asignación real, rechazarla es simple: solo cambia su estado y le avisa al alumno por correo. No hay nada más que revertir.

### 10.4 El administrador cancela una solicitud que YA había sido aprobada

Este caso es distinto al anterior: como aquí sí existía una asignación real (el espacio de verdad estaba ocupado por ese alumno), cancelarla **sí revierte** esa asignación — el espacio vuelve a estar disponible, y se le quita al alumno el "Sí" que tenía marcado en el reporte de asistencia.

### 10.5 Un alumno retira su propia solicitud

Un alumno puede "arrepentirse" y retirar una solicitud que él mismo mandó, siempre y cuando siga pendiente. El sistema tiene un candado extra aquí que no existe para el administrador: revisa que la solicitud sea realmente de ese alumno y que siga pendiente — un alumno nunca puede aprobar nada, solo cancelar lo suyo.

---

## 11. Módulo Asignaciones

### 11.1 El administrador crea una asignación directa (sin pasar por una solicitud)

Es un atajo para cuando el administrador quiere darle un espacio a un alumno directamente, sin que el alumno tenga que pedirlo primero. El sistema revisa que el alumno no tenga ya un espacio activo y que el periodo sea válido, calcula automáticamente hasta cuándo le corresponde ese espacio según su nivel académico (Especialidad 1 año, Maestría 3 años, Doctorado 5 años), y crea la asignación ya aprobada. Queda registrada exactamente igual que si hubiera pasado por el proceso normal de solicitud (módulo 10) — en los reportes no se distingue una de la otra.

### 11.2 El administrador cancela una asignación desde este módulo

Libera el espacio, sincroniza la solicitud original para que no quede marcada como "aprobada" en la otra pantalla, y le quita al alumno el "Sí" del reporte de asistencia del periodo vigente.

---

## 12. Módulo Reporte de Alumnos

### 12.1 El administrador cambia el estatus de un alumno

El estatus (Activo, Semipresencial, Estancia, Trabaja modalidad remota, Permiso, Baja, Graduado) solo puede ser uno de esos siete valores — el sistema lo revisa siempre en el servidor, sin importar qué mande el navegador.

### 12.2 El administrador activa o desactiva un periodo académico

Este switch es, en la práctica, **el interruptor general** de "¿se pueden mandar solicitudes de espacio ahorita?" — un alumno solo puede elegir, al pedir un espacio (ver 10.1), un periodo que el administrador haya activado aquí primero. Solo puede haber un periodo activo a la vez entre las dos columnas del sistema (Enero-Julio y Agosto-Diciembre): activar uno apaga automáticamente el otro.

---

## Glosario rápido

| Palabra que puedes ver en el sistema | Qué significa en español llano |
|---|---|
| Sesión | El sistema "recordando" que ya iniciaste sesión, mientras navegas de una pantalla a otra. |
| Token / enlace de un solo uso | Un código secreto y aleatorio que se manda por correo o se guarda temporalmente, para probar que de verdad eres tú (por ejemplo, al activar tu cuenta o recuperar tu contraseña). Vence después de un tiempo. |
| Desactivar / soft-delete | "Eliminar" algo sin borrarlo de verdad — solo deja de aparecer en las listas, pero la información se conserva. Es lo que pasa con edificios, oficinas y espacios. |
| Eliminar de verdad / hard-delete | Borrar la información por completo, sin poder recuperarla. Solo pasa al eliminar un usuario. |
| Whitelist / lista blanca | Una lista fija de valores permitidos (por ejemplo, los 7 estatus posibles de un alumno) — cualquier otro valor se rechaza automáticamente. |
| Periodo habilitado | El periodo académico (semestre) que el administrador dejó "abierto" para que los alumnos puedan pedir o renovar espacios en ese momento. |
