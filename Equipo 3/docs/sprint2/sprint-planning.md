# Sprint 2 Planning

## Información General
- **Fecha de Planning**: 19 de Agosto, 2025
- **Duración del Sprint**: 1 semana (19-25 Agosto)
- **Participantes**: Todo el equipo de desarrollo (6 personas)
- **Facilitador**: Noelia Zapana (Scrum Master)

## Sprint Goal
**"Implementar funcionalidades core de programación de pedidos, procesamiento de pagos y dashboard de cocina para optimizar la experiencia del usuario y la gestión operativa"**

## Product Backlog Items Seleccionados

### US-004: Programar Pedido (13 SP) - Should Have
**Como** estudiante con horario fijo  
**Quiero** programar mi pedido para que esté listo a una hora específica  
**Para** optimizar mi tiempo entre clases

**Criterios de Aceptación:**
- ✅ Puedo seleccionar hora de recogida hasta 2 horas en adelante
- ✅ Sistema confirma disponibilidad para la hora solicitada  
- ⚠️ Recibo recordatorio 10 minutos antes de hora de recogida (pendiente)
- ✅ Puedo modificar o cancelar hasta 30 min antes
- ✅ Sistema ajusta preparación según demanda proyectada
- ✅ Puedo ver slots disponibles para recogida

### US-005: Procesar Pago (8 SP) - Must Have
**Como** estudiante  
**Quiero** pagar mi pedido de manera rápida y segura  
**Para** confirmar mi orden sin demoras

**Criterios de Aceptación:**
- ✅ Puedo pagar con QR
- ✅ Sistema procesa pago inmediatamente
- ✅ Recibo confirmación de pedido con número único
- ✅ Puedo ver estado del pedido en tiempo real
- ⚠️ Recibo recibo digital por email (pendiente)

### US-007: Dashboard de Cocina (13 SP) - Must Have
**Como** empleado de cafetería  
**Quiero** ver todos los pedidos pendientes organizados por prioridad  
**Para** optimizar la preparación y reducir tiempos

**Criterios de Aceptación:**
- ✅ Puedo ver cola de pedidos ordenada por tiempo de entrega
- ✅ Puedo marcar pedidos como "preparando" y "listos"
- ✅ Sistema calcula tiempos promedio de preparación por item
- ⚠️ Puedo ver ingredientes necesarios por pedido (pendiente)
- ⚠️ Puedo pausar recepción de pedidos si estamos sobrecargados (pendiente)
- ✅ Dashboard se actualiza automáticamente

## Compromiso del Equipo
**Total Story Points Comprometidos**: 34 SP

### Distribución de Tareas
- **Camila (Frontend)**: Interfaces de programación y pago
- **Josué (Backend)**: APIs de scheduling y payment processing  
- **Carlos (UX/Testing)**: Dashboard UX y testing (ausente por enfermedad)
- **Daher (Database)**: Modelos de datos y migraciones
- **Aarón (DevOps)**: Integración y deployment

## Definition of Done
- [ ] Código implementado y funcionando
- [ ] Tests unitarios básicos
- [ ] Code review completado
- [ ] Documentación técnica actualizada
- [ ] Demo preparada para Sprint Review

## Riesgos Identificados
- **Alto**: Ausencia de Carlos por enfermedad
- **Medio**: Problemas de Git branching mencionados
- **Bajo**: Integración con sistema de pagos YAPE