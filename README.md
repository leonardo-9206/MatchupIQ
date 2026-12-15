# MatchupIQ

> **Statistical Props Analysis, Multi-Bookmaker Odds Comparison & Tactical Heatmaps Platform for NFL and Liga MX**  
> Proyecto desarrollado para la materia de **Programación de Sistemas Web** (5° Semestre - ISC 5-A)  
> **Universidad Autónoma de Aguascalientes — Centro de Ciencias Básicas**  
> **Profesor:** Frank Elgar Delgado Araiza

---

## Enlaces de Despliegue

| Servicio | Plataforma | URL |
| :--- | :--- | :--- |
| **Frontend SPA** | Vercel | https://matchupiq-isc.vercel.app |
| **Backend REST API** | Render (Docker PHP 8.2 + Apache) | https://matchupiq-api.onrender.com |
| **Base de Datos** | TiDB Cloud Serverless (MySQL 8 compatible) | Gestionada en la nube (SSL/TLS) |

---

## Descripción del Proyecto

**MatchupIQ** es una plataforma web cliente-servidor desacoplada para analizar estadísticas de rendimiento individual (*player props*), comparar cuotas reales entre casas de apuestas de Estados Unidos (DraftKings, FanDuel, BetMGM, Caesars) y visualizar **analítica táctica interactiva de la NFL**.

### Módulos Principales
1. **Motor de Value Edge (+EV):** calcula la ventaja estadística esperada comparando promedios reales (actualizados desde ESPN) y ranking defensivo rival contra la probabilidad implícita de las cuotas del mercado.
2. **Analítica Táctica NFL:** visualización SVG interactiva de mapas de calor por zonas (`player_heatmaps`), árbol de rutas (`player_routes`) y desglose *Man vs Zone* (`coverage_splits`) con proyección táctica de ventaja.
3. **Bet Tracker Personal (CRUD + Aislamiento de Propiedad):** registro, edición parcial de estado y notas, eliminación y cálculo automático de ganancia neta, *Win Rate* y ROI por usuario autenticado.
4. **Panel Administrativo (RBAC):** CRUD completo de Equipos y Jugadores, telemetría de base de datos en tiempo real (`ping_ms` y conteos) y disparadores de sincronización bajo demanda con The Odds API y ESPN.

---

## Arquitectura y Stack Tecnológico

* **Frontend:** React 18 + Vite 5 + Tailwind CSS (Dark Mode), componentes modulares (`MetricCard`, `BetCard`, tarjetas de `StatsDrawer`, filas de catálogo y tablas administrativas) y visualización SVG interactiva.
* **Backend:** API RESTful en PHP 8.2+ con arquitectura en capas desacoplada:
  * **Models (`backend/models/`):** 9 DTOs `readonly` puros de dominio (sin PDO).
  * **Repositories (`backend/repositories/`):** 10 interfaces + 10 repositorios PDO con inyección de dependencias y sentencias preparadas.
  * **Services (`backend/services/`):** `EdgeCalculatorService`, `CoverageService`, `HeatmapEngine`, `BetTrackerService`, `PropEnrichmentService`, `OddsApiService` y `EspnApiService`.
  * **Controllers (`backend/controllers/`):** 5 controladores delgados sin SQL (`AuthController`, `PropsController`, `TrackerController`, `TacticsController`, `AdminController`).
  * **Middlewares (`backend/middlewares/`):** `CorsMiddleware` (allowlist estricta), `AuthMiddleware` (sesiones HttpOnly + `SameSite=None`/`Secure` en HTTPS) y `Validator`.
* **Base de Datos:** MySQL 8 / TiDB Cloud en **3NF (14 tablas)**: `roles`, `users`, `sports`, `teams`, `players`, `games`, `bookmakers`, `props`, `bet_tracker`, `player_heatmaps`, `coverage_splits`, `player_routes`, `player_game_logs` y `odds_cache`.
* **CI/CD:** GitHub Actions (`.github/workflows/ci.yml`) ejecutando PHPUnit con cobertura ≥ 90% (PCOV), pruebas de integración HTTP sobre MySQL 8, Vitest con cobertura ≥ 90% (V8), build de producción de Vite y pruebas E2E con Playwright Chromium.

### Documentación y Diagramas Oficiales
* [Documento Final del Proyecto (PDF)](Docs/Documento%20Final%20MatchupIQ.pdf)
* [Diagrama Entidad-Relación (14 tablas 3NF)](Docs/Diagrama%20Entidad%20Relacion.png)
* [Diagrama de Arquitectura de Capas](Docs/Diagrama%20de%20Arquitectura%20de%20Capas.png)
* [Diagrama de Casos de Uso](Docs/Diagrama%20de%20Casos%20de%20Uso.png)

---

## Instalación y Ejecución Local

### Requisitos
* PHP 8.2+ con extensiones `pdo`, `pdo_mysql`, `pdo_sqlite`, `curl`, `mbstring`, `xml`
* Composer 2 (para PHPUnit)
* MySQL 8.0+ (o conexión a TiDB Cloud)
* Node.js 20+ y npm

### 1. Base de Datos
```bash
mysql -u root -p < backend/database/schema.sql
mysql -u root -p matchupiq_db < backend/database/seed.sql
```

### 2. Variables de Entorno

Crea `backend/.env` a partir de estos parámetros:
```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=matchupiq_db
DB_USER=root
DB_PASS=tu_password
DB_CHARSET=utf8mb4
DB_SSL=false
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
ODDS_API_KEY=tu_api_key
ODDS_AUTO_FETCH=false
```

En `frontend/.env.local` (opcional, por defecto apunta a `http://localhost:8000`):
```env
VITE_BACKEND_URL=http://localhost:8000
```

### 3. Levantar Backend y Frontend
```bash
# Terminal 1 — Backend PHP
php -S 127.0.0.1:8000 -t backend

# Terminal 2 — Frontend React + Vite
cd frontend
npm ci
npm run dev
```

Abrir `http://localhost:5173` en el navegador.

---

## Pruebas Automatizadas y Reportes de Cobertura (≥ 90%)

### Frontend — Vitest + V8 Coverage
```bash
cd frontend
npm run test:coverage
```
* **Resultado verificado:** `17/17` archivos, `103/103` pruebas en verde.
* **Cobertura medida:** `98.99%` Statements · `98.99%` Lines · `93.04%` Functions · `86.82%` Branches (reportes HTML/JSON/text en `frontend/coverage/`).

### Frontend — Playwright E2E
```bash
cd frontend
npm run test:e2e
```
* **Resultado verificado:** `12/12` pruebas E2E en verde (`workers: 2`) cubriendo Dashboard/Filtros/StatsDrawer, Auth + Bet Tracker CRUD, Panel Admin RBAC/Catálogos y Modal Táctico NFL.

### Backend — PHPUnit + Cobertura
```bash
cd backend
composer install
composer run test:coverage
php tests/check_coverage.php coverage/clover.xml 90
```
* **Resultado verificado:** `20/20` pruebas (`315` assertions), **`93.52%` de cobertura de líneas** (`2613/2794` líneas en CI con PCOV; `82.11%` métodos) sobre `models/`, `repositories/`, `services/`, `middlewares/` y `controllers/`.

### Backend — Suite de Integración HTTP (contra MySQL + API local)
```bash
php backend/tests/run_tests.php http://127.0.0.1:8000
```
* **Resultado verificado:** `98/98` pruebas de integración HTTP en verde contra MySQL 8 en GitHub Actions.

---

## Integrantes del Equipo

* **Erich Leonardo Castruita Rodríguez** (ID: 340804) — *Lead Developer & Backend Architect*
* **Rodrigo Vázquez Zúñiga** (ID: 549632) — *Database & External API Integration Architect*
* **Carlos Antonio Villaseñor García** (ID: 441641) — *Lead Frontend & UI/UX Architect*
* **Diego Joao Sánchez López** (ID: 341105) — *Data Modeling & NFL Analytics Engine Architect*
* **Joshua Alejandro Bravo González** (ID: 549795) — *Data Visualization & Interactive Heatmaps Engineer*
