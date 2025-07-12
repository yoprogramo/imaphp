#!/bin/bash

# Script de inicialización para IMAP Client
# Configura el entorno inicial y crea archivos necesarios

echo "🚀 Inicializando IMAP Client..."

# Crear directorio data si no existe
if [ ! -d "data" ]; then
    echo "📁 Creando directorio data..."
    mkdir -p data
    chmod 777 data
fi

# Verificar si existe servers.json en data/
if [ ! -f "data/servers.json" ]; then
    echo "⚙️ Archivo servers.json no encontrado en data/"
    echo "   Se creará automáticamente al primer acceso"
else
    echo "✅ Archivo servers.json encontrado en data/"
fi

# Verificar permisos
echo "🔐 Verificando permisos..."
chmod 777 data/
if [ -f "data/servers.json" ]; then
    chmod 666 data/servers.json
fi

# Verificar archivos de configuración
if [ ! -f "config/config.php" ]; then
    echo "❌ ERROR: config/config.php no encontrado"
    exit 1
else
    echo "✅ config/config.php encontrado"
fi

# Verificar extensiones PHP necesarias
echo "🔍 Verificando extensiones PHP..."
php -m | grep -q imap
if [ $? -eq 0 ]; then
    echo "✅ Extensión IMAP disponible"
else
    echo "⚠️  ADVERTENCIA: Extensión IMAP no disponible"
    echo "   Para instalar: apt-get install php-imap"
fi

# Verificar sintaxis PHP
echo "📋 Verificando sintaxis de archivos PHP..."
for file in config/config.php classes/*.php *.php; do
    if [ -f "$file" ]; then
        php -l "$file" > /dev/null 2>&1
        if [ $? -eq 0 ]; then
            echo "✅ $file - Sintaxis OK"
        else
            echo "❌ $file - Error de sintaxis"
            php -l "$file"
        fi
    fi
done

echo ""
echo "🎉 Inicialización completada!"
echo ""
echo "📖 Información importante:"
echo "   • Directorio data/: Contiene perfiles de usuario y configuración de servidores"
echo "   • Directorio config/: Contiene configuración estática de la aplicación"
echo "   • El archivo servers.json se crea automáticamente en data/ al primer uso"
echo ""
echo "🐳 Para usar con Docker:"
echo "   docker-compose up -d"
echo ""
echo "🌐 Para usar sin Docker:"
echo "   Configurar servidor web para servir desde este directorio"
echo ""
