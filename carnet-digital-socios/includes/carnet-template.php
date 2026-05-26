<?php
if ( ! defined( 'ABSPATH' ) ) exit; 

// Obtener los datos del usuario actual de WordPress
$user_id = get_current_user_id();
$user_info = get_userdata( $user_id );

// CORRECCIÓN: Definición de las variables de configuración local que faltaban
$institute_name = get_bloginfo( 'name' ); // <-- SOLUCIONA EL WARNING
$logo_url = get_option( 'cds_logo_url' );

// 1. Obtener datos externos
$external_data = cds_get_external_user_data( $user_id );

// 2. Manejo de Errores de Conexión/Mapeo
if ( is_wp_error( $external_data ) ) {
    // Mostrar error de conexión/mapeo
    echo '<div style="padding: 15px; background: #fdd; border: 1px solid #f00;">
        <strong>Error de Conexión/Mapeo:</strong> No se puede obtener el carnet. Detalle: ' . esc_html( $external_data->get_error_message() ) . 
        '</div>';
    return;
} elseif ( $external_data === false ) {
    // Socio no encontrado
    echo '<div style="padding: 15px; background: #ffc; border: 1px solid #cc0;">
        <strong>Socio no encontrado:</strong> Su registro no coincide con ninguna cédula en la base de datos externa.
        </div>';
    return;
}

// 3. ASIGNAR VARIABLES DESDE LA DB EXTERNA
$nombre_socio = $external_data['nombre_completo'];
$cedula_socio = $external_data['cedula_socio'];
$user_image_url = $external_data['user_image_url'];
$fvencimiento = $external_data['fvencimiento'];
$tipo_socio = $external_data['tipo_socio']; // <-- NUEVO CAMPO

// Obtener variables de diseño y contacto
$institute_slogan = get_option( 'cds_institute_slogan', 'La excelencia está de nuestra parte para darte el mejor servicio' );
$contact_email = get_option( 'cds_contact_email', 'hola@sitioincreible.com' );
$contact_phone = get_option( 'cds_contact_phone', '(55) 1234-5678' );
$contact_website = get_option( 'cds_contact_website', 'www.sitioincreible.com' );


// Formatear y validar fecha de vencimiento (dd/mm/aa)
$fecha_formateada = $fvencimiento ? date_i18n( 'd/m/y', strtotime( $fvencimiento ) ) : 'N/A';
$vencido = $fvencimiento && ( strtotime( $fvencimiento ) < current_time( 'timestamp' ) );

// --- Lógica del QR ---
$encrypted_id = cds_encrypt_user_id( $user_id );
$verification_url = home_url( '/carnet-verify/' . $encrypted_id );
$qr_image_url = defined('QR_SERVICE_URL') ? QR_SERVICE_URL . urlencode( $verification_url ) : '';
?>

<style>
/* Estilos generales del contenedor del carnet */
.carnet-wrapper {
    display: flex;
    flex-direction: column; 
    gap: 20px; 
    justify-content: center;
    align-items: flex-start;
    padding: 0;
    background-color: transparent; 
}

/* Media Query para pantallas grandes: mostrar los dos lados uno al lado del otro */
@media (min-width: 768px) {
    .carnet-wrapper {
        flex-direction: row; 
        align-items: flex-start;
        flex-wrap: wrap; 
    }
}

/* Estilo base para ambos lados del carnet: IMPLEMENTA FONDO DEGRADADO AZUL */
.carnet-lado {
    width: 350px; 
    height: auto; 
    min-height: 250px;
    
    /* ----------------------------------------------- */
    /* CAMBIO: FONDO AZUL CLARO DEGRADADO */
    background: linear-gradient(to bottom right, #f3f9ff, #bbdefb); /* De azul muy claro a azul claro */
    /* ----------------------------------------------- */
    
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    padding: 20px; 
    box-sizing: border-box; 
    font-family: Arial, sans-serif;
    color: #333;
    display: flex;
    flex-direction: column;
    justify-content: space-between; 
    position: relative;
    overflow: hidden; 
}

.carnet-lado::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 10px;
    background-color: #444; 
    border-radius: 0 0 8px 8px; 
}

/* Contenido superior común a ambos lados */
.carnet-top-section {
    display: flex;
    align-items: flex-start; 
    gap: 15px; 
    margin-bottom: 15px;
}

.carnet-logo-grande img {
    width: 150px; 
    height: auto;
    margin-top: 5px; 
}

.carnet-institute-info {
    display: flex;
    flex-direction: column;
    text-align: left;
    flex-grow: 1;
    padding-top: 5px;
}

.carnet-institute-name {
    font-size: 18px; 
    font-weight: bold;
    margin: 0;
    line-height: 1.2;
}

.carnet-institute-slogan {
    font-size: 11px;
    color: #666;
    margin-top: 5px;
    line-height: 1.3;
}

/* ANVERSO del Carnet (Datos del Socio) */
.carnet-anverso {
    align-items: center; 
    justify-content: flex-start; 
    padding-bottom: 30px; 
}
.carnet-anverso .carnet-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100%;
}

.carnet-photo {
    width: 100px; 
    height: 100px;
    border-radius: 5px; 
    overflow: hidden;
    margin: 10px 0 15px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    background-color: #eee;
}

.carnet-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.carnet-data-grid {
    display: grid;
    grid-template-columns: auto 1fr; 
    gap: 5px 15px; 
    width: 100%;
    max-width: 280px; 
    margin: 0 auto; 
}

.carnet-data-grid p {
    margin: 0;
    font-size: 13px;
    color: #555;
    text-align: right; 
    font-weight: normal; 
}

.carnet-data-grid strong {
    margin: 0;
    font-size: 14px;
    font-weight: bold;
    color: #333;
    text-align: left; 
}

/* REVERSO del Carnet (Contacto e Información) */
.carnet-reverso {
    justify-content: space-between; 
    padding-bottom: 30px;
}

.carnet-reverso .carnet-top-section {
    margin-bottom: 15px; 
}

.carnet-contact-area {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-left: 10px;
}

.carnet-contact-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px; 
    color: #333;
    font-weight: 500;
    line-height: 1.3;
}

.carnet-contact-item .icon {
    font-size: 18px; 
    color: #333; 
    line-height: 1;
    width: 20px; 
    text-align: center;
}

/* Bloque QR: Asegurar visibilidad */
.carnet-qr-block {
    text-align: center;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px dashed #eee;
    font-size: 10px;
    color: #999;
    flex-shrink: 0;
}
.carnet-qr-block img {
    width: 80px;
    height: 80px;
    display: block;
    margin: 5px auto;
}
</style>

<div class="carnet-wrapper">
    
    <div class="carnet-lado carnet-anverso">
        <div class="carnet-top-section">
            <div class="carnet-logo-grande">
                <?php if ( $logo_url ) : ?>
                    <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $institute_name ); ?> Logo">
                <?php endif; ?>
            </div>
            <div class="carnet-institute-info">
                <p class="carnet-institute-name"><?php echo esc_html( $institute_name ); ?></p>
            </div>
        </div>

        <div class="carnet-content">
            <div class="carnet-photo">
                <?php if ( $user_image_url ) : ?>
                    <img src="<?php echo esc_url( $user_image_url ); ?>" alt="Foto de <?php echo esc_attr( $nombre_socio ); ?>">
                <?php else : ?>
                    <span style="display:flex; justify-content:center; align-items:center; height:100%; font-size:40px; color:#999;">👤</span>
                <?php endif; ?>
            </div>

            <div class="carnet-data-grid">
                <p>Nombre:</p><strong><?php echo esc_html( $nombre_socio ); ?></strong>
                <p>Tipo Socio:</p><strong><?php echo esc_html( $tipo_socio ); ?></strong> <p>Cédula:</p><strong><?php echo esc_html( $cedula_socio ); ?></strong>
                <p>Vigencia:</p><strong><?php echo esc_html( $fecha_formateada ); ?></strong>
            </div>
        </div>
    </div>

    <div class="carnet-lado carnet-reverso">
        <div class="carnet-top-section">
            <div class="carnet-logo-grande">
                <?php if ( $logo_url ) : ?>
                    <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $institute_name ); ?> Logo">
                <?php endif; ?>
            </div>
            <div class="carnet-institute-info">
                <p class="carnet-institute-name"><?php echo esc_html( $institute_name ); ?></p>
                <p class="carnet-institute-slogan"><?php echo esc_html( $institute_slogan ); ?></p>
            </div>
        </div>

        <div class="carnet-contact-area">
            <div class="carnet-contact-item">
                <span class="icon">✉️</span> <strong><?php echo esc_html( $contact_email ); ?></strong>
            </div>
            <div class="carnet-contact-item">
                <span class="icon">📞</span> <strong><?php echo esc_html( $contact_phone ); ?></strong>
            </div>
            <div class="carnet-contact-item">
                <span class="icon">🌐</span> <strong><?php echo esc_html( $contact_website ); ?></strong>
            </div>
        </div>
        
        <?php if ( $user_id && !empty($qr_image_url) ) : ?>
            <div class="carnet-qr-block">
                <img src="<?php echo esc_url( $qr_image_url ); ?>" alt="Código QR de Verificación">
                Escanee para verificar la vigencia de la membresía.
            </div>
        <?php endif; ?>
    </div>
</div>