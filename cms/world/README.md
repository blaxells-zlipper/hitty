# Mundo web con Nitro original

La ruta `/world` carga el cliente Nitro existente. Arcturus controla los pasos, rutas, colisiones, giro, animación, acciones y chat. Los elementos son registros reales de `items`, con sus paquetes originales `.nitro`; no se dibujan iconos de catálogo. El prototipo de canvas es histórico y no es la ruta de entrada.

## Catálogo

Desde la raíz del proyecto: `php tools/export-world-catalog.php`, `node tools/sync-furniture-data.cjs`, `node "Pack Habboworld/habboworld.be/world/build-catalog.cjs"`.

`catalog-base.json` contiene las definiciones actuales del servidor. `furni-index.json` lista las 50 164 definiciones vendidas en el catálogo actual, con identificador del servidor, sprite, dimensiones, permisos de caminar/sentarse/acostarse y disponibilidad del icono/recurso Nitro. Se clasifican mediante nombres y propiedades del servidor en casas, árboles, plantas, asientos, mesas, paredes, lámparas, piedras, pisos, agua y decoración. Los objetos cuyo tipo concreto no se puede inferir quedan en `other` y no entran automáticamente en el paisaje. `catalog.json` declara el permiso de alquiler y los pisos de plaza, pasto y piedra; el generador selecciona un conjunto coherente de vegetación exterior.

La sincronización de `FurnitureData.json` corrige las dimensiones y permisos del cliente usando `items_base`. Conserva una copia previa en `.local-hotel/backups/FurnitureData.before-world-sync.json`.

## Sectores y persistencia

Cada sector es una sala nativa de 48 × 48 casillas. Al caminar por un borde, `HittyWorldChunks.jar` carga el vecino y coloca al jugador en el borde opuesto. Solamente se cargan los avatares y objetos de esa sala, y Nitro recorta lo que queda fuera de pantalla. Hay una transición de sala al cruzar; el renderer no dibuja simultáneamente sectores adyacentes.

Si el vecino aún no existe, el plugin ejecuta `tools/generate-nitro-world.php`, registra su modelo y guarda sus objetos. La semilla y coordenadas producen el mismo contenido. La generación usa un bloqueo por sector y una transacción para evitar duplicados o salas incompletas. Los sectores persisten y no se regeneran al visitarlos otra vez. El límite de coordenadas es ±4096 sectores por eje.

En una base de datos nueva se puede elegir `HITTY_WORLD_SEED`; `HITTY_WORLD_CHUNK_X` y `HITTY_WORLD_CHUNK_Y` eligen el sector. `HITTY_WORLD_PROCEDURAL=0` crea sectores nuevos vacíos; el valor predeterminado activa la generación. Esta opción no modifica sectores ya guardados. Una base de datos representa un solo mundo. No se debe cambiar la semilla de un mundo ya ocupado. Para otro servidor se usan su propia base de datos y configuración. Ejecutar el generador en (0,0) escribe `nitro-world.json`. Primero deben existir el usuario administrador y las tablas de `tools/setup-native-world.php`.

## Entrada y casas

`NitroGate.php` aplica una cola FIFO y reserva una plaza durante la carga del cliente. El plugin valida las reservas y limita a 100 usuarios presentes en el mundo y sus casas alquiladas. Los cruces no consumen otra plaza; la desconexión la libera. Las colas abandonadas caducan.

Cada usuario web recibe una vez `hblooza_spacerent5x5` en el inventario. Colocarlo cerca del avatar sobre 5 × 5 casillas libres fuera de caminos y plaza registra la parcela y coloca una casa original del catálogo. No concede permisos generales para modificar el mundo. La casa se vincula a la sala propia; el doble clic hace caminar al jugador a la entrada y respeta la cerradura nativa de la sala. Salir por su puerta devuelve a la parcela. El inicio de sesión posterior entra directamente en la casa alquilada; sin parcela, en la plaza. El icono nativo Salas pide confirmación para entrar a la sala propia.

El login y registro conservan el diseño CMS anterior. La aplicación móvil conserva sus funciones restantes y no tiene acceso al cliente.

## Compatibilidad del alquiler

Ejecutar `php tools/fix-rental-furni.php` y reiniciar Arcturus conecta `hblooza_spacerent5x5` a su interacción nativa `rentals`. `assets/js/world-client.js` adapta únicamente los datos del furni de alquiler al formato que espera esta versión de Nitro. La previsualización y colocación siguen usando el inventario y protocolo originales. Las parcelas y casas registradas no se pueden mover ni recoger, para conservar su entrada y ubicación.
