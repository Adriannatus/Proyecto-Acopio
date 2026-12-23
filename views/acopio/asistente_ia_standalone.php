<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remy-Gear | Gestión de Acopio</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
    
    <style>
        :root {
            --iu-red: #D32F2F;       /* Rojo institucional */
            --iu-blue: #1A365D;      /* Azul marino institucional */
            --iu-bg: #EAEAEA;        /* Fondo gris claro general */
            --iu-white: #FFFFFF;     /* Blanco limpio */
            --iu-text: #2D3748;      /* Texto oscuro legible */
        }

        body, html {
            background-color: var(--iu-bg) !important;
            color: var(--iu-text) !important;
            font-family: Arial, Helvetica, sans-serif;
        }

        /* Barra de navegación superior */
        .top-nav-bar {
            background-color: var(--iu-blue);
            border-bottom: 5px solid var(--iu-red);
            box-shadow: 0 4px 12px rgba(26, 54, 93, 0.2);
        }

        .nav-link-btn {
            background-color: var(--iu-white);
            color: var(--iu-blue);
            font-weight: bold;
            border-top: 3px solid var(--iu-red);
            transition: all 0.25s ease;
        }

        .nav-link-btn:hover {
            background-color: var(--iu-red);
            color: var(--iu-white);
            transform: translateY(-1px);
        }

        /* Cajas institucionales decoradas */
        .institutional-box {
            background-color: var(--iu-white);
            border: 1px solid #CBD5E0;
            border-top: 3px solid var(--iu-blue);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -1px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
        }

        .institutional-box:hover {
            box-shadow: 0 10px 15px -3px rgba(26, 54, 93, 0.1);
        }

        .red-header-tab {
            background: linear-gradient(135deg, var(--iu-red), #B71C1C);
            color: var(--iu-white);
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid rgba(255,255,255,0.2);
        }

        /* Botones de acción rápida */
        .quick-btn {
            border-left: 3px solid transparent;
            transition: all 0.2s ease;
        }

        .quick-btn:hover {
            border-left-color: var(--iu-red);
            background-color: #F7FAFC;
            padding-left: 14px;
        }
    </style>
</head>
<body class="antialiased">

    <div class="min-h-screen flex flex-col">

        <!-- 1. Barra superior institucional limpia y decorada -->
        <header class="top-nav-bar text-white">
            <div class="max-w-7xl mx-auto px-6 py-4 flex flex-wrap items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="bg-white text-blue-900 p-2.5 rounded-lg font-bold shadow-md border-b-2 border-red-600">
                        <i class="fa-solid fa-graduation-cap text-xl"></i>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase tracking-widest text-red-300 font-extrabold bg-red-900/40 px-2 py-0.5 rounded">Módulo Acopio</span>
                        <h1 class="text-lg font-extrabold tracking-tight mt-0.5">Remy-Gear</h1>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <a href="index.php" class="nav-link-btn px-4 py-2 rounded-lg text-xs shadow flex items-center">
                        <i class="fa-solid fa-house mr-1.5 text-red-600"></i> Volver a Acopio
                    </a>
                </div>
            </div>
        </header>

        <!-- 2. Contenido Principal -->
        <main class="flex-1 max-w-7xl w-full mx-auto p-4 md:p-6 grid grid-cols-1 lg:grid-cols-4 gap-6">

            <!-- Columna Izquierda: Remy-Gear y accesos rápidos -->
            <aside class="lg:col-span-1 space-y-5">
                <div class="institutional-box rounded-xl overflow-hidden">
                    <div class="red-header-tab px-4 py-3 text-xs flex items-center justify-between">
                        <span>ASISTENTE VIRTUAL</span>
                        <i class="fa-solid fa-robot text-sm"></i>
                    </div>
                    <div class="p-5 text-center bg-white">
                        <div class="w-20 h-20 mx-auto mb-3 bg-red-50 border-2 border-red-600 rounded-full flex items-center justify-center text-red-600 shadow-inner relative">
                            <img src="../../public/Imagenes_grupales/remii-logo.png" alt="Grupo IEH" class="w-16 h-16 object-contain">
                            <span class="absolute bottom-0 right-0 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></span>
                        </div>
                        <h3 class="font-bold text-blue-900 text-sm">¡Hola, soy Remy-Gear!</h3>
                        <p class="text-xs text-gray-500 mt-1 mb-3">Tu guía para la gestión de Acopio.</p>
                        <div class="bg-red-50 border border-red-200 text-red-700 text-xs py-2 px-3 rounded-lg font-semibold shadow-2xs">
                            <i class="fa-solid fa-circle-info mr-1"></i> ¿En qué puedo ayudarte?
                        </div>
                    </div>
                </div>

                <!-- Panel de Accesos Rápidos -->
                <div class="institutional-box rounded-xl overflow-hidden">
                    <div class="red-header-tab px-4 py-3 text-xs flex items-center justify-between">
                        <span>NAVEGACIÓN RÁPIDA</span>
                        <i class="fa-solid fa-compass"></i>
                    </div>
                    <div class="p-2.5 bg-white flex flex-col space-y-1.5 text-xs" id="quick-links">
                        <button onclick="sendQuickQuery('¿Cómo consulto el stock de una sede?')" class="quick-btn text-left px-3 py-2.5 text-blue-900 font-bold rounded flex items-center justify-between"><span class="flex items-center"><i class="fa-solid fa-boxes-stacked text-red-600 mr-2.5"></i> Inventario y stock</span><i class="fa-solid fa-chevron-right text-[10px] text-gray-400"></i></button>
                        <button onclick="sendQuickQuery('¿Cómo registro una entrada, salida o traslado?')" class="quick-btn text-left px-3 py-2.5 text-blue-900 font-bold rounded flex items-center justify-between"><span class="flex items-center"><i class="fa-solid fa-arrow-right-arrow-left text-red-600 mr-2.5"></i> Movimientos</span><i class="fa-solid fa-chevron-right text-[10px] text-gray-400"></i></button>
                        <button onclick="sendQuickQuery('¿Cómo registro un insumo?')" class="quick-btn text-left px-3 py-2.5 text-blue-900 font-bold rounded flex items-center justify-between"><span class="flex items-center"><i class="fa-solid fa-box text-red-600 mr-2.5"></i> Insumos</span><i class="fa-solid fa-chevron-right text-[10px] text-gray-400"></i></button>
                        <button onclick="sendQuickQuery('¿Cómo solicito insumos a otra sede?')" class="quick-btn text-left px-3 py-2.5 text-blue-900 font-bold rounded flex items-center justify-between"><span class="flex items-center"><i class="fa-solid fa-clipboard-list text-red-600 mr-2.5"></i> Solicitudes</span><i class="fa-solid fa-chevron-right text-[10px] text-gray-400"></i></button>
                        <button onclick="sendQuickQuery('¿Qué puede hacer un administrador?')" class="quick-btn text-left px-3 py-2.5 text-blue-900 font-bold rounded flex items-center justify-between"><span class="flex items-center"><i class="fa-solid fa-user-gear text-red-600 mr-2.5"></i> Administración</span><i class="fa-solid fa-chevron-right text-[10px] text-gray-400"></i></button>
                    </div>
                </div>
            </aside>

            <!-- Columna Derecha: Panel Central de Chat e Interacción -->
            <section class="lg:col-span-3 flex flex-col space-y-4">
                
                <div class="institutional-box rounded-xl p-4 md:p-5 flex flex-wrap items-center justify-between border-l-4 border-l-red-600">
                    <div>
                        <h2 class="font-extrabold text-blue-900 text-base md:text-lg flex items-center">
                            <i class="fa-solid fa-boxes-stacked text-red-600 mr-2"></i> CENTRO DE AYUDA · GESTIÓN DE ACOPIO
                        </h2>
                        <p class="text-xs text-gray-600 mt-0.5">Remy-Gear orienta sobre las funciones disponibles en el módulo de Acopio.</p>
                    </div>
                    <div class="mt-3 md:mt-0 flex items-center space-x-2">
                        <button onclick="resetChat()" class="text-xs text-blue-900 hover:text-red-600 font-bold px-3 py-1.5 bg-gray-100 rounded-lg border border-gray-300 transition shadow-2xs flex items-center">
                            <i class="fa-solid fa-rotate mr-1.5"></i> Reiniciar chat
                        </button>
                        <span class="px-3 py-1.5 bg-red-600 text-white text-xs font-bold rounded-lg shadow-sm flex items-center">
                            <span class="w-2 h-2 rounded-full bg-white inline-block mr-1.5 animate-pulse"></span> ONLINE
                        </span>
                    </div>
                </div>

                <!-- Caja principal del chat -->
                <div class="institutional-box rounded-xl p-5 flex-1 flex flex-col justify-between min-h-[440px]">
                    
                    <!-- Historial de mensajes -->
                    <div id="chat-messages" class="space-y-4 mb-4 overflow-y-auto max-h-[380px] pr-2">
                        <div class="flex items-start space-x-3">
                            <div class="w-9 h-9 rounded-full bg-blue-900 text-white flex items-center justify-center shrink-0 font-bold text-xs shadow-md border border-red-500">
                                RG
                            </div>
                            <div class="bg-gray-50 border border-gray-200 p-4 rounded-xl border-l-4 border-l-red-600 max-w-xl text-gray-800 shadow-xs relative">
                                <p class="font-bold text-blue-900 text-sm mb-1 flex items-center">
                                    <i class="fa-solid fa-robot text-red-600 mr-1.5 text-xs"></i> ¡Hola! Soy Remy-Gear
                                </p>
                                <p class="text-xs leading-relaxed mb-3">Puedo orientarte para consultar existencias, registrar insumos, movimientos y solicitudes, y administrar sedes y cuentas según los permisos de tu usuario.</p>
                                <button onclick="speakText(this.parentElement.innerText)" class="text-xs text-blue-900 hover:text-red-600 font-bold flex items-center bg-white px-2.5 py-1 rounded border border-gray-200 shadow-2xs transition">
                                    <i class="fa-solid fa-volume-high mr-1 text-red-600"></i> Escuchar respuesta
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Cuadro de entrada de texto inferior -->
                    <div class="relative mt-4">
                        <input type="text" id="user-input" placeholder="Pregunta sobre inventario, movimientos, sedes o solicitudes..." class="w-full px-4 py-3.5 bg-white text-gray-800 border-2 border-blue-900 rounded-xl focus:outline-none focus:border-red-600 pr-14 text-sm shadow-inner transition" onkeypress="handleKeyPress(event)">
                        <button onclick="sendMessage()" class="absolute right-2 top-2 bottom-2 px-4 bg-blue-900 hover:bg-red-600 text-white rounded-lg transition shadow flex items-center justify-center">
                            <i class="fa-solid fa-paper-plane text-xs"></i>
                        </button>
                    </div>

                </div>

            </section>

        </main>

        <section class="max-w-7xl w-full mx-auto px-4 pb-8 md:px-6" aria-labelledby="faq-title">
            <div class="institutional-box rounded-xl overflow-hidden">
                <div class="red-header-tab px-5 py-4 flex items-center justify-between">
                    <div>
                        <h2 id="faq-title" class="text-sm font-bold">
                            <i class="fa-solid fa-circle-question mr-2"></i> PREGUNTAS FRECUENTES
                        </h2>
                        <p class="mt-1 text-xs font-normal normal-case tracking-normal">Respuestas rápidas sobre la gestión de Acopio.</p>
                    </div>
                    <a href="asistente_faq.php" class="rounded-lg border border-white/50 px-3 py-2 text-xs font-bold transition hover:bg-white hover:text-red-700">
                        Ver centro de ayuda
                    </a>
                </div>
                <div class="grid grid-cols-1 gap-3 bg-white p-4 md:grid-cols-2">
                    <details class="rounded-lg border border-red-100 bg-red-50/50 p-4">
                        <summary class="cursor-pointer text-sm font-bold text-blue-900">¿Cómo consulto y actualizo las existencias?</summary>
                        <p class="mt-3 text-xs leading-relaxed text-gray-700">
                            Consulta insumos y stock por sede en <a class="font-bold text-red-700 hover:underline" href="index.php">Gestión de inventario</a>.
                            Para registrar entradas, salidas o traslados, abre <a class="font-bold text-red-700 hover:underline" href="actualizar_inventario.php">Movimientos</a>.
                        </p>
                    </details>
                    <details class="rounded-lg border border-red-100 bg-red-50/50 p-4">
                        <summary class="cursor-pointer text-sm font-bold text-blue-900">¿Cómo registro un movimiento de inventario?</summary>
                        <p class="mt-3 text-xs leading-relaxed text-gray-700">
                            En <a class="font-bold text-red-700 hover:underline" href="actualizar_inventario.php">Movimientos</a>, elige Entrada, Salida o Traslado, selecciona el insumo y la cantidad y completa los campos. Los traslados requieren una sede de destino.
                        </p>
                    </details>
                    <details class="rounded-lg border border-red-100 bg-red-50/50 p-4">
                        <summary class="cursor-pointer text-sm font-bold text-blue-900">¿Cómo se registran y administran las sedes?</summary>
                        <p class="mt-3 text-xs leading-relaxed text-gray-700">
                            Los administradores pueden crear sedes en <a class="font-bold text-red-700 hover:underline" href="registro_sede.php">Registrar sede</a> y editarlas en <a class="font-bold text-red-700 hover:underline" href="administracion.php">Administración</a>. Consulta sedes existentes en <a class="font-bold text-red-700 hover:underline" href="sedes_por_estado.php">Sedes</a>.
                        </p>
                    </details>
                    <details class="rounded-lg border border-red-100 bg-red-50/50 p-4">
                        <summary class="cursor-pointer text-sm font-bold text-blue-900">¿Cómo se gestionan las cuentas y permisos?</summary>
                        <p class="mt-3 text-xs leading-relaxed text-gray-700">
                            Los administradores pueden gestionar roles y cuentas desde <a class="font-bold text-red-700 hover:underline" href="administracion.php#usuarios">Administración de usuarios</a>. Cada usuario puede revisar sus datos en <a class="font-bold text-red-700 hover:underline" href="perfil.php">Perfil</a>.
                        </p>
                    </details>
                    <details class="rounded-lg border border-red-100 bg-red-50/50 p-4 md:col-span-2">
                        <summary class="cursor-pointer text-sm font-bold text-blue-900">¿Cómo solicito insumos a otra sede?</summary>
                        <p class="mt-3 text-xs leading-relaxed text-gray-700">
                            En <a class="font-bold text-red-700 hover:underline" href="solicitudes.php">Solicitudes</a>, elige un insumo disponible en otra sede, indica la cantidad y el motivo. Las solicitudes aprobadas se transfieren desde esa sede.
                        </p>
                    </details>
                </div>
            </div>
        </section>

        <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>

    </div>

    <!-- Script Funcional (Chat, Accesos y Voz) -->
    <script>
        function sendMessage() {
            const input = document.getElementById('user-input');
            const text = input.value.trim();
            if (!text) return;

            appendMessage(text, 'user');
            input.value = '';

            setTimeout(() => {
                let botResponse = "Puedo orientarte sobre existencias, movimientos, insumos, sedes, solicitudes, cuentas y reportes. El acceso a algunas acciones depende de tu rol.";
                
                const lower = text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                if (lower.includes('movimiento') || lower.includes('entrada') || lower.includes('salida') || lower.includes('traslado')) {
                    botResponse = 'En <a href="actualizar_inventario.php">Movimientos</a> registra entradas, salidas o traslados. Para un traslado debes seleccionar la sede de destino.';
                } else if (lower.includes('inventario') || lower.includes('stock') || lower.includes('existencia')) {
                    botResponse = 'En <a href="index.php">Gestión de inventario</a> consulta existencias por sede. Usa <a href="actualizar_inventario.php">Movimientos</a> para registrar cambios; los administradores también pueden editar stock actual y mínimo en Administración.';
                } else if (lower.includes('sede') || lower.includes('ubicacion') || lower.includes('estado')) {
                    botResponse = 'Consulta las sedes por estado en <a href="sedes_por_estado.php">Sedes</a>. Los administradores pueden registrar una sede en <a href="registro_sede.php">Registrar sede</a> y editarla en Administración.';
                } else if (lower.includes('solicitud') || lower.includes('pedir') || lower.includes('solicitar')) {
                    botResponse = 'En <a href="solicitudes.php">Solicitudes</a> selecciona un insumo disponible en otra sede, indica la cantidad y el motivo. La solicitud debe aprobarse para transferir las existencias.';
                } else if (lower.includes('insumo') || lower.includes('categoria') || lower.includes('unidad')) {
                    botResponse = 'Registra un insumo con nombre, descripción, categoría, unidad y cantidad inicial desde <a href="registro_insumo.php">Registrar insumo</a>. Los administradores también pueden agregarlo desde Administración.';
                } else if (lower.includes('usuario') || lower.includes('cuenta') || lower.includes('rol') || lower.includes('administrador') || lower.includes('permiso')) {
                    botResponse = 'Los administradores pueden gestionar roles y estados de cuenta en la sección «Administrar usuarios» de <a href="administracion.php#usuarios">Administración</a>.';
                } else if (lower.includes('reporte')) {
                    botResponse = 'Los administradores pueden consultar reportes de inventario, solicitudes, sedes y usuarios en <a href="reportes.php">Reportes</a>.';
                }

                appendMessage(botResponse, 'bot');
            }, 600);
        }

        function sendQuickQuery(query) {
            document.getElementById('user-input').value = query;
            sendMessage();
        }

        function handleKeyPress(event) {
            if (event.key === 'Enter') {
                sendMessage();
            }
        }

        function appendMessage(text, sender) {
            const container = document.getElementById('chat-messages');
            const isUser = sender === 'user';
            
            const wrapper = document.createElement('div');
            wrapper.className = `flex items-start space-x-3 ${isUser ? 'justify-end' : ''}`;

            if (!isUser) {
                wrapper.innerHTML = `
                    <div class="w-9 h-9 rounded-full bg-blue-900 text-white flex items-center justify-center shrink-0 font-bold text-[10px] shadow-md border border-red-500">RG</div>
                    <div class="bg-gray-50 border border-gray-200 p-4 rounded-xl border-l-4 border-l-red-600 max-w-xl text-gray-800 shadow-xs relative">
                        <p class="text-xs leading-relaxed mb-3">${text}</p>
                        <button onclick="speakText(this.parentElement.innerText)" class="text-xs text-blue-900 hover:text-red-600 font-bold flex items-center bg-white px-2.5 py-1 rounded border border-gray-200 shadow-2xs transition">
                            <i class="fa-solid fa-volume-high mr-1 text-red-600"></i> Escuchar respuesta
                        </button>
                    </div>
                `;
            } else {
                wrapper.innerHTML = `
                    <div class="bg-blue-900 text-white p-3.5 rounded-xl max-w-xl text-xs leading-relaxed shadow-md border-r-2 border-red-500">
                        ${escapeHtml(text)}
                    </div>
                    <div class="w-9 h-9 rounded-full bg-red-600 text-white flex items-center justify-center shrink-0 font-bold text-xs shadow-md border border-white">U</div>
                `;
            }

            container.appendChild(wrapper);
            container.scrollTop = container.scrollHeight;
        }

        function resetChat() {
            const container = document.getElementById('chat-messages');
            container.innerHTML = `
                <div class="flex items-start space-x-3">
                    <div class="w-9 h-9 rounded-full bg-blue-900 text-white flex items-center justify-center shrink-0 font-bold text-[10px] shadow-md border border-red-500">RG</div>
                    <div class="bg-gray-50 border border-gray-200 p-4 rounded-xl border-l-4 border-l-red-600 max-w-xl text-gray-800 shadow-xs relative">
                        <p class="font-bold text-blue-900 text-sm mb-1 flex items-center">
                            <i class="fa-solid fa-robot text-red-600 mr-1.5 text-xs"></i> ¡Sistema Reiniciado!
                        </p>
                        <p class="text-xs leading-relaxed mb-3">Remy-Gear está listo. ¿Qué necesitas saber sobre la gestión de Acopio?</p>
                        <button onclick="speakText(this.parentElement.innerText)" class="text-xs text-blue-900 hover:text-red-600 font-bold flex items-center bg-white px-2.5 py-1 rounded border border-gray-200 shadow-2xs transition">
                            <i class="fa-solid fa-volume-high mr-1 text-red-600"></i> Escuchar respuesta
                        </button>
                    </div>
                </div>
            `;
        }

        function escapeHtml(text) {
            return text.replace(/[&<>"']/g, (character) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[character]);
        }

        function speakText(text) {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'es-ES';
                utterance.rate = 1.0;
                window.speechSynthesis.speak(utterance);
            } else {
                alert("Tu navegador no soporta la función de voz.");
            }
        }
    </script>
</body>
</html>