# Despliegue con Docker

Este documento explica cómo desplegar el cliente de correo IMAP/PHP usando Docker.

## Estructura de Directorios

```
imaphp/
├── config/          # Configuración estática (montado como solo lectura)
│   └── config.php
├── data/            # Datos dinámicos (montado como volumen persistente)
│   ├── .gitkeep
│   ├── servers.json    # Configuración de servidores (se crea automáticamente)
│   └── profile_*.json  # Perfiles de usuario (se crean automáticamente)
├── classes/
├── assets/
├── Dockerfile
├── docker-compose.yml
└── ...
```

## Configuración de Volúmenes

### Directorio `data/`
- **Propósito**: Almacena perfiles de usuario, configuración de servidores y datos dinámicos
- **Montaje**: `./data:/var/www/html/data`
- **Permisos**: Lectura/escritura (777)
- **Persistencia**: Los datos se mantienen entre reinicios del contenedor
- **Contenido**:
  - `profile_*.json` - Perfiles de usuario
  - `servers.json` - Configuración de servidores (se crea automáticamente)

### Directorio `config/`
- **Propósito**: Configuración estática de la aplicación
- **Montaje**: `./config:/var/www/html/config:ro` (solo lectura)
- **Contenido**: 
  - `config.php` - Configuración principal PHP

## Despliegue Rápido

### 1. Usando docker-compose (Recomendado)

```bash
# Clonar/descargar el proyecto
git clone <repositorio>
cd imaphp

# Crear directorio de datos si no existe
mkdir -p data

# Construir y ejecutar
docker-compose up -d

# Ver logs
docker-compose logs -f

# Acceder a la aplicación
# http://localhost:8080
```

### 2. Usando Docker directamente

```bash
# Construir imagen
docker build -t imaphp-client .

# Ejecutar contenedor
docker run -d \
  --name imaphp-client \
  -p 8080:80 \
  -v $(pwd)/data:/var/www/html/data \
  -v $(pwd)/config:/var/www/html/config:ro \
  imaphp-client

# Ver logs
docker logs -f imaphp-client
```

## Variables de Entorno

Puedes configurar las siguientes variables en un archivo `.env`:

```env
# Configuración de servidor IMAP por defecto
IMAP_SERVER=mail.tudominio.com
IMAP_PORT=993
IMAP_SSL=true

# Configuración SMTP
SMTP_SERVER=mail.tudominio.com
SMTP_PORT=587
SMTP_SECURE=tls
```

## Gestión de Datos

### Backup de Perfiles de Usuario

```bash
# Crear backup del directorio data
tar -czf backup-perfiles-$(date +%Y%m%d).tar.gz data/

# Restaurar backup
tar -xzf backup-perfiles-YYYYMMDD.tar.gz
```

### Limpiar Datos

```bash
# Eliminar todos los perfiles de usuario
rm -f data/profile_*.json

# Mantener solo el .gitkeep
find data/ -type f ! -name '.gitkeep' -delete
```

## Monitoreo

### Healthcheck

El contenedor incluye un healthcheck que verifica:
- Disponibilidad del servidor web
- Respuesta de la aplicación PHP

```bash
# Ver estado del healthcheck
docker-compose ps
docker inspect imaphp-client | grep -A 10 Health
```

### Logs

```bash
# Ver logs en tiempo real
docker-compose logs -f

# Ver solo errores de PHP
docker-compose logs | grep -i error

# Ver logs de Apache
docker exec imaphp-client tail -f /var/log/apache2/access.log
docker exec imaphp-client tail -f /var/log/apache2/error.log
```

## Solución de Problemas

### Permisos de Archivos

```bash
# Corregir permisos del directorio data
chmod -R 777 data/

# Verificar permisos dentro del contenedor
docker exec imaphp-client ls -la /var/www/html/data/
```

### Reiniciar Aplicación

```bash
# Reiniciar solo el contenedor
docker-compose restart

# Reconstruir y reiniciar
docker-compose down
docker-compose up -d --build
```

### Acceso al Contenedor

```bash
# Acceder al shell del contenedor
docker exec -it imaphp-client bash

# Verificar configuración PHP
docker exec imaphp-client php -m | grep imap
```

## Producción

### Consideraciones de Seguridad

1. **Volúmenes**: Nunca montar directorios sensibles
2. **Permisos**: El directorio `data` necesita permisos de escritura
3. **Red**: Considerar usar redes Docker privadas
4. **SSL**: Configurar proxy reverso con SSL (nginx/traefik)

### Escalabilidad

```bash
# Múltiples instancias con load balancer
version: '3.8'
services:
  web:
    image: nginx
    ports:
      - "80:80"
    depends_on:
      - app1
      - app2
  
  app1:
    build: .
    volumes:
      - shared_data:/var/www/html/data
  
  app2:
    build: .
    volumes:
      - shared_data:/var/www/html/data

volumes:
  shared_data:
```

## Actualización

```bash
# Actualizar código
git pull

# Reconstruir imagen
docker-compose down
docker-compose up -d --build

# Los datos en ./data/ se preservan automáticamente
```
