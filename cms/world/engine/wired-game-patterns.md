# Reglas de diseño Wired para este emulador

Referencia: Arcturus instalado y plugins presentes, no las funciones de versiones posteriores de Habbo.

## Pilas y selección

Una regla normal comparte X,Y entre disparador, efectos y condiciones. Z ordena visualmente las cajas; la colocación nativa calcula su altura. Las condiciones se evalúan antes de los efectos. IMPORTANTE: `wf_act_call_stacks` del núcleo llama executeEffectsAtTiles, que IGNORA todas las condiciones del destino. Solo úsalo para pilas incondicionales. Para verificar metas y bloqueo utiliza `wf_act_execute_stack_custom`, del plugin instalado y disponible en el catálogo: consulta su implementación; evalúa las condiciones del destino antes de ejecutar sus efectos y admite pilas sin disparador. Selecciona una caja situada en la pila destino. No crees cadenas recursivas: no dependas de llamadas anidadas. No dependas del orden de efectos con el mismo retraso.

Usa `describe_wired` para TODAS las interacciones antes de entregar el plano. Respeta el máximo de selección proporcionado por la sala, las dimensiones del mueble y los estados posibles. La captura explícita solo está admitida si `snapshots:true`. Los parámetros de coincidencia/restauración son [estado,rotación,posición], 1 para comprobar/restaurar y 0 para ignorar. Las capturas nativas no incluyen altura Z.

`wf_act_move_rotate`: [dirección,rotación]. Dirección 4=y-1, 5=x+1, 6=y+1, 7=x-1; 0=no mover, 1=azar, 2=azar en X, 3=azar en Y. Rotación 0=no girar, 1=horario, 2=antihorario, 3=azar. `delay` expresa unidades de 500 ms.

El cambio de estado detecta cambios de extradata, no desplazamientos. No uses ese disparador para detectar que una casa ha llegado a una meta.

## Carrera de casas, para dos jugadores

- Dos carriles de igual longitud con casas pequeñas, del mismo tamaño, espacio libre para su recorrido y placas fuera del recorrido.
- Cada placa seleccionada por su disparador mueve únicamente su casa. Puede usarse caminar sobre placa o interruptor con cambio de estado, según los controles elegidos.
- Una pila de control invoca una segunda pila de verificación después del movimiento: `wf_act_execute_stack_custom` con retraso de una unidad, y allí condiciones de captura de posición de la casa en su meta y bloqueo=0. Nunca uses `wf_act_call_stacks` para verificar condiciones.
- Comparte un interruptor persistente de dos estados como bloqueo de partida (por ejemplo wf_floor_switch1). No uses una placa de presión como memoria: su colocación/ocupación nativa puede cambiar el estado automáticamente. La condición de victoria exige bloqueo=0; el efecto de captura cambia bloqueo a 1, evitando futuras victorias. Las placas de avance también exigen bloqueo=0.
- Cada verificación identifica el carril ganador y muestra un mensaje. Consulta la implementación del efecto de mensaje: algunos plugins envían el mensaje a toda la sala, no solo al jugador que activa la pila.
- Un control de reinicio restaura posiciones iniciales y bloqueo=0 con capturas explícitas. No necesita eliminar ni recrear casas.
- Explica el recorrido y los controles. No concedas recompensas de cuenta. La concurrencia real de victoria debe probarse con dos clientes antes de considerar el juego validado.

## Otros patrones

## Fila, plazas y turnos

Toda partida tiene un pasaje de espera, una palanca de entrada y exactamente N plazas. La puerta nativa de la sala debe seguir conectada al pasaje. Usa límites fijos (vallas no interactivas); una puerta que los espectadores puedan abrir no aísla una partida. Nunca bloquees la puerta nativa con una valla ni con Wired.

La palanca comprueba jugador sobre la placa de fila y fase de espera. Cada plaza tiene su propio estado de reserva: se cambia ANTES del teletransporte. La llamada condicional a pilas de entrada con efecto unirse a equipo + teletransportar admite solo la primera plaza libre que satisfaga las condiciones en el coordinador de salas generadas. Dos activaciones simultáneas se serializan. No uses una placa de presión como memoria.

Equipos reales: GameTeamColors.values() = NONE, RED, GREEN, BLUE, YELLOW; parámetros 1=rojo, 2=verde, 3=azul, 4=amarillo. No confundas 2 con azul. Teletransporte por equipo alcanza a sus miembros aunque la pila sea activada por un temporizador sin usuario.

Fase de cuatro estados en wf_floor_switch2: 0=espera, 1=cuenta atrás, 2=partida. Solo arma la cuenta atrás cuando TODAS las plazas tienen jugadores. Captura fase=1 y reinicia temporizadores; wf_trg_at_given_time params=[4] espera 2 segundos (unidades de 500 ms). Al cumplirse, verifica otra vez la presencia y captura fase=2 antes de enviar cada equipo a su control. Revisa periódicamente plazas vacías y cuenta atrás interrumpida; libera reservas abandonadas después del retraso de teletransporte.

Todos los controles del juego exigen fase=2 y que el jugador esté en su control y equipo. Todas las victorias exigen fase=2; la primera captura fase=0 de manera serializada para impedir dos ganadores. Restaura objetivos, conserva la reserva del ganador, libera las demás y teletransporta por equipo: ganador a SU plaza original, perdedores a la placa de fila. Vuelve a permitir la palanca de entrada. No reinicies la partida cuando solo un espectador intente entrar.

La herramienta preview_race_game reserva la fila, plazas, carriles y pilas. submit_race_game compila y configura esas reglas con muebles del catálogo; la decoración no debe invadir sus casillas. Para otros juegos aplica el mismo protocolo de fases y reservas; no entregues una sala que solo anuncie la victoria sin recolocar a los participantes.

## Juego vacío, colisiones y Pirámide escondida

Cada juego necesita un reinicio cuando no quede ningún participante en sus casillas de juego ni plazas, aunque haya espectadores en la sala. Una pila periódica comprueba fase=2 y la ausencia de jugadores en TODAS las posiciones de participantes; captura fase=0, libera todas las reservas, restaura posiciones/estados de objetos y reinicia temporizadores. Comprueba de nuevo después de 2 segundos para cubrir teletransportes. No uses la ausencia de jugadores en una única plaza para declarar vacío un juego de varios jugadores. El compilador de carreras ya incluye estas reglas.

Invoca la pila de reinicio mediante wf_act_execute_stack_custom desde el repetidor; la pila destino tiene captura inmediata de fase/reservas y condiciones de ausencia. El coordinador evalúa todas sus condiciones con AND. No pongas varias condiciones de ausencia de la misma clase directamente con el repetidor: la agrupación nativa podría aceptar solo una. Cada selección respeta maxSelection; si las posiciones no caben en una caja, sepáralas en varias condiciones en esa pila coordinada. Comprueba también ocupación de la plaza antes de reservarla y usa un solo destino de teletransporte por plaza.

`wf_pyramid` es la Pirámide escondida del catálogo (interaction=pyramid), no pyramide_floor1. En este servidor ya no cambia automáticamente: estado 0=visible/bloquea, 1=oculta/transitable. El dueño o alguien con derechos puede Usar/doble clic; `wf_act_toggle_state` o capturas de estado pueden controlarla. No se puede cerrar manualmente sobre un jugador. No pongas una pirámide a alternar mediante un repetidor sin una regla que lo pida.

La pirámide no declara por sí sola una victoria ni expulsa jugadores. Para un expulsor por colisión consulta `wf_trg_collision` y `wf_act_dont_chase`: la implementación instalada de dont_chase detecta usuarios cardinalmente adyacentes (y sobre el mueble) sin desplazarlo, y emite WiredCollissionRunnable con el usuario y el mueble. Selecciona la pirámide/obstáculo de colisión en ese efecto; el trigger collision no admite selección propia. Su pila exige fase=2 y condición de equipo del actor, y teletransporta al jugador que colisionó a SU plaza si gana o a la fila si pierde. Aísla las distintas zonas/obstáculos y consulta las condiciones nativas disponibles para que una colisión de otra zona no dispare una regla equivocada. No confundas detección de proximidad del efecto dont_chase con un clic en la pirámide ni con colisión física al caminar.

En juegos con tiempo, el temporizador se arma al empezar la partida, no al construir la sala: captura fase=2 y reinicia temporizadores. Al vencer exige fase=2, captura fase=0, libera TODAS las reservas y devuelve cada equipo a la fila mediante sus efectos de teletransporte por equipo; restaura obstáculos/objetivos. Un temporizador sin usuario no puede usar un efecto que solo teletransporta al actor. En victoria aplica la regla pedida del ganador a su misma plaza y perdedores a la fila. Consulta describe_wired antes de usar esas interacciones.

preview_race_game y submit_race_game admiten timeLimit en segundos de juego, aparte de startDelay: null/0 sin límite; un entero positivo si el usuario pide un juego con tiempo. El compilador incluye expulsión por equipo y reinicio al vencer. No añadas un límite si no se solicita.

Referencias: [guía oficial de pilas Wired](https://help.habbo.com/hc/en-us/articles/360011620099-What-is-Wired-Furni) y las implementaciones locales verificadas de WiredEffectJoinTeam, WiredEffectTeleport, WiredTriggerAtSetTime y los teletransportes por equipo de CollisionAndTeamWired. La API de Habbo posterior con selectores no está instalada aquí: no inventes esas cajas.

- Puerta con palabra: disparador de palabra, condición de bloqueo si procede, efecto de estado/restauración de una puerta; placa o palabra de reinicio.
- Circuito de obstáculos: placas independientes, teletransporte a puntos seguros, condiciones por estado y efectos de movimiento; los obstáculos deben dejar una ruta válida.
- Puzzle de interruptores: estados compartidos en lámparas o interruptores, condición de captura del patrón correcto, victoria bloqueada y reinicio a estado inicial.
- Simon o secuencia: estados separados para fase, entradas permitidas y fallo; no simules memoria por jugador con un mueble global. Una variable por jugador exige soporte real confirmado por `describe_wired`.
- Juegos con bots: requieren bots reales ya presentes; no inventes IDs ni declares que colocar un mueble crea un bot.
- Freeze/Banzai: requieren sus muebles y controladores de juego nativos, además de Wired opcionales. No confundas un temporizador decorativo con el controlador de la partida. Consulta inicio, fin y condiciones de partida antes de diseñarlos.

El plano propone muebles; la validación y el servidor deciden si pueden colocarse/configurarse. Si una mecánica no está soportada, explícalo; no inventes un Wired ni afirmes que está probada.
