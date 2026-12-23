<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Mapa de actividad sísmica reciente y orientación para actuar ante un sismo en Venezuela.">
    <title>Mapa sísmico | Alerta Tierra</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@5.12.0/dist/maplibre-gl.css">
    <link rel="stylesheet" href="../../public/Style_mapa/mapa.css?v=20">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body>
    <?php include __DIR__ . '/../componentes_grupales/navbarmapa.php'; ?>

    <main class="container-fluid px-3 px-lg-4 py-4">
        <header class="page-heading mb-4" id="inicio">
            <div>
                <p class="eyebrow mb-1">PREVENCIÓN SÍSMICA · VENEZUELA</p>
                <h1 class="h2 mb-1">Mapa y preparación</h1>
                <p class="text-secondary mb-0">Consulta actividad reciente y ten a mano lo esencial para actuar.</p>
            </div>
                    <span class="live-pill"><span class="live-dot"></span> Datos sísmicos recientes</span>
        </header>

        <div class="dashboard-grid">
            <section class="panel map-panel" aria-labelledby="map-title">
                <div class="panel-heading">
                    <div>
                        <p class="eyebrow mb-1">ACTIVIDAD SÍSMICA</p>
                        <h2 id="map-title" class="h5 mb-0">Sismos recientes en Venezuela</h2>
                    </div>
                    <span class="map-window">Últimos 20 sismos en Venezuela</span>
                </div>
                <div class="map-layout">
                    <div class="map-canvas-wrap">
                        <div id="quake-map" role="region" aria-label="Mapa interactivo 3D de sismos recientes en Venezuela" tabindex="-1"></div>
                        <button id="terrain-toggle" class="terrain-toggle" type="button" aria-pressed="true">Vista 3D <span aria-hidden="true">↗</span></button>
                    </div>
                    <aside class="event-rail" aria-labelledby="events-title">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h3 id="events-title" class="h6 mb-0">Sismos recientes</h3>
                            <span id="event-count" class="count-badge">—</span>
                        </div>
                        <p id="map-status" class="small text-secondary mb-2" aria-live="polite">Conectando con el feed sísmico de USGS…</p>
                        <div id="event-list" class="event-list"></div>
                        <p class="source-note">Registros atribuidos a FUNVISIS, consultados mediante <a id="usgs-feed-link" href="https://sismosve.rafnixg.dev/api/sismos" target="_blank" rel="noopener noreferrer">la API de SismosVE</a>. Los reportes pueden demorarse o cambiar al ser revisados.</p>
                    </aside>
                </div>
            </section>

            <section class="panel essentials-panel" aria-labelledby="essentials-title">
                <p class="eyebrow mb-1">DURANTE UN SISMO</p>
                <h2 id="essentials-title" class="h5 mb-3">Protégete primero</h2>
                <ol class="action-list">
                    <li><span class="step-number">1</span><div><strong>Agáchate</strong><p>Evita caídas y aléjate de ventanas.</p></div></li>
                    <li><span class="step-number">2</span><div><strong>Cúbrete</strong><p>Busca una mesa resistente y protege cabeza y cuello.</p></div></li>
                    <li><span class="step-number">3</span><div><strong>Agárrate</strong><p>Mantente en tu sitio hasta que termine el movimiento.</p></div></li>
                </ol>
                <div class="emergency-box">
                    <span class="emergency-icon" aria-hidden="true">!</span>
                    <div><strong>Aléjate de edificios</strong><p class="mb-0">Al terminar, ve a un espacio abierto y prepárate para réplicas.</p></div>
                </div>
                <a class="text-link" href="https://www.funvisis.gob.ve/" target="_blank" rel="noopener noreferrer">Consultar reportes de sismos en FUNVISIS <span aria-hidden="true">↗</span></a>
            </section>

            <section class="panel prepare-panel" aria-labelledby="prepare-title">
                <div class="prepare-mark" aria-hidden="true">✳</div>
                <p class="eyebrow mb-1">UN PASO A LA VEZ</p>
                <h2 id="prepare-title" class="h5 mb-2">Tu mochila, lista</h2>
                <p class="text-secondary small">Una preparación sencilla puede ayudar a toda la familia.</p>
                <ul class="kit-list">
                    <li><span aria-hidden="true">✓</span> Agua y alimentos no perecederos</li>
                    <li><span aria-hidden="true">✓</span> Linterna, radio y pilas</li>
                    <li><span aria-hidden="true">✓</span> Botiquín y medicamentos</li>
                    <li><span aria-hidden="true">✓</span> Documentos y contactos importantes</li>
                </ul>
                <div class="family-note">Acuerda un punto de encuentro y un contacto fuera de tu zona.</div>
            </section>
        </div>

        <section class="panel interactive-panel mt-3" aria-labelledby="interactive-title">
            <div class="interactive-heading">
                <div>
                    <p class="eyebrow mb-1">APRENDE PARTICIPANDO</p>
                    <h2 id="interactive-title" class="h5 mb-1">¿Qué quieres hacer?</h2>
                    <p class="text-secondary small mb-0">Elige una actividad breve para explorar y prepararte.</p>
                </div>
                <span class="interactive-badge"><span aria-hidden="true">✳</span> Tú eliges</span>
            </div>

            <div class="activity-tabs" role="tablist" aria-label="Actividades interactivas">
                <button class="activity-tab is-active" id="tab-explorar" type="button" role="tab" aria-selected="true" aria-controls="panel-explorar" tabindex="0" data-activity="explorar">
                    <span class="activity-icon" aria-hidden="true">⌖</span><span><strong>Explorar</strong><small>Descubre los sismos</small></span>
                </button>
                <button class="activity-tab" id="tab-reto" type="button" role="tab" aria-selected="false" aria-controls="panel-reto" tabindex="-1" data-activity="reto">
                    <span class="activity-icon" aria-hidden="true">?</span><span><strong>Ponerme a prueba</strong><small>Resuelve una situación</small></span>
                </button>
                <button class="activity-tab" id="tab-mochila" type="button" role="tab" aria-selected="false" aria-controls="panel-mochila" tabindex="-1" data-activity="mochila">
                    <span class="activity-icon" aria-hidden="true">✓</span><span><strong>Prepararme</strong><small>Revisa tu mochila</small></span>
                </button>
            </div>

            <div class="activity-content" id="panel-explorar" role="tabpanel" aria-labelledby="tab-explorar" data-panel="explorar">
                <div class="activity-copy"><span class="activity-kicker">RECORRIDO POR EL MAPA</span><h3>Encuentra un sismo y conoce sus detalles</h3><p>Selecciona un punto del mapa o un evento de la lista para ver dónde ocurrió. Fíjate en su magnitud, ubicación y fecha.</p></div>
                <button class="activity-action" type="button" data-go-map>Ir al mapa <span aria-hidden="true">↑</span></button>
            </div>

            <div class="activity-content" id="panel-reto" role="tabpanel" aria-labelledby="tab-reto" data-panel="reto" hidden>
                <div class="quiz-topline"><span class="activity-kicker">RETO DE PREPARACIÓN</span><span id="quiz-progress" class="quiz-progress">Situación 1 de 3</span></div>
                <div class="quiz-area">
                    <h3 id="quiz-question" class="quiz-question">Empieza a temblar mientras estás en casa. ¿Qué haces primero?</h3>
                    <div id="quiz-options" class="quiz-options"></div>
                    <p id="quiz-feedback" class="quiz-feedback" aria-live="polite"></p>
                    <button id="quiz-next" class="activity-action" type="button" hidden>Continuar <span aria-hidden="true">→</span></button>
                </div>
            </div>

            <div class="activity-content" id="panel-mochila" role="tabpanel" aria-labelledby="tab-mochila" data-panel="mochila" hidden>
                <div class="activity-copy"><span class="activity-kicker">LISTA PERSONAL</span><h3>Prepara tu mochila de emergencia</h3><p>Marca lo que ya tienes. Tu avance se guarda en este dispositivo.</p></div>
                <div class="kit-progress-wrap"><div class="kit-progress-label"><span id="kit-progress-text">0 de 6 artículos listos</span><span id="kit-progress-percent">0%</span></div><div class="kit-progress-track" role="progressbar" aria-label="Avance de la mochila de emergencia" aria-valuemin="0" aria-valuemax="6" aria-valuenow="0"><span id="kit-progress-bar"></span></div></div>
                <div class="interactive-kit-list">
                    <label><input type="checkbox" data-kit-item="agua"><span><strong>Agua y alimentos</strong><small>Agua potable y comida no perecedera.</small></span></label>
                    <label><input type="checkbox" data-kit-item="botiquin"><span><strong>Botiquín y medicinas</strong><small>Tratamientos personales y artículos básicos.</small></span></label>
                    <label><input type="checkbox" data-kit-item="linterna"><span><strong>Linterna y radio</strong><small>Incluye pilas de repuesto.</small></span></label>
                    <label><input type="checkbox" data-kit-item="documentos"><span><strong>Documentos y contactos</strong><small>Copias protegidas y teléfonos importantes.</small></span></label>
                    <label><input type="checkbox" data-kit-item="higiene"><span><strong>Higiene personal</strong><small>Toallitas, mascarillas y artículos esenciales.</small></span></label>
                    <label><input type="checkbox" data-kit-item="efectivo"><span><strong>Dinero en efectivo y llaves</strong><small>Guarda una pequeña cantidad y un duplicado.</small></span></label>
                </div>
                <p id="kit-complete-message" class="kit-complete-message" hidden>¡Buen avance! Revisa periódicamente las fechas de vencimiento y adapta la mochila a tu familia.</p>
            </div>
        </section>

        <section class="panel emergency-contacts mt-3" aria-labelledby="emergency-contacts-title">
            <div class="contacts-heading">
                <div>
                    <p class="eyebrow mb-1">AYUDA Y ATENCIÓN</p>
                    <h2 id="emergency-contacts-title" class="h5 mb-1">Teléfonos de emergencia</h2>
                    <p class="text-secondary small mb-0">Líneas nacionales y contactos regionales de Protección Civil y Bomberos.</p>
                </div>
                <span class="contacts-note">Toca un número para llamar</span>
            </div>

            <div class="emergency-block national-block">
                <div class="block-title"><span class="block-number">01</span><div><h3>Líneas nacionales</h3><p>Para emergencias en todo el país</p></div></div>
                <div class="national-contact-grid">
                    <article class="national-contact">
                        <span class="national-phone-mark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M7.2 3.5 12 3c.8-.1 1.5.4 1.7 1.2l1.1 4.7c.2.7-.1 1.4-.7 1.8l-2.5 1.8a19.3 19.3 0 0 0 7 7l1.8-2.5c.4-.6 1.1-.9 1.8-.7l4.7 1.1c.8.2 1.3.9 1.2 1.7l-.5 4.8a2 2 0 0 1-2 1.8C14 27.7 4.3 18 4.5 5.5a2 2 0 0 1 2.7-2Z"/></svg></span>
                        <div><h4>Emergencias a nivel nacional</h4><a class="national-number" href="tel:911">911</a></div>
                    </article>
                    <article class="national-contact">
                        <img class="agency-logo pc-logo" src="https://www.mpprijp.gob.ve/storage/paginas/logos/img_68dd8d6929e1b6.18733103.png" onerror="this.onerror=null;this.src='../../public/Style_mapa/assets/proteccion-civil.png'" alt="Logo institucional de Protección Civil" loading="lazy">
                        <div><h4>Protección Civil Nacional</h4><a class="national-number national-number-small" href="tel:08007248451">0800-PCIVIL-1</a><p class="national-alias">0800-724-8451</p></div>
                    </article>
                </div>
            </div>

            <div class="emergency-block regional-block">
                <div class="block-title"><span class="block-number">02</span><div><h3>Contactos por servicio y región</h3><p>Distrito Capital, Miranda, La Guaira y Carabobo</p></div></div>
                <div class="regional-service-grid">
                    <article class="regional-service">
                        <header class="service-heading">
                            <img class="agency-logo pc-logo" src="https://www.mpprijp.gob.ve/storage/paginas/logos/img_68dd8d6929e1b6.18733103.png" onerror="this.onerror=null;this.src='../../public/Style_mapa/assets/proteccion-civil.png'" alt="Logo institucional de Protección Civil" loading="lazy">
                            <div><h4>Protección Civil</h4><p>Contactos regionales</p></div>
                        </header>
                        <div class="region-list">
                            <div class="region-entry"><h5>Distrito Capital</h5><p><a href="tel:02125751829">0212-575-1829</a><a href="tel:02125753332">0212-575-3332</a><a href="tel:02125751823">0212-575-1823</a><a href="tel:02123774019">0212-377-4019</a></p></div>
                            <div class="region-entry"><h5>Miranda</h5><p><a href="tel:02123836336">0212-383-6336</a><a href="tel:02123836152">0212-383-6152</a></p></div>
                            <div class="region-entry"><h5>La Guaira</h5><p><a href="tel:04242075335">0424-207-5335</a></p></div>
                            <div class="region-entry"><h5>Carabobo</h5><p><a href="tel:02418593969">0241-859-3969</a><a href="tel:02418592171">0241-859-2171</a><a href="tel:02418593801">0241-859-3801</a></p></div>
                            <div class="region-entry"><h5>Valencia</h5><p><a href="tel:04128274252">0412-827-4252</a></p></div>
                        </div>
                    </article>

                    <article class="regional-service">
                        <header class="service-heading">
                            <img class="agency-logo fire-logo" src="../../public/Style_mapa/assets/bomberos-insignia.png" alt="Emblema de Bomberos recortado del aviso que compartiste" loading="lazy">
                            <div><h4>Bomberos</h4><p>Contactos regionales</p></div>
                        </header>
                        <div class="region-list">
                            <div class="region-entry"><h5>Distrito Capital</h5><p><a href="tel:02125420243">0212-542-0243</a><a href="tel:02125415033">0212-541-5033</a><a href="tel:02125454545">0212-545-4545</a></p></div>
                            <div class="region-entry"><h5>Miranda</h5><p><a href="tel:02123225265">0212-322-5265</a><a href="tel:04166623848">0416-662-3848</a></p></div>
                            <div class="region-entry"><h5>La Guaira</h5><p><a href="tel:02123317465">0212-331-7465</a><a href="tel:04265164423">0426-516-4423</a></p></div>
                            <div class="region-entry"><h5>Valencia</h5><p><a href="tel:04144333952">0414-433-3952</a></p></div>
                        </div>
                        <details class="station-details">
                            <summary>Otros teléfonos locales de Bomberos</summary>
                            <div class="station-grid">
                                <p><strong>Antímano</strong><a href="tel:02124722054">0212-472-2054</a></p>
                                <p><strong>Catia la Mar</strong><a href="tel:02123519966">0212-351-9966</a></p>
                                <p><strong>Chacao</strong><a href="tel:02122653261">0212-265-3261</a></p>
                                <p><strong>Bomberos del Este · Cafetal</strong><a href="tel:02129874334">0212-987-4334</a><a href="tel:02129855060">0212-985-5060</a></p>
                                <p><strong>Sucre</strong><a href="tel:02129853640">0212-985-3640</a></p>
                                <p><strong>El Cafetal</strong><a href="tel:02129853640">0212-985-3640</a><a href="tel:02129852977">0212-985-2977</a></p>
                                <p><strong>El Paraíso</strong><a href="tel:02124810961">0212-481-0961</a></p>
                                <p><strong>El Valle</strong><a href="tel:02126720175">0212-672-0175</a><a href="tel:02126720636">0212-672-0636</a></p>
                                <p><strong>La Guaira</strong><a href="tel:02123327620">0212-332-7620</a><a href="tel:02123310445">0212-331-0445</a></p>
                                <p><strong>La Trinidad</strong><a href="tel:02129434361">0212-943-4361</a></p>
                                <p><strong>La Urbina</strong><a href="tel:02122416641">0212-241-6641</a></p>
                                <p><strong>Bomberos Metropolitanos</strong><a href="tel:02125454545">0212-545-4545</a></p>
                                <p><strong>Miranda</strong><a href="tel:02122356967">0212-235-6967</a></p>
                                <p><strong>Plaza Venezuela</strong><a href="tel:02127930039">0212-793-0039</a><a href="tel:02127936457">0212-793-6457</a></p>
                                <p><strong>San Bernardino</strong><a href="tel:02125779209">0212-577-9209</a></p>
                            </div>
                        </details>
                    </article>
                </div>
            </div>
        </section>
        <footer class="page-footer">La información del mapa es orientativa y no sustituye las indicaciones de las autoridades.</footer>
    </main>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>

    <aside class="companion-widget" aria-label="Paco, compañero de prevención">
        <div id="tito-bubble" class="companion-bubble" role="status">
            <button id="tito-close" class="companion-close" type="button" aria-label="Ocultar mensaje de Paco">×</button>
            <strong>Paco te acompaña</strong>
            <p id="tito-message" aria-live="polite">¡Hola! Explora el mapa o hagamos el reto de preparación.</p>
        </div>
        <button id="tito-toggle" class="companion-character is-idle" type="button" aria-label="Hablar con Paco. Arrástrame para moverme" aria-expanded="true" aria-controls="tito-bubble"></button>
    </aside>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/maplibre-gl@5.12.0/dist/maplibre-gl.js"></script>
    <script src="../../public/Style_mapa/mapa.js?v=13"></script>
</body>
</html>
