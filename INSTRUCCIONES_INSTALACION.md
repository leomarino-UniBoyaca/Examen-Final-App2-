# Instrucciones de instalación y ejecución

Sistema web de gestión de incapacidades médicas

## Requisitos previos

El equipo debe tener instalados Git, PHP 8 o superior, Composer y MySQL, y debe contar con conexión a internet para descargar las dependencias. Todos los comandos de este documento se ejecutan en el "Símbolo del sistema" (CMD) de Windows. Para confirmar que las herramientas están disponibles se ejecutan los siguientes comandos:

```
git --version
php -v
composer -V
mysql --version
php -m
```

La lista que entrega `php -m` debe incluir el módulo "pdo_mysql". Si alguno de los comandos no se reconoce, la herramienta no está en el PATH del equipo y debe usarse su ruta completa o solicitar que se agregue.

## Obtención del código

Se crea una carpeta de trabajo y se clonan los dos repositorios de GitHub en carpetas con nombre fijo, de modo que las rutas de los pasos siguientes sean exactas. Las direcciones `URL_BACKEND` y `URL_FRONTEND` se reemplazan por las de los repositorios.

```
mkdir C:\Proyectos\incapacidades
cd C:\Proyectos\incapacidades
git clone URL_BACKEND backend
git clone URL_FRONTEND frontend
```

Se aclara que, si el equipo no tiene la unidad C: disponible para escritura, puede usarse otra carpeta y reemplazar `C:\Proyectos\incapacidades` en todos los comandos posteriores.

## Creación de las bases de datos

El servicio de MySQL debe estar iniciado. El archivo `database\bases_de_datos.sql` crea las cuatro bases (ms_auth_db, ms_empleados_db, ms_incapacidades_db y ms_seguimiento_db) con sus tablas y datos iniciales. Se ejecuta con el siguiente comando, que solicita la contraseña de MySQL (si el usuario root no tiene contraseña, se elimina la opción `-p`):

```
cd C:\Proyectos\incapacidades\backend
mysql -u root -p < database\bases_de_datos.sql
```

Para comprobar el resultado se ejecuta el siguiente comando, que debe listar las cuatro bases:

```
mysql -u root -p -e "SHOW DATABASES LIKE 'ms_%';"
```

Si el comando `mysql` no está disponible, el mismo archivo puede importarse desde phpMyAdmin con la opción "Importar".

## Dependencias y archivos de configuración

Los repositorios no incluyen la carpeta "vendor" ni el archivo ".env", por lo que deben generarse en cada microservicio. Se ejecutan los siguientes comandos, uno por servicio:

```
cd C:\Proyectos\incapacidades\backend\ms-auth
composer install
copy .env.example .env

cd C:\Proyectos\incapacidades\backend\ms-empleados
composer install
copy .env.example .env

cd C:\Proyectos\incapacidades\backend\ms-incapacidades
composer install
copy .env.example .env

cd C:\Proyectos\incapacidades\backend\ms-seguimiento
composer install
copy .env.example .env
```

Luego se revisa que cada archivo ".env" tenga los datos de MySQL del equipo. Los valores `DB_USER` y `DB_PASS` deben coincidir con el usuario y la contraseña de MySQL (por defecto, `root` y vacío). Para ver el contenido de uno de ellos:

```
type C:\Proyectos\incapacidades\backend\ms-auth\.env
```

Si el equipo usa otra contraseña, se edita el archivo ".env" de los cuatro servicios con el Bloc de notas o con Visual Studio Code.

## Inicio de los servicios

Se requieren cinco ventanas del Símbolo del sistema, una por cada microservicio y una para el frontend. Todas deben permanecer abiertas mientras se usa la aplicación. En cada ventana se ejecutan los dos comandos correspondientes.

Ventana 1, servicio de autenticación:

```
cd C:\Proyectos\incapacidades\backend\ms-auth
php -S localhost:8001 -t public
```

Ventana 2, servicio de empleados:

```
cd C:\Proyectos\incapacidades\backend\ms-empleados
php -S localhost:8002 -t public
```

Ventana 3, servicio de incapacidades:

```
cd C:\Proyectos\incapacidades\backend\ms-incapacidades
php -S localhost:8003 -t public
```

Ventana 4, servicio de seguimiento:

```
cd C:\Proyectos\incapacidades\backend\ms-seguimiento
php -S localhost:8004 -t public
```

Ventana 5, frontend:

```
cd C:\Proyectos\incapacidades\frontend
php -S localhost:5600
```

Se aclara que el mensaje "Module openssl is already loaded" que puede aparecer al iniciar PHP es una advertencia que no afecta el funcionamiento.

## Acceso y verificación

La aplicación se abre en el navegador con la siguiente dirección:

```
http://localhost:5600/login.html
```

El inicio de sesión se realiza con el usuario `admin` y la contraseña `admin123` (también existe el usuario `gestionhumana` con la contraseña `gh123`). Al ingresar se muestra el Inicio, donde la tabla "Estado de los servicios" debe presentar los cuatro microservicios como "Disponible" con sus bases de datos conectadas.

También puede verificarse cada servicio de forma individual abriendo en el navegador las direcciones `http://localhost:8001/estado`, `http://localhost:8002/estado`, `http://localhost:8003/estado` y `http://localhost:8004/estado`, que deben responder con el valor "conectada" en cada base de datos.

## Solución de problemas frecuentes

Si un servicio aparece como "Sin respuesta" en el Inicio, su ventana no está abierta o se cerró por un error; se vuelve a ejecutar el comando de inicio de ese servicio. Si PHP informa "Failed to listen", el puerto está ocupado por otro programa y debe cerrarse ese programa. En el caso del frontend puede usarse otro puerto (por ejemplo 5601) y abrir `http://localhost:5601/login.html`; los puertos de los microservicios, en cambio, están definidos en el archivo `js\config.js` del frontend y no deben cambiarse sin modificarlo también.

Si un servicio aparece como "Con fallas", la conexión a MySQL no se estableció: se confirma que MySQL esté iniciado, que las bases existan y que `DB_USER` y `DB_PASS` del archivo ".env" sean correctos. Si aparece el error "could not find driver", falta habilitar el módulo "pdo_mysql" en el archivo `php.ini`. Si PHP informa que no encuentra `vendor/autoload.php`, no se ejecutó `composer install` en esa carpeta.

Si el inicio de sesión muestra "No se pudo conectar con el servicio", el servicio de autenticación (puerto 8001) no está en ejecución. Si la página carga sin estilos, el comando del frontend se ejecutó desde una carpeta distinta de `frontend`.
