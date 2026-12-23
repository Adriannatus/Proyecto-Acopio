<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remy-Gear | Ayuda de Acopio</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome para Iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
    <style>
        :root {
    --institution-red: #DA291C;   /* Rojo */
    --institution-blue: #0033A0;  /* Azul */
    --institution-white: #FFFFFF; /* Blanco */
}

        .faq-content-panel {
            border-color: transparent !important;
            background-color: var(--institution-white) !important;
            box-shadow: none !important;
        }

        .faq-content-panel h2 .fa-circle-question {
            color: var(--institution-red) !important;
        }

        .faq-pill.active {
            background-color: var(--institution-red) !important;
            color: var(--institution-white) !important;
        }

        .assistant-chat-panel {
            border-color: transparent !important;
            box-shadow: none !important;
        }

        .faq-item:nth-of-type(3n + 1) {
            border-color: transparent !important;
            background-color: var(--institution-red-soft) !important;
            box-shadow: none !important;
        }

        .faq-item:nth-of-type(3n + 1) > button {
            background-color: var(--institution-red-soft) !important;
            color: var(--institution-black) !important;
        }

        .faq-item:nth-of-type(3n + 1) > button i {
            color: var(--institution-red) !important;
        }

        .faq-item:nth-of-type(3n + 1) .faq-content {
            border-top: 0 !important;
            background-color: var(--institution-white) !important;
            color: var(--institution-black) !important;
        }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased">

    <!-- Contenedor Principal -->
    <div class="min-h-screen flex flex-col">
        
        <!-- Navbar Superior -->
        <header class="bg-slate-900 text-white shadow-md">
            <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
                <div class="flex items-center space-x-3">
                    <div class="bg-blue-600 p-2 rounded-lg text-white">
                        <i class="fa-solid fa-robot text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold tracking-wide">Remy-Gear <span class="text-blue-400 text-xs px-2 py-0.5 bg-blue-900/60 rounded-full border border-blue-700">Módulo Acopio</span></h1>
                        <p class="text-xs text-slate-400">Asistente y centro de ayuda de Acopio</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-sm bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg transition border border-slate-700">
                        <i class="fa-solid fa-arrow-left mr-1"></i> Volver al Panel
                    </a>
                </div>
            </div>
        </header>

        <!-- Cuerpo Principal: Grid de 2 Columnas -->
        <main class="max-w-7xl mx-auto px-4 py-6 flex-1 w-full grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Columna Izquierda: Preguntas Frecuentes (FAQ) -->
            <section class="faq-content-panel lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 flex flex-col overflow-hidden">
                <div class="p-5 border-b border-slate-100 bg-slate-50 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-800"><i class="fa-solid fa-circle-question text-blue-600 mr-2"></i> Preguntas Frecuentes (FAQ)</h2>
                        <p class="text-xs text-slate-500">Respuestas sobre sedes, insumos, existencias, movimientos y solicitudes.</p>
                    </div>
                    <!-- Buscador de FAQ -->
                    <div class="relative w-full sm:w-64">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" id="faqSearch" placeholder="Buscar pregunta..." 
                            class="w-full pl-9 pr-4 py-1.5 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <!-- Categorías de FAQ -->
                <div class="p-4 bg-slate-50/50 border-b border-slate-100 flex flex-wrap gap-2 text-xs">
                    <button onclick="filterFaq('all')" class="faq-pill active px-3 py-1.5 rounded-lg bg-blue-600 text-white font-medium transition shadow-sm">Todas</button>
                    <button onclick="filterFaq('inventario')" class="faq-pill px-3 py-1.5 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 font-medium transition">Inventario</button>
                    <button onclick="filterFaq('suministros')" class="faq-pill px-3 py-1.5 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 font-medium transition">Movimientos</button>
                    <button onclick="filterFaq('sedes')" class="faq-pill px-3 py-1.5 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 font-medium transition">Sedes</button>
                    <button onclick="filterFaq('solicitudes')" class="faq-pill px-3 py-1.5 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 font-medium transition">Solicitudes</button>
                    <button onclick="filterFaq('usuarios')" class="faq-pill px-3 py-1.5 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 font-medium transition">Usuarios</button>
                </div>

                <!-- Lista de Acordeones de FAQ -->
                <div class="p-4 space-y-3 overflow-y-auto max-h-[550px]" id="faqList">
                    
                    <!-- Item 1 -->
                    <div class="faq-item border border-slate-200 rounded-lg overflow-hidden transition" data-category="inventario">
                        <button onclick="toggleFaq(this)" class="w-full text-left px-4 py-3 bg-white hover:bg-slate-50 flex justify-between items-center font-medium text-sm text-slate-700">
                            <span>¿Cómo consulto y actualizo las existencias?</span>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200"></i>
                        </button>
                        <div class="faq-content hidden px-4 py-3 bg-slate-50 text-xs text-slate-600 border-t border-slate-100 leading-relaxed">
                            En <a href="index.php">Gestión de inventario</a> puedes consultar insumos y stocks por sede. Usa <a href="actualizar_inventario.php">Movimientos</a> para registrar entradas, salidas o traslados. El administrador también puede ajustar el stock actual y el mínimo desde <a href="administracion.php">Administración de sedes e inventario</a>.
                        </div>
                    </div>

                    <!-- Item 2 -->
                    <div class="faq-item border border-slate-200 rounded-lg overflow-hidden transition" data-category="suministros">
                        <button onclick="toggleFaq(this)" class="w-full text-left px-4 py-3 bg-white hover:bg-slate-50 flex justify-between items-center font-medium text-sm text-slate-700">
                            <span>¿Cómo registro un movimiento de inventario?</span>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200"></i>
                        </button>
                        <div class="faq-content hidden px-4 py-3 bg-slate-50 text-xs text-slate-600 border-t border-slate-100 leading-relaxed">
                            Abre <a href="actualizar_inventario.php">Movimientos</a>, elige Entrada, Salida o Traslado a otra sede, selecciona el insumo y la cantidad, y completa los campos solicitados. Los traslados requieren elegir una sede de destino.
                        </div>
                    </div>

                    <!-- Item 3 -->
                    <div class="faq-item border border-slate-200 rounded-lg overflow-hidden transition" data-category="sedes">
                        <button onclick="toggleFaq(this)" class="w-full text-left px-4 py-3 bg-white hover:bg-slate-50 flex justify-between items-center font-medium text-sm text-slate-700">
                            <span>¿Cómo se registran y administran las sedes?</span>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200"></i>
                        </button>
                        <div class="faq-content hidden px-4 py-3 bg-slate-50 text-xs text-slate-600 border-t border-slate-100 leading-relaxed">
                            Un administrador puede registrar una sede desde <a href="registro_sede.php">Registrar sede</a> y editar su nombre y ubicación desde <a href="administracion.php">Administración</a>. La página <a href="sedes_por_estado.php">Sedes</a> permite consultar las sedes agrupadas por estado.
                        </div>
                    </div>

                    <!-- Item 4 -->
                    <div class="faq-item border border-slate-200 rounded-lg overflow-hidden transition" data-category="usuarios">
                        <button onclick="toggleFaq(this)" class="w-full text-left px-4 py-3 bg-white hover:bg-slate-50 flex justify-between items-center font-medium text-sm text-slate-700">
                            <span>¿Cómo se gestionan las cuentas y permisos?</span>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200"></i>
                        </button>
                        <div class="faq-content hidden px-4 py-3 bg-slate-50 text-xs text-slate-600 border-t border-slate-100 leading-relaxed">
                            Los administradores pueden ver las cuentas desde la sección «Administrar usuarios» de <a href="administracion.php#usuarios">Administración</a>, cambiar roles, bloquear o desbloquear cuentas y eliminarlas. Cada usuario puede revisar sus datos en <a href="perfil.php">Perfil</a>.
                        </div>
                    </div>

                    <!-- Item 5 -->
                    <div class="faq-item border border-slate-200 rounded-lg overflow-hidden transition" data-category="solicitudes">
                        <button onclick="toggleFaq(this)" class="w-full text-left px-4 py-3 bg-white hover:bg-slate-50 flex justify-between items-center font-medium text-sm text-slate-700">
                            <span>¿Cómo solicito insumos a otra sede?</span>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200"></i>
                        </button>
                        <div class="faq-content hidden px-4 py-3 bg-slate-50 text-xs text-slate-600 border-t border-slate-100 leading-relaxed">
                            En <a href="solicitudes.php">Solicitudes</a>, selecciona el insumo disponible en otra sede, indica la cantidad y el motivo. Las solicitudes aprobadas se transfieren desde esa sede.
                        </div>
                    </div>

                </div>
            </section>

            <!-- Columna derecha: chat Remy-Gear -->
            <section class="assistant-chat-panel lg:col-span-1 bg-white rounded-xl shadow-sm border border-slate-200 flex flex-col overflow-hidden h-[640px]">
                
                <!-- Cabecera del Chat -->
                <div class="p-4 bg-slate-900 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="relative">
                            <div class="w-3 h-3 bg-emerald-500 rounded-full absolute bottom-0 right-0 border-2 border-slate-900"></div>
                            <div class="bg-blue-600 w-8 h-8 rounded-full flex items-center justify-center text-white font-bold text-xs">
                                <i class="fa-solid fa-brain"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold">Remy-Gear</h3>
                            <p class="text-[10px] text-slate-400">Asistente de Gestión de Acopio</p>
                        </div>
                    </div>
                    <button onclick="clearChat()" class="text-slate-400 hover:text-white text-xs transition" title="Reiniciar chat">
                        <i class="fa-solid fa-rotate-right"></i>
                    </button>
                </div>

                <!-- Historial de Conversación -->
                <div id="chatContainer" class="flex-1 p-4 overflow-y-auto space-y-3 bg-slate-50/50 text-xs">
                    <!-- Mensaje de bienvenida del Bot -->
                    <div class="flex items-start space-x-2">
                        <div class="bg-blue-600 text-white rounded-full w-6 h-6 flex items-center justify-center shrink-0 font-bold text-[10px]">RG</div>
                        <div class="bg-white border border-slate-200 rounded-2xl rounded-tl-none p-3 shadow-sm text-slate-700 max-w-[85%] leading-relaxed">
                            ¡Hola! Soy <strong>Remy-Gear</strong>. Puedo orientarte sobre existencias, movimientos, insumos, sedes, solicitudes y cuentas de Acopio.
                        </div>
                    </div>
                </div>

                <!-- Sugerencias Rápidas -->
                <div class="p-2 bg-slate-100 border-t border-slate-200 flex gap-1.5 overflow-x-auto text-[11px]">
                    <button onclick="sendPreset('¿Cómo funciona el inventario?')" class="bg-white hover:bg-blue-50 text-slate-600 border border-slate-200 px-2.5 py-1 rounded-full whitespace-nowrap transition">📦 Inventario</button>
                    <button onclick="sendPreset('¿Dónde están las sedes?')" class="bg-white hover:bg-blue-50 text-slate-600 border border-slate-200 px-2.5 py-1 rounded-full whitespace-nowrap transition">🏢 Sedes</button>
                    <button onclick="sendPreset('¿Cómo registro una entrada, salida o traslado?')" class="bg-white hover:bg-blue-50 text-slate-600 border border-slate-200 px-2.5 py-1 rounded-full whitespace-nowrap transition">🔄 Movimientos</button>
                </div>

                <!-- Barra de Entrada de Texto -->
                <div class="p-3 bg-white border-t border-slate-200 flex items-center space-x-2">
                    <input type="text" id="chatInput" placeholder="Escribe tu consulta aquí..." 
                        class="flex-1 bg-slate-100 border border-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition"
                        onkeypress="handleKeyPress(event)">
                    <button onclick="sendMessage()" class="bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-2 rounded-lg text-xs transition flex items-center justify-center shadow-sm">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </div>

            </section>

        </main>

        <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>

    </div>

    <!-- Scripts de Funcionalidad -->
    <script>
        // Funcionalidad de Acordeón FAQ
        function toggleFaq(button) {
            const content = button.nextElementSibling;
            const icon = button.querySelector('i');
            
            // Cerrar otros abiertos opcionalmente o alternar actual
            content.classList.toggle('hidden');
            icon.classList.toggle('rotate-180');
        }

        // Buscador y Filtrado de FAQ
        const faqSearch = document.getElementById('faqSearch');
        faqSearch.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const items = document.querySelectorAll('.faq-item');
            
            items.forEach(item => {
                const text = item.innerText.toLowerCase();
                if(text.includes(term)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        function filterFaq(category) {
            // Actualizar pestañas activas
            document.querySelectorAll('.faq-pill').forEach(btn => {
                btn.classList.remove('bg-blue-600', 'text-white', 'shadow-sm');
                btn.classList.add('bg-white', 'text-slate-600', 'border', 'border-slate-200');
            });
            const activeButton = document.querySelector(`.faq-pill[onclick="filterFaq('${category}')"]`);
            if (activeButton) {
                activeButton.classList.remove('bg-white', 'text-slate-600', 'border', 'border-slate-200');
                activeButton.classList.add('bg-blue-600', 'text-white', 'shadow-sm');
            }

            const items = document.querySelectorAll('.faq-item');
            items.forEach(item => {
                if (category === 'all' || item.getAttribute('data-category') === category) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        // Respuestas de ayuda basadas en las funciones de Acopio.
        const chatContainer = document.getElementById('chatContainer');
        const chatInput = document.getElementById('chatInput');

        function sendPreset(text) {
            chatInput.value = text;
            sendMessage();
        }

        function handleKeyPress(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        }

        function clearChat() {
            chatContainer.innerHTML = `
                <div class="flex items-start space-x-2">
                    <div class="bg-blue-600 text-white rounded-full w-6 h-6 flex items-center justify-center shrink-0 font-bold text-[10px]">RG</div>
                    <div class="bg-white border border-slate-200 rounded-2xl rounded-tl-none p-3 shadow-sm text-slate-700 max-w-[85%] leading-relaxed">
                        Chat reiniciado. ¿Qué necesitas saber sobre la gestión de Acopio?
                    </div>
                </div>
            `;
        }

        function sendMessage() {
            const text = chatInput.value.trim();
            if(!text) return;

            // Añadir mensaje del usuario
            const userMsg = document.createElement('div');
            userMsg.className = 'flex items-start justify-end space-x-2';
            userMsg.innerHTML = `
                <div class="bg-blue-600 text-white rounded-2xl rounded-tr-none p-3 shadow-sm max-w-[85%] leading-relaxed">${escapeHtml(text)}</div>
                <div class="bg-slate-700 text-white rounded-full w-6 h-6 flex items-center justify-center shrink-0 font-bold text-[10px]">T</div>
            `;
            chatContainer.appendChild(userMsg);
            chatInput.value = '';
            chatContainer.scrollTop = chatContainer.scrollHeight;

            // Responder con la guía disponible para el módulo de Acopio.
            setTimeout(() => {
                const botReply = generateAIResponse(text);
                const botMsg = document.createElement('div');
                botMsg.className = 'flex items-start space-x-2';
                botMsg.innerHTML = `
                    <div class="bg-blue-600 text-white rounded-full w-6 h-6 flex items-center justify-center shrink-0 font-bold text-[10px]">RG</div>
                    <div class="bg-white border border-slate-200 rounded-2xl rounded-tl-none p-3 shadow-sm text-slate-700 max-w-[85%] leading-relaxed">${botReply}</div>
                `;
                chatContainer.appendChild(botMsg);
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }, 600);
        }

        function generateAIResponse(query) {
            const q = query.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            if (q.includes('movimiento') || q.includes('entrada') || q.includes('salida') || q.includes('traslado')) {
                return 'En <a href="actualizar_inventario.php">Movimientos</a> puedes registrar entradas, salidas o traslados entre sedes. Para un traslado debes indicar la sede de destino.';
            }
            if (q.includes('stock') || q.includes('inventario') || q.includes('existencia')) {
                return 'Consulta existencias por sede en <a href="index.php">Gestión de inventario</a>. Registra cambios en <a href="actualizar_inventario.php">Movimientos</a>; el administrador puede editar stock actual y mínimo desde <a href="administracion.php">Administración</a>.';
            }
            if (q.includes('sede') || q.includes('ubicacion') || q.includes('estado')) {
                return 'Consulta sedes por estado en <a href="sedes_por_estado.php">Sedes</a>. Para registrarlas o editar sus datos, el administrador puede usar <a href="registro_sede.php">Registrar sede</a> y <a href="administracion.php">Administración</a>.';
            }
            if (q.includes('solicitud') || q.includes('pedir') || q.includes('solicitar')) {
                return 'En <a href="solicitudes.php">Solicitudes</a> elige un insumo disponible en otra sede, indica cantidad y motivo. Una vez aprobada, la transferencia actualiza las existencias.';
            }
            if (q.includes('insumo') || q.includes('categoria') || q.includes('unidad')) {
                return 'Puedes registrar insumos desde <a href="registro_insumo.php">Registrar insumo</a> con nombre, descripción, categoría, unidad y cantidad inicial. El administrador también puede agregarlos desde <a href="administracion.php">Administración</a>.';
            }
            if (q.includes('usuario') || q.includes('cuenta') || q.includes('rol') || q.includes('bloque') || q.includes('administrador')) {
                return 'El administrador puede asignar o retirar permisos, bloquear, desbloquear y eliminar cuentas en <a href="administracion.php#usuarios">Administrar usuarios</a>. Cada persona puede revisar sus datos en <a href="perfil.php">Perfil</a>.';
            }
            if (q.includes('reporte')) {
                return 'Los reportes de inventario, solicitudes, sedes y usuarios están disponibles para administradores en <a href="reportes.php">Reportes</a>.';
            }
            return `Puedo ayudarte con el inventario, los movimientos, las sedes, los insumos, las solicitudes o las cuentas de Acopio. También puedes revisar las preguntas frecuentes.`;
        }

        function escapeHtml(text) {
            return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
        }
    </script>
</body>
</html>