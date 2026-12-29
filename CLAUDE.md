# touch-console

## Dirección del proyecto
- Consola para las aplicaciones de [Touch](https://github.com/ericktucto/touch), sobre `symfony/console`. Usa Touch
  como cualquier aplicación, solo con su API pública (`@api`); lo que falte se añade a Touch en una versión menor.
- La aplicación la carga de `bootstrap/app.php`, y solo los comandos que la necesitan.
- Lo primero es la legibilidad: clases pequeñas, un comando por clase y código llano.
- Funciona con `symfony/console` 7.4 y 8: comandos invocables con `#[AsCommand]`, registrados con `addCommands()`.
- Objetivo, decisiones y pendientes: `TODO.md`. Al completar una tarea, márcala ahí.

## Comandos
- Todo (lo mismo que exige la CI): `composer check`
- Tests: `composer test` · phpcs: `composer lint:php` · formato: `composer cs:check` / `composer fix:php`
  · psalm: `composer analyse`
- Publicar versión: `composer release -- vX.Y.Z` (valida, crea el tag anotado y hace push; Packagist se actualiza
  solo desde GitHub). Nunca sin confirmación del usuario.
- php-cs-fixer (PER-CS) es la fuente de verdad del formato; phpcs.xml excluye los sniffs de PSR-12 que lo contradicen.
