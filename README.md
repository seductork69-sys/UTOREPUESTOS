# UTOREPUESTOS – Sistema de gestión de inventarios

Aplicación web para un distribuidor de repuestos automotrices. Permite controlar el inventario y registrar entradas, salidas, compras y recepciones. Proyecto académico del programa Técnico en Programación de Software del SENA.

## Funcionalidades

- **Inventario y lotes:** productos, entradas, salidas y seguimiento por lotes.
- **Compras y proveedores:** órdenes de compra, recepciones y asociación de productos con proveedores.
- **Ventas y clientes:** pantallas para clientes, empresas y ventas.
- **Historial:** consulta de movimientos y expedientes de recepción.
- **Acceso:** inicio de sesión, empleados y permisos por rol.

## Tecnologías

- **Frontend:** HTML5, CSS3 y JavaScript.
- **Backend:** PHP (API en `public/api/`).
- **Base de datos:** MariaDB / MySQL.
- **Servidor local:** XAMPP (Apache y MariaDB).

## Estructura

```
app/          Controladores, modelos, servicios, validadores y vistas
config/       Configuración de la base de datos
public/api/   Puntos de acceso de la API
database/     Scripts SQL de instalación y permisos
docs/         Documentación
```

## Instalación

1. Clona el repositorio dentro de `htdocs`:
   ```bash
   git clone https://github.com/seductork69-sys/UTOREPUESTOS.git "control inventarios"
   ```
2. Inicia Apache y MariaDB desde XAMPP y abre phpMyAdmin.
3. Crea una base de datos vacía llamada `proyecto_almacen`, con cotejamiento `utf8mb4_general_ci`, e importa `database/proyecto_almacen_instalacion.sql`. Este archivo ya incluye las migraciones POLISH. Úsalo solo en una base nueva o vacía.
4. Como administrador, crea la cuenta `utorepuestos_app` con host `127.0.0.1`, una contraseña propia y sin privilegios globales. Después importa `database/permisos_aplicacion.sql`.
5. Copia `config/database.local.example.php` como `config/database.local.php` y escribe la contraseña de esa cuenta. Ajusta el puerto si cambiaste el de MariaDB.
6. Abre `http://localhost/control%20inventarios/`.

La base incluye datos sintéticos de prueba. Las credenciales de demostración no se publican en este repositorio; solicítalas al autor.

## Requisitos

PHP 8 o superior (probado con 8.3.36) con `mysqli`, `mysqlnd`, JSON, `mbstring` y sesiones; Apache con `mod_rewrite`; MariaDB (probado con 10.11.16).

## Autores

- Eduard Duarte
- Kevin Rodríguez
- Arley Gamba
- Néstor David Rozo
