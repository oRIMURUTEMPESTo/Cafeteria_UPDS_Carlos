# ADR-002: Integración de Pagos QR con YAPE

## Status
**ACEPTADO** - 21 de Agosto, 2025

## Context
El sistema necesita un método de pago digital para estudiantes universitarios en Bolivia. Los métodos evaluados fueron:

### Opciones Consideradas
1. **YAPE (QR Payment)**: Sistema boliviano popular
2. **Stripe**: Gateway internacional 
3. **PayPal**: Gateway global establecido
4. **Tigo Money**: Sistema móvil local
5. **Pagos en efectivo**: Método tradicional

### Criterios de Evaluación
- Adopción entre estudiantes universitarios bolivianos
- Facilidad de integración técnica
- Costos de transacción
- Tiempo de implementation
- Experiencia de usuario

## Decision
**Implementar integración con YAPE usando códigos QR** como método principal de pago.

### Justificación
1. **Market Penetration**: YAPE tiene alta adopción entre jóvenes en Bolivia
2. **User Experience**: QR payment es rápido y familiar para estudiantes
3. **Integration Simplicity**: API relativamente simple para generar QR codes
4. **Local Context**: Solución boliviana reduce fricción regulatoria
5. **Mobile-First**: Compatible con uso móvil predominante en target demographic

## Consequences

### Positivas
- ✅ **Adoption Rate**: Alta probabilidad de uso por familiaridad
- ✅ **Speed**: Pago instantáneo con confirmación automática
- ✅ **Mobile UX**: Flujo optimizado para dispositivos móviles
- ✅ **Local Support**: Soporte técnico en español y horario local
- ✅ **Regulatory**: Cumple automáticamente con regulaciones financieras bolivianas

### Negativas  
- ❌ **Single Point of Failure**: Dependencia en un solo proveedor
- ❌ **Limited International**: No funciona para estudiantes extranjeros sin YAPE
- ❌ **Technical Risk**: Cambios en API de YAPE pueden afectar sistema
- ❌ **Fees**: Comisiones por transacción (aunque competitivas)

### Riesgos y Mitigación
- **Risk**: YAPE API changes
  - **Mitigation**: Wrapper service para abstraer integración
- **Risk**: Service downtime
  - **Mitigation**: Queue system para retry de pagos fallidos
- **Risk**: Limited payment options
  - **Mitigation**: Roadmap para agregar métodos adicionales en Sprint 4+

## Implementation Details

### Technical Approach
```php
// Payment Controller Pattern
public function generateQR(Request $request) {
    $payment = PaymentService::createPayment($request->order_id, $request->amount);
    $qrCode = YapeIntegration::generateQR($payment);
    return response()->json(['qr_code' => $qrCode, 'payment_id' => $payment->id]);
}
```

### Security Considerations
- QR codes válidos por 10 minutos máximo
- Validación de montos en backend
- Logging de todas las transacciones
- Webhook validation para confirmaciones

### User Flow
1. Usuario completa pedido
2. Sistema genera QR con monto exacto
3. Usuario escanea QR con app YAPE
4. YAPE procesa pago y envía webhook
5. Sistema confirma pago y procesa pedido

## Success Metrics
- **Payment Success Rate**: >95%
- **Average Payment Time**: <30 seconds
- **User Adoption**: >80% de usuarios completan pago
- **Error Rate**: <2% failed payments

## Review Date
**Próxima revisión**: Sprint 3 (evaluación de métricas y consideración de métodos adicionales)