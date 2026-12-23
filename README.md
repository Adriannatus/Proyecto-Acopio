# Proyecto Topo - Sistema de Acopio, Mapa Sísmico y Simulacro Interactivo

📍 Proyecto desarrollado para la gestión de acopio de insumos, visualización de actividad sísmica en Venezuela y formación ciudadana ante emergencias.

---

## 📋 Descripción

Este proyecto es una aplicación web desarrollada en **PHP** con frontend en **HTML, CSS y JavaScript**, utilizando **Bootstrap** y **MapLibre GL**. Está compuesto por tres módulos principales:

| Módulo | Descripción |
|--------|-------------|
| **Acopio** | Gestión de inventario de insumos por sedes, registro de usuarios, solicitudes entre sedes y control de existencias. |
| **Mapa** | Mapa interactivo de sismos recientes en Venezuela con datos de FUNVISIS, guía de preparación y teléfonos de emergencia. |
| **Ludo** | Simulacro interactivo para aprender a responder ante un sismo (movimiento, búsqueda de suministros y rescate). |

El punto de entrada (`index.php`) redirige automáticamente al módulo de **Mapa**.

---

## 🙏 Agradecimientos

Queremos expresar nuestro más profundo agradecimiento a las personas del **Instituto Universitario Jesus Obrero** por su apoyo, orientación y confianza durante el desarrollo de este proyecto.

- A los **docentes y autoridades académicas** por su disposición, enseñanza y retroalimentación constante.
- A los **compañeros y compañeras** por su colaboración, ideas y trabajo en equipo.
- Al **instituto** por brindarnos el espacio y los recursos necesarios para llevar a cabo esta iniciativa.

Gracias por impulsar proyectos que contribuyen a la seguridad, la prevención y el bienestar de la comunidad.

---

## 🛠️ Requisitos previos

Para ejecutar este proyecto en tu computadora necesitas:

1. Un sistema operativo **Windows** (recomendado: Windows 7, 8, 10 o 11).
2. **XAMPP** (Apache + PHP + MySQL).
3. Un navegador web moderno (Chrome, Firefox, Edge, etc.).
4. Conexión a internet (para cargar Bootstrap, MapLibre y la API de sismos).

> ⚠️ **Nota:** Este proyecto utiliza archivos **JSON** como base de datos ligera, por lo que **no es necesario crear una base de datos MySQL** para ponerlo en marcha.

---

## 📥 Paso a paso: Cómo instalar XAMPP y ver el proyecto

Sigue estos pasos para instalar XAMPP y ejecutar el proyecto correctamente:

### Paso 1: Descargar XAMPP

1. Abre tu navegador y ve al sitio oficial: [https://www.apachefriends.org](https://www.apachefriends.org)
2. Haz clic en el botón de descarga para **Windows**.
3. Elige la versión que incluya **PHP 8.x** (recomendada).
4. Guarda el instalador en tu computadora.

### Paso 2: Instalar XAMPP

1. Ejecuta el archivo descargado (por ejemplo: `xampp-windows-x64-8.2.x-0-VS16-installer.exe`).
2. Si aparece una advertencia de Windows Defender, haz clic en **"Más información"** → **"Ejecutar de todos modos"**.
3. En el asistente de instalación, haz clic en **Next**.
4. Selecciona los componentes a instalar. Asegúrate de marcar al menos:
   - **Apache**
   - **PHP**
   - **phpMyAdmin** (opcional)
5. Haz clic en **Next**.
6. Elige la carpeta de instalación. Por defecto es `C:\xampp`. Puedes dejarla así o cambiarla.
7. Haz clic en **Next** y luego en **Install**. Espera a que termine la instalación.
8. Al finalizar, marca la opción **"Do you want to start the Control Panel now?"** y haz clic en **Finish**.

### Paso 3: Iniciar Apache

1. Abre el **XAMPP Control Panel** (desde el menú Inicio o el acceso directo en el escritorio).
2. Busca el módulo **Apache** y haz clic en el botón **Start**.
3. Espera a que el nombre de Apache se ponga en color **verde** (esto indica que está funcionando).
4. Si el puerto 80 está ocupado por otro programa (como Skype o IIS), puedes cambiarlo en la configuración de Apache o detener el otro servicio.

### Paso 4: Copiar el proyecto a la carpeta htdocs

1. Abre el Explorador de archivos de Windows.
2. Ve a la carpeta donde instalaste XAMPP, por defecto: `C:\xampp\htdocs\`
3. Dentro de `htdocs`, crea una carpeta para el proyecto (por ejemplo: `ProjectoTopo`) o copia todo el contenido del repositorio allí.
4. La estructura final debería verse así:

```
C:\xampp\htdocs\ProjectoTopo\
├── index.php
├── controller/
├── data/
├── models/
├── public/
└── views/
```

### Paso 5: Ver el proyecto en el navegador

1. Asegúrate de que **Apache** esté encendido en el XAMPP Control Panel.
2. Abre tu navegador web.
3. Escribe en la barra de direcciones:

   ```
   http://localhost/ProjectoTopo/
   ```

4. Presiona **Enter**.
5. Deberías ver la página principal del proyecto (módulo de Mapa sísmico).

> 💡 Si cambiaste el nombre de la carpeta, ajusta la URL. Ejemplo: si la carpeta se llama `proyecto`, la URL será `http://localhost/proyecto/`.
