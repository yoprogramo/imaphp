# 🚀 Guía de Desarrollo - IMAP Client

## Configuración de Desarrollo vs Producción

### 🔧 **Desarrollo (Hot Reload)**

Para desarrollo con recarga automática de cambios:

```bash
# Opción 1: Usar script de desarrollo
./dev.sh start

# Opción 2: Docker Compose directo
docker-compose -f docker-compose.dev.yml up -d
```

**Ventajas del modo desarrollo:**
- ✅ **Sin rebuild**: Cambios de código se reflejan inmediatamente
- ✅ **Hot reload**: El volumen monta el directorio actual
- ✅ **Debug activado**: Errores PHP visibles
- ✅ **Logs accesibles**: Directorio `./logs/` montado
- ✅ **Extensiones persistentes**: Se instalan una sola vez

### 🏭 **Producción (Optimizado)**

Para producción con imagen optimizada:

```bash
# Opción 1: Usar script
./dev.sh prod

# Opción 2: Docker Compose directo
docker-compose -f docker-compose.prod.yml up -d --build
```

**Ventajas del modo producción:**
- ✅ **Imagen optimizada**: Código embebido en la imagen
- ✅ **Sin volúmenes de código**: Mayor seguridad
- ✅ **Debug desactivado**: Solo errores críticos
- ✅ **Configuración de seguridad**: Capabilities limitadas

## 📝 **Comandos de Desarrollo**

### Script `dev.sh`

```bash
./dev.sh start     # 🚀 Iniciar desarrollo
./dev.sh stop      # 🛑 Detener contenedores
./dev.sh restart   # 🔄 Reiniciar servicios
./dev.sh logs      # 📋 Ver logs en tiempo real
./dev.sh shell     # 🐚 Acceder al contenedor
./dev.sh build     # 🔨 Forzar rebuild
./dev.sh prod      # 🏭 Modo producción
```

### Comandos Docker Compose manuales

```bash
# Desarrollo
docker-compose -f docker-compose.dev.yml up -d
docker-compose -f docker-compose.dev.yml logs -f
docker-compose -f docker-compose.dev.yml exec imap-client bash

# Producción
docker-compose -f docker-compose.prod.yml up -d --build
docker-compose -f docker-compose.prod.yml down
```

## 🔄 **Flujo de Trabajo Recomendado**

### 1. **Inicio de desarrollo:**
```bash
./dev.sh start
```

### 2. **Editar código:**
- Los cambios se reflejan automáticamente
- No necesitas reiniciar el contenedor
- Solo recarga la página en el navegador

### 3. **Ver logs si hay errores:**
```bash
./dev.sh logs
```

### 4. **Acceder al contenedor si necesitas:**
```bash
./dev.sh shell
```

### 5. **Al terminar:**
```bash
./dev.sh stop
```

## 🐛 **Debug y Troubleshooting**

### Ver logs en tiempo real:
```bash
./dev.sh logs
```

### Acceder al shell del contenedor:
```bash
./dev.sh shell

# Dentro del contenedor:
php -v                    # Verificar PHP
php -m | grep imap       # Verificar extensión IMAP
tail -f /var/log/apache2/error.log  # Ver errores Apache
```

### Verificar configuración PHP:
```bash
# Crear archivo phpinfo.php temporalmente
echo "<?php phpinfo(); ?>" > phpinfo.php

# Visitar: http://localhost:8000/phpinfo.php
# Eliminar después: rm phpinfo.php
```

### Limpiar y reiniciar todo:
```bash
docker-compose -f docker-compose.dev.yml down
docker system prune -f
./dev.sh start
```

## 📁 **Estructura de Archivos de Desarrollo**

```
imaphp/
├── docker-compose.yml      # ⚠️  Original (ahora optimizado)
├── docker-compose.dev.yml  # 🔧 Configuración desarrollo
├── docker-compose.prod.yml # 🏭 Configuración producción
├── dev.sh                  # 🚀 Script de desarrollo
├── Dockerfile             # 🐳 Imagen para producción
├── logs/                  # 📋 Logs de Apache (desarrollo)
└── ... (resto de archivos)
```

## ⚡ **Ventajas de la Nueva Configuración**

### **Antes** (con build cada vez):
```bash
# Cada cambio requería:
docker-compose down
docker-compose up --build  # ❌ Lento (2-3 minutos)
```

### **Ahora** (desarrollo optimizado):
```bash
# Una sola vez:
./dev.sh start             # ✅ Rápido (30 segundos)

# Cambios de código:
# Solo recargar navegador  # ✅ Instantáneo
```

## 🎯 **Cuándo Usar Cada Modo**

### **Usar desarrollo (`docker-compose.dev.yml`):**
- ✅ Desarrollo activo
- ✅ Testing de funcionalidades
- ✅ Debug de errores
- ✅ Cambios frecuentes de código

### **Usar producción (`docker-compose.prod.yml`):**
- ✅ Deploy final
- ✅ Testing de performance
- ✅ Configuración de servidor
- ✅ Entorno de staging

## 📊 **Comparación de Rendimiento**

| Acción | Modo Build | Modo Desarrollo | Ahorro |
|--------|------------|-----------------|---------|
| Primer inicio | 3-4 min | 30-60 seg | ~75% |
| Cambio código | 2-3 min | 0 seg | ~100% |
| Restart | 2-3 min | 5-10 seg | ~85% |
| Debug | Difícil | Fácil | ∞ |

¡Ahora puedes desarrollar mucho más eficientemente! 🚀
