# C4 Level 2 - Diagrama de Contenedores

## Arquitectura de Alto Nivel

### Contenedores del Sistema

#### 1. Aplicación Web (Laravel)
- **Tecnología**: PHP Laravel Framework
- **Puerto**: 8000
- **Responsabilidades**:
  - Lógica de negocio principal
  - Controladores MVC
  - Middleware de autenticación
  - API REST endpoints

#### 2. Base de Datos (MySQL)
- **Tecnología**: MySQL 8.0
- **Puerto**: 3306
- **Responsabilidades**:
  - Almacenamiento de datos persistente
  - Gestión de usuarios, pedidos, menú
  - Transacciones de pagos

#### 3. Frontend Web (Blade + Tailwind)
- **Tecnología**: Blade Templates, Tailwind CSS, JavaScript
- **Responsabilidades**:
  - Interfaz de usuario responsive
  - Formularios de pedidos
  - Dashboard de cocina
  - Procesamiento de pagos QR

#### 4. Sistema de Archivos Local
- **Tecnología**: Laragon Storage
- **Responsabilidades**:
  - Imágenes de menú
  - Logs de sistema
  - Archivos temporales

## Flujo de Datos

```
[Usuario Web] --HTTPS--> [Laravel App] --TCP--> [MySQL DB]
                            |
                            v
[Sistema YAPE] <--API REST-- [Payment Controller]
```

## Configuración de Desarrollo
- **Entorno**: Laragon (Windows)
- **Servidor Web**: Apache
- **PHP**: 8.1+
- **Gestión Dependencias**: Composer

## APIs Implementadas
- `/api/orders` - Gestión de pedidos
- `/api/payments` - Procesamiento de pagos
- `/api/menu` - Consulta de menú
- `/api/kitchen` - Dashboard de cocina