# C4 Level 1 - Diagrama de Contexto del Sistema

## Descripción
El sistema Cafetería UPDS es una plataforma digital que optimiza la experiencia de pedidos en la cafetería universitaria, conectando estudiantes, personal de cocina y administradores.

## Actores del Sistema

### Usuarios Primarios
- **Estudiantes**: Usuarios finales que realizan pedidos, programan recogida y procesan pagos
- **Personal de Cocina**: Empleados que gestionan preparación de pedidos y estados
- **Gerente de Cafetería**: Administrador que supervisa operaciones e inventario

### Sistemas Externos
- **Sistema de Pagos YAPE**: Procesamiento de pagos QR
- **Sistema de Notificaciones**: Envío de alertas y recordatorios
- **Base de Datos**: Validación de usuarios estudiantiles

## Contexto del Sistema

```
[Estudiante] ---> [Cafetería UPDS] 
                     |
                     v
[Personal Cocina] <---> [Base de Datos MySQL]
                     ^
                     |
[Gerente] <----------

[Sistema YAPE] <---> [Cafetería UPDS]
```

## Funcionalidades Principales
1. **Gestión de Pedidos**: Crear, programar y hacer seguimiento
2. **Procesamiento de Pagos**: QR seguro con confirmación inmediata
3. **Dashboard Operativo**: Control de cocina y estados de pedidos
4. **Gestión de Inventario**: Control de disponibilidad en tiempo real

## Beneficios del Sistema
- Reducción del 60% en tiempos de espera
- Optimización de preparación de pedidos
- Mejor experiencia de usuario estudiantil
- Control operativo mejorado para cafetería