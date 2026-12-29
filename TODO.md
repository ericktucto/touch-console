# TODO de touch-console

## Objetivo

`touch-console` es la consola de las aplicaciones de [Touch](https://github.com/ericktucto/touch): lista las rutas,
compila el contenedor, vacía las cachés, diagnostica la configuración y sirve la aplicación en desarrollo. Es un
paquete aparte (`ericktucto/touch-console`), hecho con `symfony/console`, y solo usa la API pública (`@api`) de Touch
`v1.12.0`.

Lo primero es que se lea fácil, tanto lo que imprime cada comando como el código del paquete.

## Ahora

### `v0.1.0`: la primera versión

**Por qué.** Para ver las rutas, compilar el contenedor o vaciar las cachés al desplegar había que escribir código o
borrar carpetas a mano. El 2026-12-29 el autor decidió que la consola va en un repositorio aparte, eligió sus
comandos y creó el repositorio `ericktucto/touch-console`. El plan empezó en el `TODO.md` de Touch, que hizo antes lo
que la consola necesita (Touch `v1.12.0` y `touch-data` `v0.2.0`, ya publicadas).

**Objetivo:** que `vendor/bin/touch-console` liste las rutas, compile el contenedor, vacíe las cachés, diagnostique
la configuración y sirva la aplicación en desarrollo, sin configurar nada más que `bootstrap/app.php`.

**Terminado cuando:** los nueve comandos funcionen con tests en un proyecto de prueba, con `symfony/console` 7.4 y 8;
`composer check` esté en verde, también en la CI; y esté publicada en Packagist.

#### Decisiones

1. **Repositorio aparte**, decidido por el autor: `ericktucto/touch-console`. Usa Touch como cualquier aplicación,
   solo con su API pública (`@api`); lo que falte se añade a Touch en una versión menor (así fue `v1.12.0`).
2. **Los comandos de `v0.1.0`**, elegidos por el autor:

   | Comando | Qué hace |
   |---|---|
   | `route:list` | Las rutas: método, ruta, nombre, handler (`UserController::show`, o `Closure` con su archivo y línea) y middleware (los de la ruta y su grupo). Filtra por método, ruta o nombre, y con `--json` da JSON |
   | `route:url <nombre> id=5` | La URL de una ruta con nombre, con `generateUrl()` |
   | `serve` | El servidor de PHP (`php -S`) en `127.0.0.1:8000` sobre `public/`, con `--host` y `--port`. Los archivos que existen en `public/` se sirven como son. Solo para desarrollo, y lo dice |
   | `container:compile` | Compila el contenedor al desplegar, no en la primera petición |
   | `cache:clear` | Vacía el contenedor compilado y las cachés que declaran los providers (decisión 5) |
   | `container:list [filtro]` | Las entradas del contenedor |
   | `about` | Versiones de PHP, de Touch y de los paquetes `touch-*`, providers, extensiones (`mbstring`, `apcu`, `redis`), si el contenedor está compilado y los proxies de confianza |
   | `config:show [clave]` | `config.yml` con las variables de entorno ya puestas, en YAML, con las contraseñas, tokens, secretos y claves ocultos |
   | `config:check` | Arranca la aplicación y dice si algo falla (YAML, una variable de entorno, un provider, una definición), con código de salida `1` |

   Los demás (`down`/`up`, generadores `make:*`, `shell`, `clockwork:clean`) esperan a hablarlo con el autor. Los
   que traerán otros paquetes (`touch-migrations`, `touch-auth`) esperan a esos paquetes, y con ellos el punto de
   extensión para registrar comandos.
3. **`bootstrap/app.php` y `vendor/bin/touch-console`**, decidido por el autor: el proyecto crea la aplicación y sus
   rutas en `bootstrap/app.php`, que devuelve el `Application`; `public/index.php` queda en
   `(require dirname(__DIR__) . '/bootstrap/app.php')->run();`. El paquete trae el ejecutable, que encuentra la raíz
   del proyecto por el autoload de Composer y carga ese archivo; si no existe o no devuelve un `Application`, lo
   dice y explica cómo crearlo. Nada que copiar.
4. **Con `symfony/console`**, decidido por el autor: es el estándar, cada comando es una clase corta, y trae ayuda,
   tablas y autocompletado. `touch-migrations` lo podrá reutilizar.
5. **Cada provider dice qué caché tiene**, decidido por el autor: Touch añade una interfaz `@api` pequeña,
   `CachingProvider`, con un método que devuelve las carpetas que se pueden vaciar cuando sea, porque se vuelven a
   llenar solas. La implementan `TwigProvider` (cuando su opción `cache` es una carpeta) y el `DataProvider` de
   `touch-data`. `cache:clear` vacía lo que digan, más el contenedor compilado, que encuentra solo. No toca
   sesiones ni límites de peticiones. Vacía el contenido y deja la carpeta; se niega a vaciar la raíz del proyecto o
   una carpeta fuera de él.
6. **Nombres en singular**, como los demás comandos: `route:list`, no `routes:list`.
7. **`container:compile`**: borra el archivo compilado y arranca la aplicación en otro proceso de PHP, que lo vuelve
   a escribir (en el mismo proceso, la clase vieja ya está cargada). Si `bootstrap/app.php` no activa la
   compilación, lo dice y no hace nada.
8. **`container:list` no dice de qué provider viene cada entrada**: PHP-DI no lo guarda.
9. **Las cachés del README de Touch** (arreglo de la documentación): el README pone el contenedor compilado en
   `var/cache` y dice que se borre en cada despliegue, pero también pone ahí las sesiones y el límite de peticiones,
   así que borrarla cerraría las sesiones de todos. El contenedor pasa a `var/cache/container`, y las sesiones y los
   límites a `var/sessions` y `var/rate-limit`, fuera de lo que se vacía.
10. **Versiones**: Touch `v1.12.0` (añade API pública), `touch-data` `v0.2.0` (antes de la 1.0, una función nueva es
    una versión menor) y `touch-console` `v0.1.0`. Se publican en ese orden, cada una con la confirmación del autor.
    - **Decidido al implementar y en la revisión (Touch `v1.12.0`):**
      - **Las carpetas de `cacheDirectories()` son absolutas**: una relativa se lee contra la carpeta actual, que no
        es la misma en el servidor web que en un comando. `TwigProvider` devuelve su opción `cache` tal como se dio,
        y el README la pide absoluta; `touch-console` se negará a vaciar una relativa.
      - **Una necesidad nueva de las cachés va en otra interfaz**: añadir un método a `CachingProvider` rompería a los
        providers que la implementan.
      - **`getKernel()` es para leer**: tras `create()` el kernel ya está construido, y `addProvider()` o cambiar el
        builder lanzan una `LogicException`.
      - **`handlerOf()` lee la propiedad `protected` de league/route con `ReflectionProperty`**: `getCallable()`
        crearía el controlador. Touch fija la versión mayor de league/route, así que la propiedad no cambia.
      - **El ejemplo del README que vacía las cachés es PHP, no un bucle de shell**: el de shell perdía las rutas con
        espacios al final y vaciaba otra carpeta con una ruta relativa. Se salta las relativas, las que no existen,
        `/` y la raíz del proyecto, y no sigue los enlaces simbólicos.

#### Decidido al implementar y en la revisión

- **La raíz del proyecto sale del comando tal como se escribió** (`vendor/bin/touch-console`, que pasa por el
  proyecto aunque `vendor/` sea un enlace: PHP resuelve los enlaces de los archivos que carga, así que el autoload
  llevaría al destino). Si el comando no termina así (otro `vendor-dir`, o el repositorio de este paquete), sale del
  autoload de Composer, quitando sus `..` sin `realpath()`. Lo dice el README.
- **Nada de PHP va a stdout**: los avisos de `bootstrap/app.php` van a stderr, para no romper
  `url=$(vendor/bin/touch-console route:url x)`. Un `Error` dentro de `bootstrap/app.php` se muestra como cualquier
  error, con código `1`, no como un fatal de PHP.
- **`route:url` codifica los parámetros del path con `rawurlencode()`**, así un espacio, `/` o `?` queda dentro de su
  parámetro; los demás van a la query. Rechaza una clave vacía, una repetida y un parámetro del path vacío.
- **El orden de `route:list`**: las rutas fuera de grupos en el orden en que se definieron, y después las de los
  grupos, porque league/route corre los grupos al final.
- **La CI prueba también con `symfony/console` 7.4**, la versión más baja que se acepta.
- **Los errores de `bootstrap/app.php` los toma la consola**, no `setCatchErrors()` de Symfony, que usa el código de la
  excepción como código de salida (con Whoops, un aviso salía con `255`).
- **`config:show` oculta, ante la duda**, cualquier clave que contenga `password`, `passwd`, `secret`, `token`, `key`,
  `credential` o `dsn`, con todo lo que tenga debajo, y la contraseña dentro de una URL (`redis://ana:...@`).
- **`serve` pasa al servidor las señales** (`SIGINT`, `SIGTERM`, `SIGHUP`, con `pcntl`), para que no se quede con el
  puerto.
- **Con Whoops o Clockwork en `bootstrap/app.php`** los comandos imprimen igual; con Whoops, un aviso de PHP al
  arrancar es un error y el comando sale con `1`.
- **Las reglas de `cache:clear` están en una clase que solo decide** (`CacheFolder`), separada de la que borra, para
  probar `/` y la raíz sin borrar nada.
- **Si un contenedor compilado viejo impide arrancar**, `cache:clear` y `container:compile` no lo pueden arreglar,
  porque cargan la aplicación para saber dónde está. El error lo dice, con el archivo que hay que borrar a mano.
- **`cache:clear` se niega también** a vaciar una carpeta que es un enlace simbólico, un archivo, y las carpetas
  `vendor`, `bootstrap`, `public` y `src` del proyecto (un provider apuntado ahí por error).
- **El orden del despliegue es `cache:clear`, `container:compile` y `config:check`**: así `config:check` prueba el
  contenedor nuevo, y no se detiene en uno viejo.
- **`serve` no sirve un enlace de `public/` que apunta fuera**: el servidor de PHP lo seguiría. Sin la extensión
  `pcntl`, matar solo la consola deja el servidor encendido (Ctrl+C para los dos); lo dice el README.
- **La salida normal (stdout) es solo el resultado**: los avisos, como "no hay rutas", van a stderr.
- **Los errores de `route:url` van a stderr**, para que `url=$(vendor/bin/touch-console route:url x)` no guarde un
  mensaje.
- **`route:list` no muestra los middleware de `wrap()`** (Touch no da esa lista) ni los de un `middlewareGroup()`
  puesto en el router, que league/route expande al despachar.
- **Una ruta con esquema o puerto y sin host** se muestra con `*` como host (`*:8080/ruta`).
- **`--json` de `route:list`** lleva el middleware del grupo y de la ruta, sin el global; sin rutas da `[]`.

#### Pasos

- [x] 1. El repositorio, armado como `touch-data`: `composer.json` (con `bin`, `symfony/console` `^7.4 || ^8.1` y
      `ericktucto/touch` `^1.12`), las mismas herramientas y la misma CI, el script de release, la licencia MIT,
      `CLAUDE.md` y este `TODO.md`.
- [x] 2. El ejecutable y la carga de `bootstrap/app.php` (decisión 3), con un proyecto de prueba en los tests.
- [x] 3. `route:list` y `route:url`.
- [x] 4. `container:compile`, `cache:clear` y `container:list`.
- [x] 5. `about`, `config:show` y `config:check`.
- [x] 6. `serve`.
- [x] 7. README y revisión.
- [x] 8. Subir `main` a GitHub.
- [x] 9. Enviar el paquete a Packagist y activar su actualización automática (lo hace el autor).
- [x] 10. Publicar `v0.1.0`.

Publicada en Packagist como `v0.1.0`.

## Más adelante

- [ ] Más comandos, que esperan a hablarlo con el autor: `down`/`up` (modo mantenimiento, que necesita esa tarea en
      Touch), generadores `make:*`, `shell` (con PsySH) y `clockwork:clean`.
- [ ] Un punto de extensión para que otros paquetes (`touch-migrations`, `touch-auth`) y la aplicación registren
      comandos. Espera a esos paquetes.
