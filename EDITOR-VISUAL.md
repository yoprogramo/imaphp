# Editor Visual HTML - Documentación

## Características Implementadas

### 🎨 **Editor WYSIWYG (What You See Is What You Get)**
- **Librería**: Quill.js 1.3.6 (Sin necesidad de API key)
- **Funcionalidades**:
  - Formato de texto (negrita, cursiva, subrayado, tachado)
  - Colores de texto y fondo
  - Alineación de párrafos
  - Listas numeradas y con viñetas
  - Citas en bloque
  - Bloques de código
  - Inserción de enlaces
  - Encabezados (H1, H2, H3)
  - Limpiar formato

### 🔄 **Alternancia de Modos**
- **Modo Visual**: Editor WYSIWYG completo con barra de herramientas
- **Modo Texto**: Textarea simple para edición de texto plano
- **Cambio dinámico**: Botón para alternar entre modos sin perder contenido

### 📄 **Plantillas Predefinidas**
- **Correo Formal**: Para comunicaciones profesionales
- **Correo Informal**: Para comunicaciones casuales
- **Agradecimiento**: Para expresar gratitud
- **Seguimiento**: Para hacer seguimiento de temas

### 📧 **Soporte HTML en Correos**
- **Detección automática**: Si el contenido contiene HTML, se envía como HTML
- **Headers apropiados**: Content-Type correcto según el formato
- **Compatibilidad**: Funciona con clientes de correo modernos

### 📱 **Diseño Responsive**
- **Móviles**: Controles apilados verticalmente
- **Tablets**: Layout optimizado para pantallas medianas
- **Desktop**: Layout completo con todas las funcionalidades

## Uso del Editor

### Inicialización
1. El editor se inicializa automáticamente en modo visual
2. Campo oculto `is_html` se establece en `true` por defecto

### Cambio de Modo
1. Hacer clic en "🔧 Cambiar modo editor"
2. En modo texto: convierte HTML a texto plano
3. En modo visual: permite formateo HTML completo

### Plantillas
1. Hacer clic en "📄 Plantillas"
2. Seleccionar número (1-4) según la plantilla deseada
3. El contenido se carga automáticamente en el editor

### Envío
- **Modo Visual**: Se envía como HTML con formato
- **Modo Texto**: Se envía como texto plano
- **Detección automática**: Si hay tags HTML, se trata como HTML

## Configuración Quill.js

### Herramientas de la Barra (Toolbar)
- **Encabezados**: H1, H2, H3, párrafo normal
- **Formato**: Negrita, cursiva, subrayado, tachado
- **Colores**: Color de texto y fondo
- **Alineación**: Izquierda, centro, derecha, justificado
- **Listas**: Numeradas y con viñetas
- **Bloques**: Citas y código
- **Enlaces**: Inserción de hipervínculos
- **Limpiar**: Remover formato

### Configuración del Editor
```javascript
const quillConfig = {
    theme: 'snow',
    placeholder: 'Escriba su mensaje aquí...',
    modules: {
        toolbar: [
            [{ 'header': [1, 2, 3, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ 'color': [] }, { 'background': [] }],
            [{ 'align': [] }],
            [{ 'list': 'ordered'}, { 'list': 'bullet' }],
            ['blockquote', 'code-block'],
            ['link'],
            ['clean']
        ]
    }
};
```

## Personalización

### Añadir Nueva Plantilla
```javascript
// En compose.php, sección emailTemplates
nuevaPlantilla: {
    title: "Título de la Plantilla",
    content: `<p>Contenido HTML de la plantilla</p>`
}
```

### Modificar Configuración del Editor
```javascript
// En compose.php, sección quillConfig
const quillConfig = {
    // ... configuración existente
    // Añadir nuevas opciones aquí
}
```

## Resolución de Problemas

### Editor No Carga
1. Verificar conexión a internet (Quill se carga desde CDN)
2. Revisar consola del navegador para errores JavaScript
3. Verificar que no hay conflictos con otras librerías JavaScript

### Contenido No Se Guarda
1. Verificar que el formulario tenga `method="POST"`
2. Verificar que el campo `name="body"` esté presente
3. El contenido se sincroniza automáticamente al enviar

### Problemas de Formato
1. Verificar que `is_html` esté configurado correctamente
2. Revisar headers SMTP para Content-Type
3. Probar con diferentes clientes de correo

## Ventajas de Quill.js sobre TinyMCE

✅ **Sin API Key requerida**
✅ **Más ligero y rápido**
✅ **Mejor soporte para móviles**
✅ **API más simple**
✅ **Mejor rendimiento**
✅ **Código más limpio generado**

## Mejoras Futuras

- [ ] Subida de imágenes al servidor
- [ ] Plantillas personalizadas por usuario
- [ ] Guardado automático de borradores
- [ ] Firma automática del usuario
- [ ] Temas personalizados para el editor
- [ ] Corrector ortográfico
- [ ] Inserción de emojis
