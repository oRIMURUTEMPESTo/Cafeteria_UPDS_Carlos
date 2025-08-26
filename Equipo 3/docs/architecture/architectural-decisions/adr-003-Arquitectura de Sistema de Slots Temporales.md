# ADR-003: Arquitectura de Sistema de Slots Temporales

## Status
**ACEPTADO** - 22 de Agosto, 2025

## Context
Para implementar US-004 (Programar Pedido), necesitamos un sistema que gestione slots de tiempo disponibles para recogida de pedidos, considerando:

### Requerimientos del Sistema
- Slots de 15 minutos entre 7:00 AM - 6:00 PM
- Capacidad máxima por slot (basada en capacidad de cocina)
- Ventana de programación: 30 minutos - 2 horas adelante
- Modificación hasta 30 minutos antes del slot

### Opciones Arquitectónicas Evaluadas
1. **Static Time Slots**: Slots fijos pre-generados en BD
2. **Dynamic Slot Generation**: Generación on-demand basada en reglas
3. **Hybrid Approach**: Slots base + capacity tracking dinámico
4. **Calendar-based**: Integración con sistema de calendario externo

## Decision
**Implementar sistema híbrido con slots base y capacity tracking dinámico**.

### Arquitectura Seleccionada
```php
// Slot Model Structure
class TimeSlot {
    - id: integer
    - date: date
    - start_time: time  
    - end_time: time
    - max_capacity: integer
    - current_bookings: integer (calculated)
    - is_available: boolean (calculated)
}

// Dynamic Capacity Calculation
public function calculateAvailability() {
    $current = $this->orders()->where('status', '!=', 'cancelled')->count();
    return ($current < $this->max_capacity);
}
```

## Consequences

### Positivas
- ✅ **Performance**: Queries rápidas con slots pre-calculados
- ✅ **Flexibility**: Capacity adjustable dinámicamente por demand patterns
- ✅ **Scalability**: Fácil agregar lógica de optimización futura
- ✅ **Business Rules**: Reglas de negocio centralizadas en SlotService
- ✅ **Real-time**: Availability actualizada en tiempo real

### Negativas
- ❌ **Complexity**: Más complejo que solución estática simple
- ❌ **Data Consistency**: Requiere cuidado con concurrency en bookings
- ❌ **Migration Effort**: Setup inicial de slots base requiere seeding
- ❌ **Calculation Overhead**: Availability calculation en cada request

### Technical Implementation

#### Slot Generation Strategy
```php
// Daily Slot Seeder
public function generateDailySlots($date) {
    for ($hour = 7; $hour <= 18; $hour++) {
        for ($minute = 0; $minute < 60; $minute += 15) {
            TimeSlot::create([
                'date' => $date,
                'start_time' => sprintf('%02d:%02d:00', $hour, $minute),
                'end_time' => sprintf('%02d:%02d:00', $hour, $minute + 15),
                'max_capacity' => $this->calculateCapacity($hour, $minute)
            ]);
        }
    }
}
```

#### Capacity Calculation Logic
- **Peak Hours** (12:00-14:00): Capacity = 4 pedidos por slot
- **Regular Hours** (9:00-12:00, 14:00-17:00): Capacity = 6 pedidos por slot  
- **Low Hours** (7:00-9:00, 17:00-18:00): Capacity = 8 pedidos por slot

#### Concurrency Handling
```php
// Atomic booking operation
DB::transaction(function () use ($slotId, $orderId) {
    $slot = TimeSlot::lockForUpdate()->find($slotId);
    if ($slot->current_bookings < $slot->max_capacity) {
        Order::create(['slot_id' => $slotId, 'user_id' => $userId]);
    } else {
        throw new SlotFullException();
    }
});
```

## Business Rules Implementation

### Slot Availability Rules
1. **Future Window**: Solo slots entre 30 min - 2 horas disponibles
2. **Capacity Check**: current_bookings < max_capacity  
3. **Business Hours**: Solo 7:00 AM - 6:00 PM, lunes-viernes
4. **Modification Window**: Cambios hasta 30 min antes del slot

### Optimization Opportunities
- **Predictive Capacity**: Ajustar capacity basado en historical patterns
- **Load Balancing**: Sugerir slots alternativos en horas menos ocupadas
- **Wait List**: Queue system para slots llenos con notificaciones

## Monitoring and Metrics

### Key Performance Indicators
- **Slot Utilization Rate**: Promedio de bookings vs capacity
- **Peak Hour Load**: Distribution de pedidos por hora
- **Modification Rate**: Percentage de pedidos que cambian slot
- **Cancellation Rate**: Percentage de slots cancelados

### Operational Metrics
- **Query Performance**: Tiempo de response para availability check
- **Concurrency Issues**: Race conditions en bookings simultáneos
- **Capacity Accuracy**: Diferencia entre calculated vs actual capacity

## Review Date
**Próxima revisión**: Sprint 4 (análisis de utilization patterns y optimización de capacity)