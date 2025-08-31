# Reglas de Negocio del Dominio

## Contexto de Pedidos (Order Management)

### Reglas de Programación
**BR-001: Ventana de Programación**
- Un pedido solo puede programarse para recogida entre 30 minutos y 2 horas en adelante
- Razón: Permitir tiempo suficiente de preparación sin que la comida se enfríe

**BR-002: Modificación de Pedidos**  
- Las modificaciones al pedido están permitidas hasta 30 minutos antes del horario programado
- Después de este tiempo, solo se permite cancelación con penalización

**BR-003: Cancelación de Pedidos**
- Cancelación gratuita: hasta 30 minutos antes

### Reglas de Validación
**BR-004: Items Disponibles**
- Solo se pueden agregar al pedido items marcados como disponibles
- La disponibilidad se verifica al momento de confirmar el pedido

**BR-005: Horarios Operativos**
- Pedidos solo se pueden programar en horarios de operación: 7:00 AM - 6:00 PM
- No se aceptan pedidos para fines de semana

## Contexto de Cocina (kitchen Operations)

### Reglas de Preparación
**BR-006: Orden de Preparación**
- Los pedidos se preparan en orden de tiempo de entrega programado (FIFO por horario)
- Pedidos urgentes (menos de 15 minutos) tienen prioridad absoluta

**BR-007: Control de Capacidad**
- Máximo 8 pedidos simultáneos en preparación
- Si se alcanza el límite, se pausa la recepción automáticamente

**BR-008: Tiempos de Preparación**
- Cada item tiene un tiempo base de preparación
- El tiempo total del pedido es el máximo entre los items (preparación paralela)

### Reglas de Estado
**BR-009: Transición de Estados**
- Flujo obligatorio: `pending` → `preparing` → `ready` → `delivered`
- No se pueden saltar estados ni retroceder

**BR-010: Tiempo Máximo en Estados**
- Estado `ready`: máximo 30 minutos antes de marcar como `expired`
- Estado `preparing`: máximo 45 minutos antes de alerta de demora

## Contexto de Pagos (Payment Processing)

### Reglas de Pago
**BR-011: Confirmación Obligatoria**
- Todo pedido debe tener pago confirmado antes de envío a cocina
- Sin pago confirmado, el pedido permanece en estado `draft`

**BR-012: Validez del QR**
- El código QR para pago es válido por 10 minutos desde su generación
- Después de este tiempo, se debe generar un nuevo QR

**BR-013: Reembolsos**
- Reembolso automático si pedido no puede ser preparado por falta de inventario
- Reembolso del 80% para cancelaciones tardías

### Reglas de Recibo
**BR-014: Generación de Recibo**
- Recibo digital se genera automáticamente al confirmar el pago
- Incluye número único de pedido, items, horario y método de pago

**BR-015: Método de Pago**
- Solo se acepta pago QR a través de YAPE
- Futuro: expansión a otros métodos digitales

## Reglas Transversales

**BR-016: Notificaciones**
- Recordatorio automático 10 minutos antes del horario programado
- Notificación inmediata cuando pedido esté `ready`

**BR-017: Datos de Usuario**
- Solo estudiantes registrados pueden realizar pedidos
- Validación contra base de datos universitaria requerida