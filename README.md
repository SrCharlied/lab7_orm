# Lab 7 — ORM con Laravel + Eloquent

Modelado del dominio **Clínica IGSS** con Laravel 11, Eloquent y PostgreSQL 16, todo orquestado con Docker para ejecutar sin instalar PHP/Composer en el host.

---

## 1. Dominio modelado

11 tablas (10 modelos + tabla pivote sin modelo dedicado):

| # | Tabla                       | Modelo            | Notas                                                    |
|---|-----------------------------|-------------------|----------------------------------------------------------|
| 1 | `departments`               | `Department`      | Departamentos clínicos (Cardiología, Pediatría, …)      |
| 2 | `specialties`               | `Specialty`       | Subespecialidades médicas                                |
| 3 | `doctors`                   | `Doctor`          | Pertenecen a un `Department`                             |
| 4 | `doctor_specialty`          | (pivote)          | M:N entre `Doctor` y `Specialty`                         |
| 5 | `patients`                  | `Patient`         | Afiliados / pacientes                                    |
| 6 | `appointments`              | `Appointment`     | Citas (paciente + doctor)                                |
| 7 | `medical_records`           | `MedicalRecord`   | 1:1 con `Appointment` (sólo en citas `completed`)        |
| 8 | `diagnoses`                 | `Diagnosis`       | Diagnósticos ICD-10 por historia clínica                 |
| 9 | `prescriptions`             | `Prescription`    | 1:1 con `MedicalRecord`                                  |
|10 | `medications`               | `Medication`      | Catálogo de medicamentos                                 |
|11 | `prescription_medication`   | (pivote)          | M:N entre `Prescription` y `Medication` (con dosis)      |

### Relaciones implementadas (8 — la rúbrica exigía mínimo 5)

| # | Origen ↔ destino                            | Tipo                       | Definida en                |
|---|---------------------------------------------|----------------------------|----------------------------|
| 1 | `Department` ↔ `Doctor`                     | `hasMany` / `belongsTo`    | ambos modelos              |
| 2 | `Doctor` ↔ `Specialty`                      | `belongsToMany` (pivote)   | ambos modelos              |
| 3 | `Patient` ↔ `Appointment`                   | `hasMany` / `belongsTo`    | ambos modelos              |
| 4 | `Doctor` ↔ `Appointment`                    | `hasMany` / `belongsTo`    | ambos modelos              |
| 5 | `Appointment` ↔ `MedicalRecord`             | `hasOne` / `belongsTo`     | ambos modelos              |
| 6 | `MedicalRecord` ↔ `Diagnosis`               | `hasMany` / `belongsTo`    | ambos modelos              |
| 7 | `MedicalRecord` ↔ `Prescription`            | `hasOne` / `belongsTo`     | ambos modelos              |
| 8 | `Prescription` ↔ `Medication`               | `belongsToMany` (pivote)   | ambos modelos              |

---

## 2. Prerrequisitos

- **Docker Desktop** (Windows / Mac / Linux)
- **Docker Compose v2**

No requiere PHP, Composer ni PostgreSQL instalados en el host.

---

## 3. Cómo correrlo

```powershell
# 1. Construir la imagen PHP (sólo la primera vez, ~3–5 min)
docker compose build app

# 2. Levantar Postgres + contenedor de la app
docker compose up -d

# 3. Migrar y sembrar (~20 segundos en hardware modesto)
docker compose exec app php artisan migrate:fresh --seed --force

# 4. Ejecutar las 5 consultas de demostración
docker compose exec app php artisan queries:demo
```

> El contenedor `app` queda corriendo en *idle* (con `tail -f /dev/null`) para que `docker compose exec` siempre tenga un proceso al que conectarse. Para entrar interactivamente: `docker compose exec app bash`.

### Conectarte directo a Postgres

```powershell
docker compose exec db psql -U clinica -d clinica
# desde un cliente externo (DBeaver, pgAdmin, etc.):
#   host=localhost  port=5544  db=clinica  user=clinica  pass=clinica
```

### Parar todo

```powershell
docker compose down            # mantiene los datos en el volumen pgdata
docker compose down -v         # borra también los datos
```

---

## 4. Conteo de filas generadas

El seeder usa `Faker` con semilla fija `2026` para resultados reproducibles. Inserta **~23,400 filas** en total (la rúbrica pedía mínimo 10,000):

| Tabla                       | Filas aprox. |
|-----------------------------|--------------|
| `departments`               | 15           |
| `specialties`               | 30           |
| `doctors`                   | 200          |
| `doctor_specialty`          | ~400         |
| `patients`                  | 3,000        |
| `medications`               | 250          |
| `appointments`              | 4,000        |
| `medical_records`           | ~2,600       |
| `diagnoses`                 | ~5,300       |
| `prescriptions`             | ~2,150       |
| `prescription_medication`   | ~5,400       |
| **TOTAL**                   | **~23,400**  |

---

## 5. Consultas Eloquent (`php artisan queries:demo`)

| # | Qué demuestra                                                                                          |
|---|--------------------------------------------------------------------------------------------------------|
| 1 | `withCount` sobre `hasMany` con filtro + `orderByDesc` (top 10 médicos por citas completadas).         |
| 2 | `whereHas` con conteo (`>3` citas en `scheduled`) + `orderBy` ascendente por apellido.                 |
| 3 | **Eager loading anidado** (`with(['patient', 'doctor.department'])`) — justificación en el comentario. |
| 4 | `withCount` sobre `belongsToMany` (medicamentos más recetados).                                        |
| 5 | Varios `withCount` con alias + subquery con `DB::table()->avg()` (citas por departamento).             |

### Por qué eager loading en la Query 3

Sin `with()`, recorrer 5 citas e imprimir paciente, doctor y departamento dispararía **1 + 5×3 = 16 queries** (problema N+1 clásico). Con `with(['patient', 'doctor.department'])` Laravel hace **4 queries totales** (citas + `IN (...)` para pacientes, doctores y departamentos). Escalado a las 4,000 citas serían 12,001 vs 4 queries.

---

## 6. Estructura del proyecto

```
lab7_orm/
├── Dockerfile                 # PHP 8.3 CLI + extensiones pgsql/zip/intl/bcmath
├── docker-compose.yml         # servicios db (postgres:16) y app
├── .env                       # apunta a la BD del contenedor db:5432
├── app/
│   ├── Console/Commands/QueriesDemo.php
│   └── Models/                # 10 modelos Eloquent
├── database/
│   ├── migrations/            # 11 migraciones con up() y down()
│   └── seeders/DatabaseSeeder.php
└── README.md
```

---

## 7. Limpieza completa

```powershell
docker compose down -v
docker rmi lab7_orm-app
```
