# Conecta Gestor — Cargue de Productos

**Plugin de WordPress** desarrollado por [MTechnology](https://mtechnology.com.co) para el proyecto **Conecta Región Caribe**.

Permite a los gestores de la universidad cargar productos y servicios a las vitrinas de vendedores Dokan sin necesidad de iniciar sesión por cada vendedor. Incluye además una API REST de consulta protegida por API Key.

---

## Características

- **Formulario frontend** accesible desde una URL pública (shortcode `[gestor_formulario]`)
- **Buscador de vitrinas** Dokan en tiempo real
- **Actualización de ubicación de tienda** con verificación en mapa (Leaflet + OpenStreetMap)
- **Carga de productos simples** (WooCommerce)
- **Carga de servicios reservables** (WooCommerce Bookings)
- **Drag & Drop de imágenes** directo a la Media Library
- **API REST de consulta** protegida por API Key (solo lectura)

---

## Requisitos

| Dependencia | Versión mínima |
|---|---|
| WordPress | 6.0+ |
| PHP | 8.0+ |
| WooCommerce | 7.0+ |
| Dokan Pro | Cualquier versión reciente |
| WooCommerce Bookings | Requerido para servicios reservables |

---

## Instalación

### Opción A — Desde WordPress Admin

1. Descarga el archivo `.zip` desde [Releases](../../releases)
2. Ve a **WordPress Admin → Plugins → Añadir nuevo → Subir plugin**
3. Selecciona el `.zip` descargado → **Instalar ahora → Activar**

### Opción B — Vía FTP / Administrador de archivos

1. Descomprime el `.zip`
2. Sube la carpeta `conecta-gestor/` a `/wp-content/plugins/`
3. Activa el plugin desde **WordPress Admin → Plugins**

---

## Configuración del Formulario

1. Crea una nueva página en WordPress
2. Agrega el shortcode en el contenido:
   ```
   [gestor_formulario]
   ```
3. Publica la página — esa URL es el formulario para los gestores

---

## Configuración de la API

1. Ve a **WordPress Admin → Ajustes → Conecta Gestor API**
2. Haz clic en **"Generar API Key"**
3. Copia y guarda la clave generada en un lugar seguro

---

## Endpoints de la API

**Base URL:** `https://tu-sitio.com/wp-json/conecta-gestor/v1`

**Autenticación:** Todas las peticiones deben incluir el header:
```
X-CG-API-Key: TU_CLAVE
```
O como parámetro de URL: `?api_key=TU_CLAVE`

---

### 1. Buscar vitrina por email

```http
GET /vitrina?email=vendedor@email.com
```

**Respuesta exitosa:**
```json
{
  "id": 42,
  "nombre": "Juan Pérez",
  "email": "vendedor@email.com",
  "vitrina": {
    "nombre": "Artesanías del Río",
    "url": "https://sitio.com/tienda/artesanias-del-rio/",
    "descripcion": "Artesanías típicas de la región Caribe",
    "telefono": "+57 300 123 4567",
    "direccion": {
      "calle": "Cra 10 #5-32",
      "ciudad": "San Gil",
      "estado": "Santander",
      "pais": "CO",
      "codigo_postal": "684011"
    },
    "coordenadas": {
      "lat": "6.556500",
      "lng": "-73.133200"
    }
  },
  "total_productos": 8,
  "activo": true,
  "registro": "2024-03-15 10:22:00"
}
```

---

### 2. Buscar vitrina por número de identificación

```http
GET /vitrina?identificacion=1003435020
```

> El número de identificación corresponde al **username** del usuario en WordPress.

**Respuesta:** Igual que el endpoint anterior.

---

### 3. Obtener vitrina por ID

```http
GET /vitrina/{id}
```

**Ejemplo:** `GET /vitrina/42`

**Respuesta:** Igual que los endpoints anteriores.

---

### 4. Obtener productos de una vitrina

```http
GET /vitrina/{id}/productos?per_page=20&page=1
```

**Parámetros opcionales:**

| Parámetro | Tipo | Default | Máximo | Descripción |
|---|---|---|---|---|
| `per_page` | integer | 20 | 50 | Productos por página |
| `page` | integer | 1 | — | Número de página |

**Respuesta exitosa:**
```json
{
  "vitrina_id": 42,
  "total": 8,
  "paginas": 1,
  "pagina": 1,
  "productos": [
    {
      "id": 105,
      "nombre": "Tour Canopy San Gil",
      "descripcion": "Experiencia de canopy de 3 horas",
      "tipo": "booking",
      "precio": "150000",
      "precio_oferta": "120000",
      "moneda": "COP",
      "imagen": "https://sitio.com/wp-content/uploads/tour-canopy.jpg",
      "categorias": ["Turismo & Aventura"],
      "etiquetas": ["tour", "aventura", "canopy"],
      "url": "https://sitio.com/producto/tour-canopy-san-gil/",
      "fecha_creacion": "2026-04-10 09:15:00"
    }
  ]
}
```

---

### Códigos de respuesta

| Código | Descripción |
|---|---|
| `200` | Éxito |
| `400` | Parámetros faltantes o inválidos |
| `401` | API Key inválida o ausente |
| `404` | Vitrina o recurso no encontrado |
| `500` | Error del servidor |

---

### Ejemplo de consumo (JavaScript)

```javascript
const API_BASE = 'https://desarrollo2.conectaregioncaribe.com.co/wp-json/conecta-gestor/v1';
const API_KEY  = 'tu_clave_aqui';

// Buscar vitrina por identificación
async function buscarVitrina(identificacion) {
  const res = await fetch(`${API_BASE}/vitrina?identificacion=${identificacion}`, {
    headers: { 'X-CG-API-Key': API_KEY }
  });
  if (!res.ok) throw new Error(`Error ${res.status}`);
  return await res.json();
}

// Obtener productos de una vitrina
async function obtenerProductos(vitrinaId, page = 1) {
  const res = await fetch(`${API_BASE}/vitrina/${vitrinaId}/productos?page=${page}`, {
    headers: { 'X-CG-API-Key': API_KEY }
  });
  if (!res.ok) throw new Error(`Error ${res.status}`);
  return await res.json();
}
```

---

## Seguridad

- La API es de **solo lectura** — ningún endpoint permite crear, modificar ni eliminar datos
- Autenticación con `hash_equals()` para prevenir ataques de timing
- La API Key se puede **revocar** en cualquier momento desde el admin
- Todos los inputs del formulario son sanitizados antes de procesarse
- Los endpoints AJAX usan **nonces** de WordPress para prevenir CSRF

---

## Estructura del plugin

```
conecta-gestor/
├── conecta-gestor.php              ← Archivo principal
├── README.md
├── assets/
│   ├── form.css                    ← Estilos del formulario
│   └── form.js                     ← Lógica AJAX, mapa, drag & drop
├── includes/
│   ├── class-ajax-handler.php      ← Endpoints AJAX del formulario
│   ├── class-product-uploader.php  ← Creación de productos y servicios
│   ├── class-rest-api.php          ← API REST de consulta
│   ├── class-shortcode.php         ← Registro del shortcode
│   └── class-vendor-manager.php    ← Gestión de vendedores Dokan
└── templates/
    └── form-page.php               ← Template HTML del formulario
```

---

## Changelog

### v1.1.1
- API: búsqueda por username (número de identificación) agregada como primera opción

### v1.1.0
- Nuevo módulo: API REST de consulta con autenticación por API Key
- Panel de administración para gestionar la API Key
- Endpoints: vitrina por email, identificación, ID y productos por vitrina

### v1.0.9
- Formulario: fix de tabs Producto/Servicio
- Formulario: fix del checkbox de ubicación

### v1.0.6
- Fix de carga de imágenes vía drag & drop
- Mejoras de compatibilidad con Dokan Pro

### v1.0.0
- Versión inicial

---

## Desarrollado por

**MTechnology** — Soluciones digitales para PYMES colombianas

---

## Licencia

Uso privado — Proyecto Conecta Región Caribe / UCOM 2026
