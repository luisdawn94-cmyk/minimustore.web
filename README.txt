MINIMU STORE - TIENDA ONLINE
============================

REQUISITOS
- XAMPP con Apache, PHP 8.0+ y MySQL.
- Navegador web.

INSTALACIÓN EN WINDOWS
1. Copia la carpeta MINIMU_STORE dentro de C:\xampp\htdocs\
2. Abre XAMPP e inicia Apache y MySQL.
3. Entra en http://localhost/phpmyadmin
4. Importa el archivo database.sql.
5. Abre http://localhost/MINIMU_STORE/admin/setup.php
6. Crea tu usuario administrador y una contraseña segura de al menos 8 caracteres.
7. IMPORTANTE: después de crear el administrador, elimina el archivo admin/setup.php del servidor.
8. Entra en http://localhost/MINIMU_STORE/admin/login.php
9. En el panel configura tu WhatsApp con código de país, solo números. La tasa Euro BCV se consulta automáticamente.
10. Agrega tus productos, fotografías, especificaciones, precio USD y stock.

DIRECCIONES
- Tienda: http://localhost/MINIMU_STORE/
- Administración: http://localhost/MINIMU_STORE/admin/login.php

CÓMO FUNCIONAN LOS PRECIOS
El precio original se guarda en dólares y se muestra junto con su equivalente en bolívares.
La regla solicitada para MINIMU STORE es:
Precio en USD x Tasa Euro BCV (EUR/VES) = Precio en VES

La tasa se consulta desde un servicio independiente que publica datos BCV en JSON y se guarda en caché durante 30 minutos. Al Cambio se usa como referencia visual para verificar la cotización del Euro BCV; no se extraen datos directamente de su página porque no se encontró una API pública documentada de Al Cambio. Si la consulta falla, se conserva la última tasa válida guardada.

WHATSAPP
Escribe el número con código de país, sin +, espacios ni guiones.
Ejemplo de formato: 584121234567 (usa tu propio número).

NOTAS IMPORTANTES
- Esta es una primera versión funcional para pruebas locales.
- Para publicarla en internet necesitas contratar hosting con PHP y MySQL y configurar un dominio y certificado HTTPS.
- Antes de aceptar pedidos reales, configura tu número de WhatsApp y prueba los enlaces.
- No compartas la contraseña administrativa.
- Las imágenes de productos se guardan en la carpeta uploads.


ACTUALIZACIÓN: GALERÍA DE FOTOS POR PRODUCTO
-------------------------------------------
Si ya tenías MINIMU STORE instalado antes de esta versión:
1. Haz una copia de seguridad de la carpeta MINIMU_STORE.
2. Reemplaza los archivos por los de esta versión actualizada (conserva tus datos y las fotos existentes).
3. En phpMyAdmin selecciona la base de datos minimu_store.
4. Entra en Importar y ejecuta actualizar_galeria.sql.
5. Desde el panel administrativo edita o agrega un producto y selecciona varias fotos en "Fotos adicionales".
6. En la tienda, pulsa "Ver más fotos y detalles" o el nombre/foto del producto para abrir su ficha y cambiar entre las imágenes.

Para una instalación nueva, database.sql ya crea la tabla producto_imagenes; no necesitas ejecutar actualizar_galeria.sql.

REDISEÑO DE IDENTIDAD VISUAL
-----------------------------
Esta versión incorpora una identidad boutique en crema, negro y dorado, con logotipo SVG propio en assets/minimu-logo.png. Se conserva la lógica PHP, base de datos, galería, tasa Euro BCV automática, catálogo y pedidos por WhatsApp.
