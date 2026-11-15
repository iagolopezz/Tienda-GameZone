# GameZone - Tienda de videojuegos

Tienda online hecha con **HTML, CSS, Bootstrap, JavaScript y PHP**, con base de datos **MongoDB Atlas**.

## Páginas
- **Inicio**: portada de bienvenida.
- **Tienda**: listado de juegos con stock y carrito.
- **Contacto**: formulario para escribir a la tienda.
- **Login / Registro**, **Perfil**, **Carrito**, **Historial** y **Administración**.

## Usuarios
| Rol | Qué puede hacer |
|---|---|
| Comprador | Comprar, ver su carrito e historial, editar su perfil |
| Administrador | Añadir/editar/eliminar productos, controlar el stock, aceptar o cancelar pedidos |

Administrador por defecto: `admin@tienda.com` / `admin123`
(se crea solo si la base de datos está vacía). Los usuarios nuevos se registran siempre como compradores.

## Control de stock
- Al añadir un juego al carrito se resta 1 unidad de stock.
- No se puede comprar si no hay stock.
- Si se quita una línea, se vacía el carrito o se cancela el pedido (el comprador o el administrador), las unidades vuelven al stock.
- Los juegos ya comprados se marcan en la tienda con un borde y la etiqueta "Comprado".

## Cómo ejecutarlo
Requisitos: **Docker Desktop** abierto.

1. Crea un archivo `.env` en esta carpeta:
   ```
   MONGODB_DB=tienda
   MONGODB_URI=tu_cadena_de_conexion_de_mongodb
   ```
2. Arranca:
   ```
   docker compose up -d --build
   ```
3. Abre **http://localhost**

Para apagarlo: `docker compose down`

## Estructura
```
db.php          Conexión a MongoDB y funciones comunes
header.php      Barra de navegación
footer.php      Pie de página
index.php       Inicio
tienda.php      Tienda
carrito.php     Carrito
historial.php   Historial de compras
perfil.php      Perfil del usuario
contacto.php    Formulario de contacto
admin.php       Panel de administración
login.php       Login y registro
css/style.css   Estilos
img/            Portadas de los juegos
uploads/        Fotos de perfil
```

## Colecciones de MongoDB
`usuarios`, `productos`, `pedidos` (con sus líneas dentro) y `mensajes`.
