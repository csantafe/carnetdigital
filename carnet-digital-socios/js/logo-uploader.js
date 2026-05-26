jQuery(document).ready(function($){
    var mediaUploader;

    // Manejador del evento clic en el botón de subida de logo
    $('#cds_logo_upload_button').click(function(e) {
        e.preventDefault();

        // 1. Si el uploader ya existe, solo ábrelo (optimización)
        if (mediaUploader) {
            mediaUploader.open();
            return;
        }

        // 2. Crear el uploader de medios de WordPress
        mediaUploader = wp.media.frames.file_frame = wp.media({
            title: 'Seleccionar Logo de la Empresa',
            button: {
                text: 'Usar este Logo'
            },
            multiple: false // Solo permitir seleccionar un archivo
        });

        // 3. Cuando se selecciona una imagen
        mediaUploader.on('select', function() {
            // Obtener el objeto de la imagen seleccionada
            var attachment = mediaUploader.state().get('selection').first().toJSON();

            // Poner la URL en el campo de texto (input)
            $('#cds_logo_url').val(attachment.url);

            // 4. Actualizar la previsualización de la imagen
            var $parent = $('#cds_logo_url').parent();
            // Eliminar cualquier previsualización anterior
            $parent.find('img').remove();
            $parent.find('.description').remove();
            
            // Añadir la nueva previsualización
            $parent.append(
                '<div style="margin-top: 10px;">' + 
                    '<img src="' + attachment.url + '" style="max-width: 150px; height: auto; border: 1px solid #ddd;" />' + 
                '</div>'
            );
        });

        // 5. Abrir el uploader
        mediaUploader.open();
    });
});