<?php
// Evitar acceso directo
if ( ! defined( 'ABSPATH' ) ) exit; 

/**
 * Función para añadir la página de ajustes al menú de administración.
 */
function cds_add_settings_page() {
    add_options_page(
        'Ajustes Carnet Digital',
        'Carnet Digital',
        'manage_options',
        'carnet-digital-settings',
        'cds_render_settings_page'
    );
}
add_action( 'admin_menu', 'cds_add_settings_page' );

/**
 * Enlazar los scripts de medios (para el selector de imagen del logo).
 */
function cds_enqueue_media_uploader() {
    if ( isset( $_GET['page'] ) && $_GET['page'] == 'carnet-digital-settings' ) {
        wp_enqueue_media();
        wp_enqueue_script( 'cds-media-upload', plugin_dir_url( __FILE__ ) . '../js/logo-uploader.js', array( 'jquery' ), '1.0', true );
    }
}
add_action( 'admin_enqueue_scripts', 'cds_enqueue_media_uploader' );

/**
 * Renderiza la página de ajustes.
 */
function cds_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <form method="post" action="options.php">
            <?php
            settings_fields( 'cds_settings_group' );
            do_settings_sections( 'carnet-digital-settings' );
            submit_button( 'Guardar Ajustes' );
            ?>
        </form>
    </div>
    <?php
}

/**
 * Registra todas las opciones del plugin.
 */
function cds_register_settings() {
    // 1. Opciones de Diseño (Logo y Contacto)
    register_setting( 'cds_settings_group', 'cds_logo_url', 'esc_url_raw' );
    register_setting( 'cds_settings_group', 'cds_contact_email', 'sanitize_email' );
    register_setting( 'cds_settings_group', 'cds_contact_phone', 'sanitize_text_field' );
    register_setting( 'cds_settings_group', 'cds_contact_website', 'esc_url_raw' );
    register_setting( 'cds_settings_group', 'cds_institute_slogan', 'sanitize_text_field' );

    // 2. Opciones de CONEXIÓN EXTERNA 
    register_setting( 'cds_settings_group', 'cds_db_host', 'sanitize_text_field' );
    register_setting( 'cds_settings_group', 'cds_db_name', 'sanitize_text_field' );
    register_setting( 'cds_settings_group', 'cds_db_user', 'sanitize_text_field' );
    register_setting( 'cds_settings_group', 'cds_db_password', 'sanitize_text_field' );
    register_setting( 'cds_settings_group', 'cds_db_table', 'sanitize_text_field' );
    
    // 3. Opciones de MAPEO DE CAMPOS (ACTUALIZADO PARA JOIN POR EMAIL)
    register_setting( 'cds_settings_group', 'cds_map_email_db', 'sanitize_text_field' );        // Nuevo: Email de JOIN
    register_setting( 'cds_settings_group', 'cds_map_cedula_db', 'sanitize_text_field' );       // Nuevo: Cédula/DNI para mostrar
    register_setting( 'cds_settings_group', 'cds_map_nombre_col', 'sanitize_text_field' ); 
    register_setting( 'cds_settings_group', 'cds_map_apellidos_col', 'sanitize_text_field' );
    register_setting( 'cds_settings_group', 'cds_map_fvencimiento', 'sanitize_text_field' ); 
    register_setting( 'cds_settings_group', 'cds_map_user_image', 'sanitize_text_field' ); 
    register_setting( 'cds_settings_group', 'cds_map_tipo_socio', 'sanitize_text_field' );

    // --- SECCIÓN 1: CONEXIÓN EXTERNA ---
    add_settings_section(
        'cds_db_connection_section',
        '1. Configuración de la Base de Datos Externa',
        'cds_db_connection_callback',
        'carnet-digital-settings'
    );
    add_settings_field( 'cds_db_host_field', 'Host de la DB (IP o Hostname)', 'cds_db_host_field_callback', 'carnet-digital-settings', 'cds_db_connection_section' );
    add_settings_field( 'cds_db_name_field', 'Nombre de la DB', 'cds_db_name_field_callback', 'carnet-digital-settings', 'cds_db_connection_section' );
    add_settings_field( 'cds_db_user_field', 'Usuario de la DB', 'cds_db_user_field_callback', 'carnet-digital-settings', 'cds_db_connection_section' );
    add_settings_field( 'cds_db_password_field', 'Contraseña de la DB', 'cds_db_password_field_callback', 'carnet-digital-settings', 'cds_db_connection_section' );
    add_settings_field( 'cds_db_table_field', 'Nombre de la Tabla de Socios', 'cds_db_table_field_callback', 'carnet-digital-settings', 'cds_db_connection_section' );
    
    // --- SECCIÓN 2: MAPEO DE CAMPOS (ACTUALIZADO) ---
    add_settings_section(
        'cds_field_mapping_section',
        '2. Mapeo de Campos de la DB Externa',
        'cds_field_mapping_callback',
        'carnet-digital-settings'
    );
    // Campo de JOIN
    add_settings_field( 'cds_map_email_db_field', 'Columna de Email de JOIN (Externo)', 'cds_map_email_db_field_callback', 'carnet-digital-settings', 'cds_field_mapping_section' ); 
    // Campo de Cédula/DNI (para mostrar)
    add_settings_field( 'cds_map_cedula_db_field', 'Columna de Cédula/DNI (Externo)', 'cds_map_cedula_db_field_callback', 'carnet-digital-settings', 'cds_field_mapping_section' ); 
    
    add_settings_field( 'cds_map_nombre_col_field', 'Columna de Nombres (Externo)', 'cds_map_nombre_col_field_callback', 'carnet-digital-settings', 'cds_field_mapping_section' );
    add_settings_field( 'cds_map_apellidos_col_field', 'Columna de Apellidos (Externo)', 'cds_map_apellidos_col_field_callback', 'carnet-digital-settings', 'cds_field_mapping_section' );
    add_settings_field( 'cds_map_tipo_socio_field', 'Columna de Tipo de Socio (Externo)', 'cds_map_tipo_socio_field_callback', 'carnet-digital-settings', 'cds_field_mapping_section' );
    add_settings_field( 'cds_map_fvencimiento_field', 'Columna de Fecha de Vencimiento (Externo)', 'cds_map_fvencimiento_field_callback', 'carnet-digital-settings', 'cds_field_mapping_section' );
    add_settings_field( 'cds_map_user_image_field', 'Columna de URL de la Foto (Externo)', 'cds_map_user_image_field_callback', 'carnet-digital-settings', 'cds_field_mapping_section' );

    // --- SECCIÓN 3: DISEÑO Y CONTACTO (Se mantienen) ---
    add_settings_section( 'cds_logo_section', '3. Logo de la Empresa', 'cds_logo_section_callback', 'carnet-digital-settings' );
    add_settings_field( 'cds_logo_url_field', 'URL del Logo', 'cds_logo_url_field_callback', 'carnet-digital-settings', 'cds_logo_section' );
    add_settings_section( 'cds_contact_section', '4. Información de Contacto y Slogan del Instituto', 'cds_contact_section_callback', 'carnet-digital-settings' );
    add_settings_field( 'cds_institute_slogan_field', 'Slogan del Instituto', 'cds_institute_slogan_field_callback', 'carnet-digital-settings', 'cds_contact_section' );
    add_settings_field( 'cds_contact_email_field', 'Email de Contacto', 'cds_contact_email_field_callback', 'carnet-digital-settings', 'cds_contact_section' );
    add_settings_field( 'cds_contact_phone_field', 'Teléfono de Contacto', 'cds_contact_phone_field_callback', 'carnet-digital-settings', 'cds_contact_section' );
    add_settings_field( 'cds_contact_website_field', 'Sitio Web', 'cds_contact_website_field_callback', 'carnet-digital-settings', 'cds_contact_section' );
}
add_action( 'admin_init', 'cds_register_settings' );

// --- CALLBACKS NUEVOS DE EMAIL/CEDULA ---
function cds_map_email_db_field_callback() { 
    $val = get_option( 'cds_map_email_db' ); 
    // Modificado el placeholder a "Correo"
    echo '<input type="text" name="cds_map_email_db" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: Correo" />'; 
    echo '<p class="description">Nombre exacto de la columna en la tabla externa que contiene el Correo Electrónico. Usaremos el <strong>user_email</strong> de WordPress para buscar este valor.</p>';
}

function cds_map_cedula_db_field_callback() { 
    $val = get_option( 'cds_map_cedula_db' ); 
    echo '<input type="text" name="cds_map_cedula_db" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: IDENTIFICA" />';
    echo '<p class="description">Nombre exacto de la columna en la tabla externa que contiene la Cédula/DNI (este valor se mostrará en el carnet).</p>';
}

// --- OTROS CALLBACKS (Se mantienen) ---
function cds_db_connection_callback() { 
    echo '<p>Ingrese los detalles de la base de datos externa. Use la IP pública o el nombre de host como Host.</p>'; 
}
function cds_db_host_field_callback() { $val = get_option( 'cds_db_host' ); echo '<input type="text" name="cds_db_host" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: srv744.hstgr.io o IP" />'; }
function cds_db_name_field_callback() { $val = get_option( 'cds_db_name' ); echo '<input type="text" name="cds_db_name" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: u635739274_socios" />'; }
function cds_db_user_field_callback() { $val = get_option( 'cds_db_user' ); echo '<input type="text" name="cds_db_user" value="' . esc_attr( $val ) . '" class="regular-text" />'; }
function cds_db_password_field_callback() { $val = get_option( 'cds_db_password' ); echo '<input type="password" name="cds_db_password" value="' . esc_attr( $val ) . '" class="regular-text" />'; }
function cds_db_table_field_callback() { $val = get_option( 'cds_db_table' ); echo '<input type="text" name="cds_db_table" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: tabla_socios" />'; }
function cds_field_mapping_callback() { echo '<p>Defina a qué columnas de su tabla externa corresponden los datos del carnet.</p>'; }
function cds_map_nombre_col_field_callback() { 
    $val = get_option( 'cds_map_nombre_col' ); 
    echo '<input type="text" name="cds_map_nombre_col" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: NOMBRE" />'; 
    echo '<p class="description">Columna de los nombres de pila.</p>';
}
function cds_map_apellidos_col_field_callback() { 
    $val = get_option( 'cds_map_apellidos_col' ); 
    echo '<input type="text" name="cds_map_apellidos_col" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: APELLIDOS" />'; 
    echo '<p class="description">Columna de los apellidos.</p>';
}
function cds_map_tipo_socio_field_callback() { 
    $val = get_option( 'cds_map_tipo_socio' ); 
    echo '<input type="text" name="cds_map_tipo_socio" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: NOMBRE_TIPO_CLIENTE" />'; 
    echo '<p class="description">Columna que contiene la categoría o tipo de membresía del socio.</p>';
}
function cds_map_fvencimiento_field_callback() { $val = get_option( 'cds_map_fvencimiento' ); echo '<input type="text" name="cds_map_fvencimiento" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: fecha_expiracion" />'; }
function cds_map_user_image_field_callback() { $val = get_option( 'cds_map_user_image' ); echo '<input type="text" name="cds_map_user_image" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="Ej: url_de_la_foto" />'; }
function cds_logo_section_callback() { echo '<p>Sube el logo de la empresa. Este aparecerá en todos los carnets de socio.</p>'; }
function cds_logo_url_field_callback() { 
    $logo_url = get_option( 'cds_logo_url' ); 
    ?>
    <input type="text" name="cds_logo_url" id="cds_logo_url" value="<?php echo esc_url( $logo_url ); ?>" class="regular-text" />
    <input type="button" class="button" id="cds_logo_upload_button" value="Seleccionar Logo" />
    <?php if ( $logo_url ) : ?>
        <div style="margin-top: 10px;"><img src="<?php echo esc_url( $logo_url ); ?>" style="max-width: 150px; height: auto; border: 1px solid #ddd;" /></div>
    <?php endif; ?>
    <p class="description">Utiliza el botón para subir o seleccionar el logo de la mediateca de WordPress.</p>
    <?php
}
function cds_contact_section_callback() { echo '<p>Estos datos se mostrarán en el reverso del carnet.</p>'; }
function cds_institute_slogan_field_callback() { 
    $slogan = get_option( 'cds_institute_slogan' ); 
    echo '<input type="text" name="cds_institute_slogan" id="cds_institute_slogan" value="' . esc_attr( $slogan ) . '" class="regular-text" placeholder="La excelencia está de nuestra parte..." />';
    echo '<p class="description">La frase que aparecerá debajo del nombre del instituto en el reverso del carnet.</p>';
}
function cds_contact_email_field_callback() { 
    $email = get_option( 'cds_contact_email' ); 
    echo '<input type="email" name="cds_contact_email" id="cds_contact_email" value="' . esc_attr( $email ) . '" class="regular-text" placeholder="info@ejemplo.com" />';
}
function cds_contact_phone_field_callback() { 
    $phone = get_option( 'cds_contact_phone' ); 
    echo '<input type="text" name="cds_contact_phone" id="cds_contact_phone" value="' . esc_attr( $phone ) . '" class="regular-text" placeholder="(+57) 123 4567" />';
}
function cds_contact_website_field_callback() { 
    $website = get_option( 'cds_contact_website' ); 
    echo '<input type="url" name="cds_contact_website" id="cds_contact_website" value="' . esc_url( $website ) . '" class="regular-text" placeholder="https://www.tuweb.com" />';
}