UTOREPUESTOS - Sistema de Gestión de Inventarios

Sistema web desarrollado para administrar el inventario, ventas, compras, proveedores y control de existencias de UTOREPUESTOS.

Características principales

• Gestión de Inventario y Lotes: Control de productos, entradas, salidas, recepciones y seguimiento por lotes.
• Compras y Proveedores: Registro de proveedores, asociación de productos y detalle de órdenes de compra.
• Ventas y Clientes: Registro de empresas/clientes y gestión del proceso de ventas.
• Historial y Auditoría: Consulta de movimientos, expedientes de recepción y trazabilidad de operaciones.
• Control de Acceso: Inicio y cierre de sesión con manejo de roles y empleados.

Tecnologías utilizadas

• Frontend: HTML5, CSS3 y JavaScript (Vanilla JS).
• Backend: PHP (API REST modular en public/api/).
• Base de datos: MariaDB / MySQL.
• Servidor local recomendado: XAMPP (Apache + MariaDB).

Requisitos previos

• XAMPP (o cualquier entorno con PHP 8+ y MariaDB/MySQL).
• Navegador web moderno.

Instalación y puesta en marcha

1. Clonar el repositorio:bash
git clone https://github.com/seductork69-sys/UTOREPUESTOS.git
Usa el código con precaución.
2. Mover el proyecto al servidor local:
Copia la carpeta del proyecto dentro del directorio público de tu servidor (por ejemplo, C:\xampp\htdocs\UTOREPUESTOS).
3. Configurar la base de datos:
	• Inicia los servicios Apache y MySQL/MariaDB en el panel de control de XAMPP.
	• Abre phpMyAdmin (http://localhost/phpmyadmin), crea una nueva base de datos (ej. utorepuestos_db) e importa el archivo .sql incluido en el proyecto.
	• Verifica las credenciales de conexión a la base de datos en tu archivo de configuración PHP.
4. Ejecutar la aplicación:
Abre tu navegador e ingresa a:text
http://localhost/UTOREPUESTOS/
Usa el código con precaución.

Estructura general del proyecto

Mostrar el código
Descargar diagrama en formato SVG

Autor

• Johaness (seductork69-sys) 
• eduardeabd
• Kevinrodriguez-data
