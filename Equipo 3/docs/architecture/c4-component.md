# C4 Level 3 - Diagrama de Componentes (Laravel App)

## Componentes del Contenedor Laravel

### Capa de Controladores
#### OrderController
- **Responsabilidad**: Gestión de pedidos
- **Métodos principales**:
  - `create()` - Crear nuevo pedido
  - `schedule()` - Programar pedido (US-004)
  - `track()` - Seguimiento de estado
  - `cancel()` - Cancelación de pedidos

#### PaymentController  
- **Responsabilidad**: Procesamiento de pagos (US-005)
- **Métodos principales**:
  - `processQR()` - Generar QR YAPE
  - `confirm()` - Confirmar pago
  - `receipt()` - Generar recibo digital

#### KitchenController
- **Responsabilidad**: Dashboard de cocina (US-007)
- **Métodos principales**:
  - `dashboard()` - Vista de pedidos pendientes
  - `updateStatus()` - Cambiar estado pedidos
  - `calculatePreparationTime()` - Tiempos estimados

### Capa de Modelos (Domain)
#### Order (Entidad Principal)
```php
- id: integer
- user_id: integer  
- scheduled_time: datetime
- status: enum(pending, preparing, ready, delivered)
- total_amount: decimal
- payment_status: enum(pending, paid, failed)
```

#### MenuItem
```php
- id: integer
- name: string
- price: decimal
- preparation_time: integer
- available: boolean
```

#### Payment
```php
- id: integer
- order_id: integer
- qr_code: string
- status: enum(pending, completed, failed)
- processed_at: datetime
```

### Capa de Servicios
#### SchedulingService
- Gestión de slots disponibles
- Validación de horarios
- Cálculo de tiempos de preparación

#### PaymentService  
- Integración con YAPE
- Generación de QR codes
- Validación de transacciones

#### NotificationService
- Envío de recordatorios
- Alertas de estado de pedidos

## Interacciones Principales
1. **Usuario** → OrderController → SchedulingService → Order Model
2. **Pago** → PaymentController → PaymentService → Sistema YAPE
3. **Cocina** → KitchenController → Order Model → Dashboard View