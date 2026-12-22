# Instalación local de Utorepuestos

Configuración verificada con Apache 2.4.65, PHP 8.3.36 y MariaDB 10.11.16 en XAMPP. PHP requiere `mysqli` con `mysqlnd`, `mbstring`, sesiones y JSON. Apache debe aplicar las reglas `.htaccess` de la aplicación y cargar `mod_rewrite`. Usar localhost o HTTPS para que el navegador pueda usar IndexedDB y generar UUID seguros. Node.js y Playwright se usan en pruebas.

## Preparar el esquema

Trabajar con una instalación local vacía. Si ya existe una base, verificar el estado de su esquema y generar y restaurar un respaldo privado antes de escoger las migraciones pendientes. Las sentencias DDL de MariaDB pueden confirmar implícitamente.

1. Clonar el proyecto dentro de `htdocs`. Si la carpeta se llama `control inventarios`, la ruta local es `http://localhost/control%20inventarios/`.
2. Iniciar Apache y MariaDB. Revisar el servidor y puerto efectivos antes de importar.
3. Importar `database/proyecto_almacen.sql` con un operador administrativo. Este archivo histórico crea o selecciona `proyecto_almacen`, y algunas migraciones históricas seleccionan ese mismo nombre. Ejecutar estos archivos en una instalación nueva y aislada. Si se elige un nombre alternativo para el laboratorio, preparar y revisar copias de las directivas de esquema antes de importar, incluidas referencias calificadas y comandos del cliente.
4. Aplicar estos archivos de `database/migrations/` en el orden indicado, deteniéndose ante el primer error:

| Orden | Archivo |
| --- | --- |
| 1 | `001_crear_entrada_manual.sql` |
| 2 | `002_crear_vista_historial_movimientos.sql` |
| 3 | `AUTH-002-intentos-login.sql` |
| 4 | `PROV-004-001-producto-proveedor.sql` |
| 5 | `COMP-002-001-restricciones-compras.sql` |
| 6 | `COMP-002-002-ciclo-vida-compras.sql` |
| 7 | `COMP-002-003-proteccion-recepciones.sql` |
| 8 | `COMP-002-004-historial-recepciones.sql` |
| 9 | `POLISH-001-001-version-sesion.sql` |
| 10 | `POLISH-001-002-intenciones.sql` |
| 11 | `POLISH-001-003-conciliacion.sql` |
| 12 | `POLISH-001-004-cierre-recepcion.sql` |

Comprobar `usuario.Version_sesion`, las cuatro tablas de control POLISH, sus claves foráneas y el estado `cerrada_sin_ejecucion` del ENUM de revisión. El esquema limpio verificado tiene 33 tablas base y tres vistas. El SQL histórico conserva definidores explícitos. El operador de instalación debe contar con los permisos necesarios para crear esos objetos y verificar que sus definidores existan y tengan acceso a sus dependencias.

## Configurar la cuenta de ejecución

Crear una cuenta exclusiva para PHP, por ejemplo `utorepuestos_app@127.0.0.1`, con una contraseña propia de la instalación. Usar una identidad administrativa distinta para instalación y restauración. Conceder los permisos indicados solo en el esquema de la aplicación.

| Permisos | Objetos |
| --- | --- |
| SELECT, INSERT, UPDATE | compra, empleado, intento_login, inventario, polish_intencion, producto, producto_proveedor, proveedor, usuario |
| SELECT, INSERT, UPDATE, DELETE | detalle_compra |
| SELECT, INSERT | detalle_recepcion, lote_inventario, movimiento_inventario, polish_expediente_recepcion, polish_cierre_recepcion, recepcion_compra |
| INSERT | entrada_manual, polish_revision_recepcion |
| SELECT | control_recepcion_compra, vista_historial_movimientos, vista_stock_lotes, vista_stock_producto |

Las vistas y rutinas históricas usan `SQL SECURITY DEFINER`. La cuenta de PHP carece de privilegios globales, DDL, `GRANT OPTION` y `EXECUTE` directo. La cuenta administrativa instala los objetos y conserva sus definidores operativos.

Copiar `config/database.local.example.php` como `config/database.local.php`. Completar host, puerto, base, cuenta y contraseña propios. La plantilla viene con la contraseña vacía. El cargador exige una cuenta distinta de `root`, datos completos y `utf8mb4`. Aplicar permisos de archivo que permitan leer al proceso Apache autorizado. Comprobar la exclusión de Git con `git check-ignore config/database.local.php` y comprobar que una solicitud HTTP a esa ruta recibe 403.

## Primer inicio de sesión

El esquema limpio no incluye cuentas de aplicación. En la instalación vacía, aprovisionar una cuenta Administrador mediante el operador de instalación. Generar el valor de `usuario.Clave_hash` con `password_hash($claveElegida, PASSWORD_BCRYPT)` en PHP, sin pasar la contraseña como argumento de terminal. Dentro de una transacción, insertar un registro de `usuario` con `Nombre`, `Documento`, `Correo`, `Clave_hash` y `Estado = 'Activo'`, y su fila de `empleado` con `Id_usuario` y `Rol = 'Administrador'`. Usar parámetros y los valores propios de la instalación. La versión de sesión se inicializa en 1. Las cuentas de operación adicionales se gestionan desde Empleados.

Iniciar sesión y comprobar el acceso por rol. Las sesiones creadas antes de POLISH-001 requieren un nuevo inicio de sesión. Actualizar pestañas que conserven los módulos anteriores. Las altas de entradas, salidas y órdenes exigen una clave de idempotencia UUIDv4. Las recepciones nuevas requieren un expediente, y las solicitudes repetidas conservan la misma clave y el mismo contenido. Los expedientes sin identidad verificable permanecen indeterminados.

## Comprobaciones y alcance

Las pruebas de validación reproducibles incluyen `tests/empleado_validaciones.php`, `tests/validaciones_semanticas.php`, `tests/producto_validacion.php`, `tests/inventario_validacion.php` y `tests/entrada_validacion.php`. Ejecutar las pruebas de persistencia, rollback y concurrencia únicamente en una base de laboratorio con sus datos sintéticos. Algunas pruebas de Inventario requieren los lotes, cantidades e identificadores de sus escenarios originales.

Los 923 casos históricos de Compras y Recepciones corresponden a 19 informes. Sus ejecutores originales no se localizaron y la batería completa no se reejecutó durante POLISH-001. Los controles actuales de autenticación, stock, compras, recepciones, concurrencia y cierre terminal se validaron en laboratorio o durante el despliegue, según el alcance de cada prueba. El paquete portable anterior conserva su versión y se actualiza por separado.