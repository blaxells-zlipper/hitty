# Motor procedural de Hitty

## Mundo en producción

El mundo activo es una sala nativa de Nitro de 1280 × 800 casillas (1.024.000). Se divide en 1.000 chunks lógicos de 32 × 32. Cada jugador recibe una ventana de 64 × 48 casillas, centrada por tramos de 16 casillas, y los jugadores y bots presentes en ella. Esa ventana puede intersectar hasta 3 × 3 chunks del servidor. Al caminar se actualizan pisos y furnis sin cambiar de sala, avatar ni sesión. El servidor conserva el mapa completo para usar el movimiento, las colisiones y las acciones originales de Arcturus.

Los chunks se crean bajo demanda y se guardan en MySQL. Los chunks visitados permanecen cargados en el servidor; el cliente descarga los objetos lejanos. No hay generación infinita: los límites actuales son 1280 × 800. `WorldStream.java`, el índice nativo y el modelo usan este tamaño; ampliarlo requiere adaptar y probar esos componentes.

## Biblioteca reutilizable

- `library.json`: piezas del catálogo, categorías, materiales, dimensiones, altura, posibilidades de caminar/sentarse/tumbarse y disponibilidad del recurso `.nitro`.
- `library-summary.json`: cantidades por categoría y recursos disponibles.
- `classification-overrides.json`: correcciones explícitas a la clasificación automática y pisos completos validados.
- `rules.json`: geografía finita, rutas globales, pisos completos, paletas por función y presupuesto de objetos de cada bioma.
- `biome-catalog-selection.json`: selección revisada con ID, dimensiones, recurso y rutas originales/traducidas del catálogo.
- `ProceduralWorld.php`: planificación global de senderos y claros, accesos mediante búsqueda de caminos, masas de árboles y decoración vinculada a hábitats.
- `WorldReservations.php`: una única consulta de parcelas y objetos protegidos, compartida por generación bajo demanda y regeneración.

El plan de la versión 5 está en `BIOMAS-HITTY.md`, en la raíz del proyecto. Define siete regiones, su inventario y su distribución antes de elegir los recursos. Los bosques usan densidad suave y árboles dominantes; la tierra forma senderos conectados. Las charcas, oasis, campamentos y casas forman escenas con un acceso y un perímetro libre. Los cactus viven en el desierto; las palmeras se limitan a sus oasis. No se utilizan alfombras de hierba elevadas ni árboles navideños decorados como vegetación natural.

La clasificación automática usa nombres y propiedades físicas; no equivale a revisar visualmente todas las piezas. Cada categoría tiene al menos 100 recursos disponibles. La biblioteca de administración en `/world-library.php` permite buscar por categoría, material, nombre, transitabilidad y piso continuo validado. Sus miniaturas sirven para seleccionar piezas; el mundo carga furnis originales, con sus capas y animaciones.

No confundir un tapete transitable o una mata de hierba con un piso completo. Por ejemplo, `env_grass` es vegetación y no cubre el terreno. Solo la selección validada de pisos completos debe rellenar el mapa.

## Cambiar o añadir ambientes

1. Buscar piezas en la biblioteca y revisar sus recursos originales en Nitro.
2. Corregir sus categorías/materiales en `classification-overrides.json` si hace falta.
3. Ajustar el plan de `tools/plan-biome-palettes.cjs` y ejecutarlo para resolver la selección contra el catálogo real. No se hacen sustituciones silenciosas de piezas ausentes. Los pisos deben ser transitables, de altura ≤ 0,01 y tamaño 2 × 2, con cobertura visual completa.
4. Para zonas adicionales, adaptar `WorldGeometry::biome()` y su equivalente Java; la semilla decide las variantes y posiciones de decoración.
5. Ejecutar `php tools/test-procedural-world.php` y `php tools/test-biome-layout.php` desde la raíz del proyecto.

El generador evita solapamientos entre decoraciones, caminos y parcelas existentes, respeta las dimensiones físicas y cubre todos los bordes de los chunks. Cambiar reglas no reemplaza automáticamente los chunks ya guardados: estos deben conservarse para que las casas y los objetos de jugadores sigan estables.

## Reconstruir la biblioteca

Desde la raíz del proyecto:

```powershell
php tools/export-world-catalog.php
node tools/build-world-library.cjs
node tools/plan-biome-palettes.cjs
php tools/test-procedural-world.php
php tools/test-biome-layout.php
```

## Preparar otro servidor

Con el catálogo, recursos, base de datos y complemento de Hitty instalados, elegir otra semilla en `rules.json`, manteniendo ancho y alto múltiplos de 32. Ejecutar `php tools/setup-stream-world.php`, preparar la zona inicial con `php tools/prepare-stream-spawn.php` y activar con `php tools/activate-stream-world.php`. El modelo nuevo recibe un nombre derivado de la semilla. Revisar primero la migración de casas si se reutiliza una base de datos existente: el activador conserva las casas del mundo antiguo de salas/chunks, pero no traslada automáticamente casas entre dos continentes nuevos.

Los siguientes chunks se crean al explorar. No es necesario insertar de antemano todos los furnis del continente.

## Compilación y despliegue

`tools/build-native-index.ps1` construye el índice de casillas a partir de `.local-hotel/backups/Habbo.before-world-index.jar`. Ese archivo debe conservar la versión original. El índice solo acelera la construcción inicial de la altura de modelos `hitty_stream_*`; los cálculos originales de colisión y movimiento siguen ejecutándose.

`tools/deploy-world.ps1` prueba el generador, compila el complemento y reinicia únicamente el emulador de producción. Los scripts de actualización de terreno/decoración guardan copias antes de modificar exclusivamente objetos registrados como procedurales. No sustituyen casas ni inventarios.

Para aplicar el plan a los chunks guardados: primero `php tools/verify-biome-world.php --plan`; después `./tools/deploy-world.ps1 -RefreshRpgWorld`; finalmente `php tools/verify-biome-world.php --verify`. El actualizador exige que el emulador esté detenido, guarda el escenario anterior, conserva íntegramente los objetos de jugadores, actualiza los materiales de suelo y reubica únicamente habitantes procedurales afectados. Los ID de pisos se conservan. Los animales procedurales del desierto se sitúan en los oasis; las mascotas de jugadores no pertenecen a esa tabla.

## Verificación

`tools/test-procedural-world.php` comprueba los 1.000 chunks, las 1.024.000 casillas, determinismo, cobertura, recursos, caminos, parcelas y el límite de tamaño de los mensajes Nitro. `tools/test-native-queue.php` verifica capacidad 100, orden FIFO y reservas; debe ejecutarse sin una cola real en uso. `tools/verify-stream-world.php` informa del mundo, chunks persistidos, casas y presencia.

`tools/test-biome-layout.php` recorre el continente completo y comprueba continuidad de todos los senderos, accesos de claros, desvíos alrededor de parcelas, accesibilidad del suelo con las colisiones nativas, hábitats, proporción de árboles y presupuesto de decoración. La salida de inspección está en `.local-hotel/artifacts/biome-world-plan-v5.json`. `tools/render-biome-plan.py` produce un mapa de planificación y siete vistas de inspección usando las capas gráficas Nitro originales.

La cola se ha probado con estados de capacidad simulados. Esto no constituye una prueba de carga de 100 conexiones reales simultáneas.

## Exploración, portales y última posición

`WorldExploration.java` registra cada paso nativo, guarda la última casilla cada dos segundos y al desconectar, descubre chunks por jugador y desbloquea los portales visitados. `world.php` restaura esa casilla al entrar, incluso dentro de una casa. `world_native_discoveries` es independiente de la tabla del antiguo motor web.

El botón del HUD abre `/world/map.js`: mapa de niebla persistente, zonas descubiertas, ubicación y estaciones. Visitar un portal original `env_telep` abre el mapa. El viaje requiere estar cerca de un portal, haber desbloqueado ambos extremos y una solicitud con CSRF válida. PHP y Java verifican los permisos; el destino se prepara antes del teletransporte nativo. Los teletransportadores ordinarios del catálogo mantienen su comportamiento.

`tools/setup-world-exploration.php` prepara las tablas y siete estaciones. `tools/test-world-exploration.php` verifica portales y 700 combinaciones de ropa. `tools/verify-world-exploration.php` informa de posición, descubrimientos y estaciones.

## Población y biblioteca de ropa

`node tools/build-wardrobe-library.cjs` indexa FigureData, FigureMap, colores y disponibilidad de bibliotecas Nitro. `/wardrobe-library.php` permite buscar las 4.463 prendas y rasgos seleccionables; 3.427 tienen todos sus recursos locales. No se añaden prendas faltantes a los NPC.

`Wardrobe.php` genera combinaciones deterministas por ambientación y género. `WorldPopulation.php` coloca tres guías estáticos en la plaza y un bot nativo de paseo por chunk creado, con aparición en un acceso libre. Los guías no ofrecen misiones todavía. `WorldWildlife.php` guarda hábitats de mascotas nativas y sus posiciones conectadas; `WorldRoaming.java` mantiene sus paseos. Los furnis de zorros, búhos, ardillas o ranas complementan esa fauna como ambientación gráfica.

## Memoria gráfica

Solo el cliente web del mundo usa resolución 1, texturas con filtrado NEAREST y un límite de 60 FPS. En cada cambio de ventana se liberan todas las texturas de terreno anteriores y se conserva la sesión y los objetos de avatar. Una pérdida de contexto WebGL muestra recuperación sin provocar la recarga automática repetida del cliente; se permite restaurar el contexto o reconectar recuperando la posición guardada.


## Ampliación y atlas v5

`./tools/deploy-world.ps1 -ExpandWorld` valida el plan de 1.000 zonas y las 16.000 ventanas nativas, amplía el modelo a 1280 × 800, actualiza estaciones y entrada, conserva casas y furnis de jugadores, regenera las zonas guardadas y los atuendos, y exporta el atlas antes de reiniciar. Cada jugador recibe una ventana de 64 × 48 casillas, compatible con el límite de 65.535 bytes del protocolo incluso en el extremo oriental. El resto del continente se genera al explorar.

`WorldGeometry.php` centraliza los límites y regiones del generador; Java carga las dimensiones persistidas. `build-world-atlas.php` exporta las listas de senderos y símbolos del mismo plan. Mapa y minimapa comparten esa carta. `verify-expanded-world.php` comprueba geometría, listas JSON, posiciones de estaciones, atuendos y correspondencia con los objetos persistidos.

La cámara exterior se inicia en las coordenadas del avatar hasta que el piso nativo puede medirse. Después sigue usando la cámara original de Nitro. Así las entradas alejadas del origen quedan dentro de su plano de recorte.
