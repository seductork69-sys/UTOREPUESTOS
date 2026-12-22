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
docs/         Guía de instalación
```

## Instalación

1. Clona el repositorio dentro de `htdocs`:
   ```bash
   git clone https://github.com/seductork69-sys/UTOREPUESTOS.git
   ```
2. Inicia Apache y MariaDB desde XAMPP.
3. Prepara la base de datos `proyecto_almacen` siguiendo la [guía de instalación](docs/Instalacion-local.md).
4. Copia `config/database.local.example.php` como `config/database.local.php` y completa tus datos. La aplicación no admite el usuario `root`.
5. Abre `http://localhost/UTOREPUESTOS/`.

## Requisitos

PHP 8 o superior con `mysqli`, `mbstring` y sesiones; Apache con `mod_rewrite`; MariaDB.
