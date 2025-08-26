# Contextos Delimitados (Bounded Contexts)

## 1. Contexto de Pedidos (Order Management)

### Responsabilidades
- Creación y gestión de pedidos
- Programación de horarios de recogida
- Seguimiento de estados de pedidos
- Cancelación y modificación de pedidos

### Entidades Principales
- **Order**: Pedido principal con items y programación
- **OrderItem**: Items individuales del pedido
- **Schedule**: Gestión de horarios y slots disponibles

### Reglas de Negocio
- Pedidos solo se pueden programar hasta 2 horas en adelante
- Cancelaciones permitidas hasta 30 minutos antes
- Estado automático según flujo: pending → preparing → ready → delivered

### Límites del Contexto
- NO maneja pagos (delegado a Payment Context)
- NO maneja inventario (delegado a Kitchen Context)

---

## 2. Contexto de Cocina (Kitchen Operations)

### Responsabilidades  
- Dashboard de operaciones de cocina
- Gestión de estados de preparación
- Cálculo de tiempos de preparación
- Control de capacidad de producción

### Entidades Principales
- **KitchenQueue**: Cola de pedidos para preparación
- **PreparationTime**: Tiempos estimados por item
- **KitchenCapacity**: Control de carga de trabajo

### Reglas de Negocio
- Pedidos ordenados por tiempo de entrega programado
- Capacidad máxima de pedidos simultáneos
- Actualización automática de estados
- Pausar recepción si sobrecarga

### Límites del Contexto
- NO maneja creación de pedidos
- NO procesa pagos

---

## 3. Contexto de Pagos (Payment Processing)

### Responsabilidades
- Procesamiento de pagos QR
- Integración con sistemas externos (YAPE)
- Generación de recibos digitales
- Validación de transacciones

### Entidades Principales
- **Payment**: Transacción de pago
- **QRCode**: Código QR generado
- **Receipt**: Recibo digital

### Reglas de Negocio
- Pago debe confirmarse antes de enviar pedido a cocina
- QR válido por tiempo limitado
- Recibo automático tras confirmación

### Límites del Contexto
- NO maneja lógica de pedidos
- NO accede a datos de cocina directamente

## Mapa de Contextos

```
[Order Management] --orderId--> [Payment Processing]
        |                              |
        |                              |
        v                              v
[Kitchen Operations] <--paymentConfirmed-- [Payment Processing]
```