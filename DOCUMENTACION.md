# Documentación del proyecto — Concursos con embeddings y búsqueda semántica

*Documento tipo bitácora: pensado para explicar el sistema de punta a punta — qué hace, cómo está armado, cómo lo corres en tu máquina y cómo saber si va bien. Lo escribí como si fuera para compañeros de ciclo (SENATI, Ing. de Software) o para el jurado, sin asustar con jerga innecesaria.*

---

## Tabla de contenidos

1. [¿Qué es este proyecto?](#1-qué-es-este-proyecto)
2. [Qué problema resuelve](#2-qué-problema-resuelve)
3. [Stack tecnológico](#3-stack-tecnológico)
4. [Requisitos para ejecutarlo](#4-requisitos-para-ejecutarlo)
5. [Instalación paso a paso](#5-instalación-paso-a-paso)
6. [Cómo ejecutar el proyecto](#6-cómo-ejecutar-el-proyecto)
7. [Cómo funciona todo (flujo completo)](#7-cómo-funciona-todo-flujo-completo)
8. [Base de datos](#8-base-de-datos)
9. [Generación de embeddings](#9-generación-de-embeddings)
10. [Búsqueda semántica](#10-búsqueda-semántica)
11. [Estructura de carpetas y archivos clave](#11-estructura-de-carpetas-y-archivos-clave)
12. [Comandos de consola (CLI)](#12-comandos-de-consola-cli)
13. [Configuración (`params` y `db`)](#13-configuración-params-y-db)
14. [Cómo comprobar que funciona](#14-cómo-comprobar-que-funciona)
15. [Problemas frecuentes](#15-problemas-frecuentes)
16. [Limitaciones honestas](#16-limitaciones-honestas)
17. [Nota sobre IA en el proyecto y en esta doc](#17-nota-sobre-ia-en-el-proyecto-y-en-esta-doc)

---

## 1. ¿Qué es este proyecto?

Es una **aplicación web en PHP** con el framework **Yii 2** que permite **gestionar concursos** (datos de contrato/proyecto: descripción, coordinador, resumen, etc.) y además:

- **Generar embeddings** (vectores numéricos que resumen el texto) usando **Hugging Face**, y guardarlos en MySQL en un campo binario (`embedding`).
- Hacer **búsqueda semántica**: escribes una frase, el sistema la convierte en vector con la **misma lógica** que al guardar, y **ordena** los registros por **similitud** con lo que ya está en la tabla.

La motivación práctica fue **no depender de Gemini** u otros servicios donde el costo por token puede crecer mucho; aquí el modelo es accesible vía **API gratuita / token** de Hugging Face (con sus límites, claro).

---

## 2. Qué problema resuelve

1. **Guardar** texto rico por concurso (varios campos).
2. **Tener una “huella numérica”** de ese texto (embedding) para comparar con otras cosas sin leer palabra por palabra.
3. **Buscar por significado** aproximado: la consulta no tiene que ser idéntica al título; el sistema rankea por parecido usando **similitud coseno** entre vectores.

No es Google: es un **ordenamiento por relevancia semántica** dentro de tu propia base.

---

## 3. Stack tecnológico

| Componente | Uso |
|------------|-----|
| **PHP 7.4+** | Backend |
| **Yii 2** | MVC, ActiveRecord, GridView, consola `yii` |
| **Composer** | Dependencias (`vendor/`) |
| **MySQL / MariaDB** | Persistencia; `embedding` tipo **BLOB** |
| **Bootstrap 5** | UI (vía `yiisoft/yii2-bootstrap5`) |
| **Extensión cURL de PHP** | Peticiones HTTP a Hugging Face |
| **Hugging Face Inference API** | Modelo de embeddings (tipo sentence-transformers / MiniLM) |

---

## 4. Requisitos para ejecutarlo

Antes de nada, en tu PC (típico entorno clase / práctica):

- **PHP** con extensiones: `pdo_mysql`, `curl`, `json`, `mbstring` (y las que pida Yii en `composer check-platform-reqs` si lo corres).
- **Composer** instalado globalmente ([getcomposer.org](https://getcomposer.org)).
- **MySQL o MariaDB** con una base creada y usuario con permiso de lectura/escritura.
- **Apache** (por ejemplo con **XAMPP**) o el servidor que uses; **o** Docker si vas por la opción del `docker-compose.yml` del repo.
- Cuenta en **Hugging Face** y un **token de acceso** ([configuración de tokens](https://huggingface.co/settings/tokens)) para llamar a la API.

---

## 5. Instalación paso a paso

### 5.1 Código y dependencias

1. Coloca el proyecto en una carpeta (ej. `C:\xampp\htdocs\embedding` o clona el repositorio donde trabajes).
2. Abre una terminal **en la raíz del proyecto** (donde está `composer.json`).
3. Ejecuta:
   ```bash
   composer install
   ```
   Eso crea/actualiza la carpeta `vendor/` con Yii2 y librerías.

### 5.2 Base de datos

1. Crea una base de datos en phpMyAdmin o consola MySQL, ej. `embedding_db`.
2. Necesitas la tabla `concurso` con al menos estos campos (ajusta nombres si ya tienes un dump):
   - `id_contrato` (PK, int)
   - `id_proyecto` (int, nullable)
   - `desc_cont` (varchar/text)
   - `nomb_coor` (text)
   - `resumen_ejecutivo` (text)
   - `embedding` (BLOB, nullable)

Si ya vienes de un dump de clase, importa ese SQL y listo.

### 5.3 Configurar la conexión

Edita **`config/db.php`**:

- `dsn`: host, nombre de base, charset (ej. `mysql:host=localhost;dbname=embedding_db;charset=utf8mb4`).
- `username` y `password` de MySQL.

### 5.4 Token de Hugging Face

Edita **`config/params.php`**:

- Pon tu token en **`huggingFaceApiToken`** (cadena que empieza típicamente por `hf_`).
- Opcional: modelo `huggingFaceModel`, router `huggingFaceInferenceRouter`, etc. (hay valores por defecto razonables).

**Seguridad:** no subas el token a un repositorio público; si se filtra, revócalo en Hugging Face y genera otro.

### 5.5 Permisos

Las carpetas **`runtime/`· y **`web/assets/`** deben poder escribirse en el servidor (en Windows con XAMPP suele funcionar; en Linux a veces `chmod`).

---

## 6. Cómo ejecutar el proyecto

### Opción A — XAMPP (muy común en prácticas)

1. Arranca **Apache** (y MySQL) desde el panel de XAMPP.
2. Asegúrate de que el proyecto esté bajo `htdocs` (ej. `htdocs\embedding`).
3. Abre el navegador en una URL como:
   - `http://localhost/embedding/web/index.php`
   - Si configuraste un virtual host, la URL será la que definiste.
4. Para el módulo de concursos (CRUD + tabla con búsqueda), la ruta típica en Yii basic es:
   - `http://localhost/embedding/web/index.php?r=concurso/index`  
   (Si activas URL amigables en `config/web.php`, puede ser solo `/concurso/index`.)

### Opción B — Docker (si usas el `docker-compose.yml`)

En la raíz del proyecto:

```bash
docker-compose up -d
```

El archivo de ejemplo mapea el puerto **8000** al contenedor. Prueba:

- `http://localhost:8000/web/index.php`  
  (La imagen oficial puede variar la ruta exacta; revisa la documentación de la imagen `yiisoftware/yii2-php` si no carga.)

### Consola Yii (comandos `embedding/*`)

Desde la **raíz del proyecto**, donde está el archivo **`yii`**:

```bash
cd C:\xampp\htdocs\embedding
php yii help embedding
```

En Windows con XAMPP, `php` puede ser `C:\xampp\php\php.exe` si no está en el PATH.

---

## 7. Cómo funciona todo (flujo completo)

### Vista de pájaro

1. **Usuario en el navegador** entra al listado de concursos (`ConcursoController::actionIndex`).
2. El modelo de búsqueda **`ConcursoSearch`** carga los filtros del formulario (GET).
3. Si **no** hay texto en el filtro semántico → se usa búsqueda **clásica** (filtros tipo `LIKE` por columnas).
4. Si **sí** hay texto en **Similitud** (`semantic_query`) → entra **`searchSemantic()`**:
   - Llama a **`HuggingFaceEmbedding::embedText()`**: POST a la API de Hugging Face (pipeline **feature-extraction**), recibe el vector, lo **normaliza** (L2).
   - **`vectorToBinary()`**: empaqueta floats con `pack('f*', ...)` → mismo formato que al guardar en `embedding`.
   - Para cada fila con `embedding` no vacío: **`cosineSimilarityBinary()`**: convierte blobs a arrays de floats (vía **`blobValue()`** si PDO devolvió stream) y calcula **similitud coseno**.
   - **Ordena** de mayor a menor similitud y devuelve un `ArrayDataProvider` para el GridView.

5. **Alta/edición de un concurso** desde formulario: **`Concurso::afterSave()`** detecta si corresponde refrescar embedding (alta con texto o cambio en descripción/coordinador/resumen), llama a la misma API y **`updateAttributes(['embedding' => $blob])`**.

Todo el “cerebro” de HF + binario + coseno está centralizado en **`components/HuggingFaceEmbedding.php`** para no duplicar lógica.

### Diagrama mental (texto)

```
[Texto: desc + coord + resumen] ──► HF API ──► vector ──► normalizar ──► pack(floats) ──► guardar en columna embedding (BLOB)

[Texto de búsqueda] ──► misma cadena HF ──► vector ──► pack ──► comparar (coseno) con cada embedding BLOB ──► ordenar filas
```

---

## 8. Base de datos

Resumen de la tabla **`concurso`**:

| Campo | Rol |
|--------|-----|
| `id_contrato` | Identificador principal |
| `id_proyecto` | Dato adicional |
| `desc_cont` | Descripción (límite de longitud validado en modelo) |
| `nomb_coor` | Coordinador |
| `resumen_ejecutivo` | Resumen largo |
| `embedding` | Binario del vector; ~384 dimensiones × 4 bytes ≈ **1,5 KB** con el modelo MiniLM típico |

El texto que alimenta el modelo se arma en **`Concurso::getTextForEmbedding()`**: se juntan los tres campos de texto que no estén vacíos.

---

## 9. Generación de embeddings

### Automática (web)

Al **guardar** en crear/actualizar, si aplica, **`afterSave`** pide el embedding a HF y actualiza la columna. Si HF falla, el registro igual puede haberse guardado en texto; revisa avisos y logs.

### Manual (consola)

Imprescindible si importaste filas por **SQL** sin pasar por el formulario:

```bash
php yii embedding/generate
php yii embedding/generate 7
```

---

## 10. Búsqueda semántica

- **En la web:** filtro de la columna **Similitud** en el listado; al enviar el formulario de filtros del GridView, se dispara la rama semántica.
- **Métrica:** similitud coseno entre vectores **normalizados** (en la práctica valores entre ~0 y 1 para contenido parecido).
- **Umbral de corte:** en la versión actual **no** se eliminan filas por debajo de un mínimo: se **listan todas** las que tienen embedding y se **ordenan**. Los colores en la UI son orientativos.

---

## 11. Estructura de carpetas y archivos clave

```
embedding/
├── commands/EmbeddingController.php  # CLI: generate, compare, similar, search, query
├── components/HuggingFaceEmbedding.php # API HF, blobValue, vectorToBinary, cosineSimilarityBinary
├── config/db.php, config/params.php, config/web.php, config/console.php
├── controllers/ConcursoController.php   # acciones web del CRUD
├── models/Concurso.php                  # datos, getTextForEmbedding, afterSave (embedding auto)
├── models/ConcursoSearch.php          # search() + searchSemantic()
├── views/concurso/                      # vistas CRUD + index (tabla y filtro similitud)
├── web/index.php                      # entrada aplicación web
├── yii                                # entrada aplicación consola
├── composer.json
├── docker-compose.yml                 # opcional: PHP+Apache en puerto 8000
└── DOCUMENTACION.md                  # este archivo
```

---

## 12. Comandos de consola (CLI)

| Comando | Descripción |
|---------|-------------|
| `php yii embedding/generate [id]` | Genera/regenera embeddings (todos o un `id_contrato`) |
| `php yii embedding/compare A B` | Coseno entre embeddings guardados de dos IDs |
| `php yii embedding/similar ID N` | Top N más parecidos al ID (solo BD) |
| `php yii embedding/search "texto" N` | Embede “texto” y rankea top N |
| `php yii embedding/query ID "texto"` | Similitud entre texto y el embedding del ID |

---

## 13. Configuración (`params` y `db`)

- **`config/db.php`**: solo base de datos.
- **`config/params.php`**: `huggingFaceApiToken` (obligatorio para HF), `huggingFaceModel`, `huggingFaceInferenceRouter`, `huggingFaceEmbeddingUrl` (opcional), `huggingFaceRequestDelayMs`, `semanticSearchPageSize`, etc.

---

## 14. Cómo comprobar que funciona

1. **composer install** sin errores críticos.
2. **Login/entrada** a la app y listado de concursos sin error 500.
3. En base de datos: tras guardar o `generate`, **`embedding`** no NULL y tamaño ~1,5 KB.
4. **Filtro Similitud** con una frase relacionada con algún resumen: deberías ver **valores numéricos** y un orden razonable.
5. **Logs:** `runtime/logs/` si algo cae en error PHP o excepción.

---

## 15. Problemas frecuentes

| Síntoma | Qué mirar |
|---------|-----------|
| Error HTTP 401 / “unauthorized” con HF | Token mal, expirado o sin permiso de Inference |
| Error 400 “sentences” u otro del pipeline | La URL debe ser **feature-extraction** (ya corregido en código; revisa `params` si sobreescribes URL) |
| `embedding` siempre NULL tras SQL import | Correr **`php yii embedding/generate`** |
| Similitudes todas raras | ¿Campos de texto vacíos? ¿Mismo modelo siempre? ¿Sin normalizar? (el código normaliza en PHP tras HF) |
| Página en blanco | Revisa `runtime/logs`, `display_errors`, versión de PHP |
| Class not found | **`composer install`**, autoload |

---

## 16. Limitaciones honestas

- Los **imports SQL masivos** no disparan `afterSave`: hay que generar embeddings aparte.
- Cada **búsqueda semántica** en web implica **al menos una llamada** a la API (latencia y posibles límites de cuota).
- El modelo base está **entrenado mucho en inglés**; en español suele andar, pero no garantiza perfección.
- Precisión numérica: **float 32 bits** en el BLOB.

---

## 17. Nota sobre IA en el proyecto y en esta doc

Parte del **código** y de esta **documentación** se elaboró con ayuda de herramientas de IA (estructura, revisiones, claridad). Las **decisiones** de diseño, las pruebas en tu entorno y la responsabilidad del informe siguen siendo tuyas como estudiante o equipo.

---

## Cierre

Si lees esto de principio a fin, ya tienes **qué es el sistema**, **cómo instalarlo**, **cómo ejecutarlo**, **cómo fluyen datos y embeddings**, **dónde tocar config** y **cómo validar** que la búsqueda semántica responde. Lo demás es práctica, capturas para el informe y una buena sustentación.

¡Éxitos!
