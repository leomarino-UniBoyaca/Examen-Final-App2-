# Documentación de endpoints

Sistema web de gestión de incapacidades médicas de "Corporate Solutions". El backend se compone de cuatro microservicios independientes desarrollados con PHP, Slim Framework y Eloquent ORM. Cada uno tiene su propia base de datos y solo se comunica con el frontend.

## Información general

Los microservicios se inician cada uno desde su carpeta con `php -S localhost:PUERTO -t public`. El servicio ms-auth usa el puerto 8001, ms-empleados el 8002, ms-incapacidades el 8003 y ms-seguimiento el 8004. Las bases de datos se crean ejecutando el archivo `database/bases_de_datos.sql`.

Todas las respuestas se devuelven en formato JSON con la estructura `{"exito": true, "mensaje": "...", "datos": ...}`. Cuando la validación falla se agrega el campo `errores`, que es un objeto con el nombre del campo y su mensaje (por ejemplo `{"documento": "Ya existe un empleado con este documento"}`). Los códigos HTTP usados son 200 (consulta o modificación correcta), 201 (registro creado), 400 (cuerpo que no es un JSON válido), 401 (token ausente o inválido), 403 (usuario inactivo), 404 (registro inexistente), 409 (operación no permitida por el estado actual) y 422 (datos no válidos).

Todas las rutas, excepto `/estado` y `/login`, exigen la cabecera `Authorization: Bearer TOKEN`, donde el token es el que entrega el inicio de sesión. El microservicio verifica en la base de datos de ms-auth que el token exista, que la sesión esté activa y que el usuario esté habilitado. Las peticiones con cuerpo deben enviarse con `Content-Type: application/json`.

Los estados de una incapacidad son `registrada`, `en_revision`, `aprobada`, `rechazada` y `finalizada`. Los tipos son `enfermedad_general`, `accidente_laboral`, `licencia_medica` e `incapacidad_temporal`. Las fechas se manejan siempre con el formato AAAA-MM-DD.

## Estado de los servicios

### GET /estado (los cuatro microservicios)

No requiere token. Devuelve el nombre del servicio y el estado de cada conexión a base de datos (`base_datos`, y también `base_auth`, `base_empleados` o `base_incapacidades` según el servicio). Responde 200 si todas las conexiones funcionan y 500 si alguna falla. Esta respuesta no usa la estructura común, por ejemplo: `{"servicio": "ms-auth", "base_datos": "conectada"}`.

## ms-auth (puerto 8001)

### POST /login

Inicia sesión. Recibe en el cuerpo `usuario` (nombre de usuario o correo) y `contrasena`. Si las credenciales son correctas genera un token, marca la sesión como activa y responde 200 con `datos.token` y `datos.usuario` (id, nombre, correo, usuario y rol). Si faltan campos responde 422, si las credenciales no coinciden responde 401 con el mensaje "Credenciales incorrectas" y si el usuario está inactivo responde 403.

### POST /logout

Cierra la sesión. No recibe cuerpo. Elimina el token del usuario y marca la sesión como inactiva, por lo que el token deja de servir en todos los microservicios. Responde 200, o 401 si el token ya no es válido.

### GET /validar

Confirma que el token sigue vigente. No recibe cuerpo. Responde 200 con `datos.usuario` o 401 si la sesión no es válida. El frontend lo consulta al cargar cada página protegida.

## ms-empleados (puerto 8002)

### GET /empleados

Lista los empleados, del más reciente al más antiguo. Acepta como parámetros opcionales de la URL `documento` y `area` (búsqueda por coincidencia parcial) y `estado` (`activo` o `inactivo`). Responde 200 con la lista en `datos`, o 422 si el estado no es válido.

### GET /empleados/{id}

Devuelve un empleado. Responde 200 con el empleado en `datos` o 404 si no existe.

### POST /empleados

Registra un empleado. El cuerpo debe incluir `nombres`, `apellidos`, `documento`, `correo`, `telefono`, `cargo`, `area` y `fecha_ingreso`, todos obligatorios. El documento debe tener entre 5 y 30 caracteres alfanuméricos, el teléfono entre 7 y 15 dígitos (puede iniciar con +), el correo debe tener formato válido, y la fecha de ingreso debe ser real, no futura y no anterior a 1950. No se permiten documentos ni correos repetidos. El empleado queda en estado `activo`. Responde 201 con el empleado creado, o 422 con los errores por campo.

### PUT /empleados/{id}

Modifica los datos de un empleado. Recibe los mismos ocho campos del registro y, de forma opcional, `estado`. Aplica las mismas validaciones y el documento y el correo del propio empleado no cuentan como repetidos. Responde 200 con el empleado actualizado, 404 si no existe o 422 con los errores por campo.

### PATCH /empleados/{id}/estado

Cambia solo el estado del empleado. Recibe `estado` con el valor `activo` o `inactivo`. Responde 200 con el empleado actualizado, 404 si no existe o 422 si el valor no es válido. Un empleado inactivo no puede recibir nuevas incapacidades.

## ms-incapacidades (puerto 8003)

### GET /incapacidades

Lista las incapacidades, de la más reciente a la más antigua. Cada elemento incluye además `empleado` (nombres y apellidos) y `empleado_documento`, obtenidos de la base de datos de empleados. Acepta como parámetros opcionales de la URL `empleado_id` (identificador exacto), `empleado` (texto que se busca en documento, nombres y apellidos), `fecha_desde` y `fecha_hasta` (traen las incapacidades que se cruzan con ese rango; con una sola fecha se obtienen las que la cubren), `estado` y `tipo`. Responde 200 con la lista o 422 si algún filtro no es válido.

### GET /incapacidades/{id}

Devuelve una incapacidad con los datos del empleado. Responde 200 o 404 si no existe.

### POST /incapacidades

Registra una incapacidad. El cuerpo debe incluir `empleado_id`, `fecha_inicio`, `fecha_fin`, `tipo`, `diagnostico_general` y `entidad_medica`, y opcionalmente `observaciones`. Valida que el empleado exista y esté activo, que las fechas sean reales, que la fecha de fin no sea menor a la de inicio y que el empleado no tenga otra incapacidad (distinta de rechazada) cuyas fechas se crucen con el rango indicado. El campo `dias_incapacidad` se calcula automáticamente incluyendo el primer y el último día, y el estado inicial es `registrada`. Responde 201 con la incapacidad creada o 422 con los errores por campo.

### PUT /incapacidades/{id}

Modifica una incapacidad. Solo se pueden cambiar `fecha_inicio`, `fecha_fin`, `observaciones` y, de forma opcional, `estado` (si no se envía se conserva el actual). Se aplican las validaciones de fechas y de cruces, y los días se calculan de nuevo. Responde 200 con la incapacidad actualizada, 404 si no existe, 409 si ya está finalizada o 422 con los errores por campo.

### PATCH /incapacidades/{id}/finalizar

Marca la incapacidad como `finalizada`. No recibe cuerpo. Responde 200 con la incapacidad actualizada, 404 si no existe o 409 si ya estaba finalizada o si está rechazada.

## ms-seguimiento (puerto 8004)

### GET /seguimientos

Lista el historial de seguimientos, del más reciente al más antiguo. Acepta como parámetros opcionales de la URL `incapacidad_id`, `estado`, `fecha_desde`, `fecha_hasta` y `usuario` (coincidencia parcial con el responsable). Responde 200 con la lista o 422 si algún filtro no es válido.

### POST /seguimientos

Registra un seguimiento y actualiza el estado de la incapacidad asociada. El cuerpo debe incluir `incapacidad_id`, `fecha`, `comentario` y `estado`, y opcionalmente `usuario_responsable`; si no se envía se toma el usuario que tiene la sesión iniciada. No se aceptan comentarios vacíos, la incapacidad debe existir, el responsable debe ser un usuario activo de ms-auth y una incapacidad rechazada no puede pasar a finalizada. Responde 201 con el seguimiento creado y el campo `incapacidad_estado`, 409 si la incapacidad ya está finalizada o 422 con los errores por campo.

## Usuarios de prueba

La base de datos inicial incluye el usuario `admin` con contraseña `admin123` (rol administrador) y el usuario `gestionhumana` con contraseña `gh123` (rol gestión humana).
