# ADR-001: Adopción de Laravel MVC Framework

## Status
**ACEPTADO** - 19 de Agosto, 2025

## Context
El equipo necesitaba seleccionar un framework backend para el desarrollo de Cafetería Connect. Las opciones consideradas fueron:
- Laravel (PHP)
- Django (Python)  
- Express.js (Node.js)
- Spring Boot (Java)

### Factores de Decisión
- Experiencia previa del equipo
- Tiempo de desarrollo disponible (1 semana por sprint)
- Ecosistema y herramientas disponibles
- Facilidad de deployment con Laragon

## Decision
**Adoptamos Laravel Framework con arquitectura MVC** para el backend del sistema.

### Razones Principales
1. **Experiencia del Equipo**: Josué tiene experiencia sólida en PHP y Laravel
2. **Rapid Development**: Laravel ofrece herramientas out-of-the-box (migrations, ORM, auth)
3. **Ecosystem**: Blade templates permiten desarrollo fullstack integrado
4. **Development Environment**: Laragon proporciona setup local simple y consistente
5. **Documentation**: Documentación extensa y comunidad activa

## Consequences

### Positivas
- ✅ **Desarrollo Rápido**: Migrations, seeders y ORM aceleran development
- ✅ **Code Structure**: MVC fuerza separación clara de responsabilidades  
- ✅ **Authentication**: Sistema de auth integrado reduce tiempo de implementación
- ✅ **Database Handling**: Eloquent ORM simplifica queries y relaciones
- ✅ **Frontend Integration**: Blade templates permiten SSR con integración JS

### Negativas
- ❌ **Learning Curve**: Algunos miembros necesitaron tiempo para aprender Laravel
- ❌ **PHP Limitations**: Menos performant que Node.js para operaciones intensivas
- ❌ **Deployment**: Requiere servidor PHP, más complejo que aplicaciones estáticas
- ❌ **Modern JS**: Separación de frontend/backend menos clara que SPA frameworks

### Riesgos Mitigados
- **Bus Factor**: Documentamos patrones Laravel para reducir dependencia en Josué
- **Performance**: Para MVP, performance de Laravel es suficiente
- **Scalability**: Arquitectura MVC permite refactoring futuro a microservices

## Implementation Notes
- Usar Laravel 10.x LTS para estabilidad
- Blade templates para MVP, considerar Vue.js para componentes complejos
- Migrations obligatorias para todos los cambios de BD
- Eloquent relationships para mantener integridad referencial

## Review Date
**Próxima revisión**: Sprint 4 (evaluación de performance y escalabilidad)