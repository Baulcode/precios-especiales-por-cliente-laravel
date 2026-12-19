# Cómo implementar precios especiales por cliente en Laravel

Proyecto de ejemplo en Laravel 13 para tiendas B2B y mayoristas: cada cliente ve y paga **su
propio precio**. Combina grupos de clientes con un descuento general, precios especiales por
producto para un grupo o para un cliente concreto (fijos o en porcentaje), escalas por cantidad y
fechas de vigencia. Un resolutor central decide qué regla gana y un simulador en el panel explica
por qué.

Los importes se calculan con [brick/math](https://github.com/brick/math) (`BigDecimal`), sin
`float` y con un redondeo coherente.

![Precios especiales por cliente en Laravel](docs/img/portada-precios-especiales-por-cliente-laravel.png)

## Características

- **Grupos de clientes** (Mayorista, Distribuidor…) con un descuento general sobre todo el catálogo.
- **Precios especiales por producto** para un grupo o para un cliente, de tipo **precio fijo** o **% de descuento**.
- **Escalas por cantidad**: una regla puede aplicarse solo a partir de N unidades (por ejemplo, 14.20 desde 50 paquetes).
- **Fechas de vigencia** opcionales para promociones: la regla se activa y caduca sola.
- **Dos estrategias** configurables: `prioridad` (gana la regla más específica) o `mejor_precio` (gana la más barata para el cliente).
- **Resolutor de precios** central (`App\Precios\ResolutorPrecios`) que resuelve todo el catálogo con **una sola consulta** de reglas.
- Catálogo con el precio de cada cliente, precio de lista tachado, porcentaje de ahorro y tabla de precios por volumen.
- Carrito que recalcula el precio en el servidor al cambiar la cantidad, así que las escalas se aplican solas.
- Pedidos que guardan el precio de lista, el precio aplicado y **qué regla lo dio**: cambiar o borrar reglas no altera los pedidos antiguos.
- Panel de administración: clientes, grupos, reglas de precio y pedidos.
- **Simulador de precios**: elige cliente, producto, cantidad y fecha y verás el precio final y, regla por regla, por qué se aplica o se descarta.
- 27 pruebas con PHPUnit.
- Interfaz en español con Blade y Bootstrap 5 por CDN (no hay que compilar nada).

## Requisitos

- PHP 8.3 o superior con las extensiones `pdo_sqlite` y `mbstring`
- Composer
- SQLite (o MySQL/MariaDB si prefieres, cambiando `DB_CONNECTION` en `.env`)

## Instalación

1. Clona el repositorio:
   ```bash
   git clone https://github.com/Baulcode/precios-especiales-por-cliente-laravel.git
   ```
2. Entra en la carpeta:
   ```bash
   cd precios-especiales-por-cliente-laravel
   ```
3. Instala las dependencias:
   ```bash
   composer install
   ```
4. Crea el archivo de entorno:
   ```bash
   cp .env.example .env
   ```
5. Genera la clave de la aplicación:
   ```bash
   php artisan key:generate
   ```
6. Crea la base de datos SQLite (si no existe):
   ```bash
   touch database/database.sqlite
   ```
7. Ejecuta las migraciones y carga los datos de prueba (productos, grupos, clientes y reglas):
   ```bash
   php artisan migrate --seed
   ```
8. Arranca el servidor:
   ```bash
   php artisan serve
   ```
9. Abre http://127.0.0.1:8000 en el navegador.

Usuarios de prueba (contraseña `password` en todos):

| Email | Perfil | Qué verás |
|---|---|---|
| `admin@ejemplo.com` | Administrador | Panel de clientes, grupos, simulador y pedidos |
| `distribuidor@ejemplo.com` | Comercial Andina SAC, grupo Distribuidor (-10 %) | Precios del grupo, precios propios, escala desde 50 uds. y una promoción con fecha |
| `mayorista@ejemplo.com` | Librería El Estudiante, grupo Mayorista (-5 %) | Descuento general, -8 % en papel desde 20 uds. y precio propio en USB desde 10 uds. |
| `cliente@ejemplo.com` | Cliente sin grupo | Precio de lista |

## Uso

### Cómo se elige el precio

Para cada producto, cliente y cantidad, el resolutor reúne las reglas vigentes que cumplen la
cantidad mínima:

1. Precio especial del cliente para ese producto.
2. Precio especial del grupo del cliente para ese producto.
3. Descuento general del grupo.
4. Precio de lista.

Con la estrategia `prioridad` (por defecto) gana el nivel más alto de la lista y, dentro del mismo
nivel, la regla con la cantidad mínima más alta. Con `mejor_precio` se calculan todas y gana la más
barata (el precio de lista también compite, así que un precio especial nunca perjudica al cliente).

```env
PRECIOS_ESTRATEGIA=prioridad   # o mejor_precio
```

### Usar el resolutor en tu código

```php
use App\Precios\ResolutorPrecios;

$precio = app(ResolutorPrecios::class)->resolver($producto, $cliente, cantidad: 50);

$precio->precio;            // BigDecimal: precio unitario para ese cliente
$precio->lista;             // BigDecimal: precio de lista
$precio->descripcion;       // "Precio del grupo Distribuidor (fijo) desde 50 uds."
$precio->porcentajeAhorro(); // "25"

// Todo el catálogo con una sola consulta de reglas:
$precios = app(ResolutorPrecios::class)->paraProductos($productos, $cliente);
```

### Administrar reglas

- **Clientes › Precios**: asigna el grupo del cliente y añade sus precios propios.
- **Grupos**: crea grupos, define su descuento general y sus precios por producto.
- **Simulador**: comprueba qué precio pagará un cliente antes de publicar una regla.

### Pruebas

```bash
php artisan test
```

## Artículos relacionados

| Artículo | Enlace |
|---|---|
| Cómo implementar un checkout de una sola página en Laravel 12 | https://www.baulphp.com/blog/checkout-una-sola-pagina-laravel-12/ |
| Laravel vs Shopify vs WooCommerce: ¿cuál elegir para tu ecommerce? | https://www.baulphp.com/blog/laravel-vs-shopify-vs-woocommerce/ |
| Cómo consumir APIs externas en Laravel con HTTP Client | https://www.baulphp.com/blog/consumir-apis-externas-laravel-http-client/ |
| Factura PDF en Laravel con DomPDF: encabezado, tablas y logotipo | https://www.baulphp.com/download/factura-pdf-laravel/ |

## Licencia

Proyecto de código abierto bajo la licencia [MIT](https://opensource.org/licenses/MIT).
