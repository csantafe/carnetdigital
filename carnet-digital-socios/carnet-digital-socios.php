<?php
/**
 * Plugin Name: Carnet Digital de Socios PRO (v5.0 - JOIN por EMAIL)
 * Description: Obtiene los datos del carnet, incluida la foto y vigencia, de una DB externa haciendo el JOIN por el campo user_email.
 * Version: 5.0
 * Author: Carlos Santafe
 * License: GPL2
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ===============================================
// INCLUDES Y CONSTANTES
// ===============================================
require_once plugin_dir_path( __FILE__ ) . 'admin/settings-page.php';

// Servicio de QR Confirmado y estable para desarrollo.
define('QR_SERVICE_URL', 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=');
// Clave secreta para encriptar la verificación (¡CAMBIA ESTA CLAVE!)
define('CDS_SECRET_KEY', 'TuClaveSecretaParaEncriptacion12345'); 


// ===============================================
// FUNCIÓN PRINCIPAL: OBTENER DATOS DEL SERVIDOR EXTERNO
// ===============================================
function cds_get_external_user_data( $user_id_wp ) {
    $current_wp_user = get_userdata( $user_id_wp );
    if ( ! $current_wp_user ) return false;

    // Obtener las credenciales y el mapeo de campos
    $host = get_option('cds_db_host');
    $db_name = get_option('cds_db_name');
    $user = get_option('cds_db_user');
    $password = get_option('cds_db_password');
    $table = get_option('cds_db_table');
    
    // Mapeo de Identificación y Datos
    $map_email_db = get_option('cds_map_email_db');
    $map_cedula_db = get_option('cds_map_cedula_db');
    $map_nombre_col = get_option('cds_map_nombre_col');
    $map_apellidos_col = get_option('cds_map_apellidos_col');
    $map_image = get_option('cds_map_user_image');
    $map_fvencimiento = get_option('cds_map_fvencimiento');
    $map_tipo_socio = get_option('cds_map_tipo_socio');
    
    // 1. NORMALIZACIÓN DE LA BÚSQUEDA EN PHP: Convertimos el email de WP a minúsculas
    $search_value = strtolower(trim($current_wp_user->user_email)); 

    if ( empty($host) || empty($db_name) || empty($user) || empty($table) || empty($map_email_db) ) {
        return new WP_Error( 'db_error', 'Credenciales de conexión o mapeo de EMAIL incompletos en Ajustes.' );
    }

    $db = null;
    try {
        $db = new mysqli($host, $user, $password, $db_name, 3306);
    } catch (\Throwable $th) {
        return new WP_Error( 'db_conn_error_php', 'Error de conexión (PHP): ' . $th->getMessage() );
    }

    if ($db->connect_error) {
        $error_message = 'Fallo en la conexión MySQL: ' . $db->connect_error;
        return new WP_Error( 'db_conn_error_mysql', $error_message );
    }
    
    // 2. NORMALIZACIÓN DE LA CONSULTA SQL: Usamos LOWER() en la columna de la DB externa
    // Esto asegura que la búsqueda sea case-insensitive (insensible a mayúsculas) y que el JOIN funcione.
    $query = "SELECT 
        CONCAT_WS(' ', {$map_nombre_col}, {$map_apellidos_col}) AS nombre_completo,
        {$map_image}, 
        {$map_fvencimiento},
        {$map_tipo_socio},
        {$map_cedula_db} AS cedula_socio
        FROM {$table} 
        WHERE LOWER({$map_email_db}) = ?"; // <-- CLAVE: Búsqueda en minúsculas forzada
    
    $stmt = $db->prepare($query);
    if ($stmt === false) {
         $error = 'Error al preparar la consulta (verifique los nombres de las columnas en el Mapeo): ' . $db->error;
         $db->close();
         return new WP_Error( 'db_query_error', $error );
    }
    
    // Ejecutar consulta (usando el valor normalizado)
    $stmt->bind_param("s", $search_value);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    $stmt->close();
    $db->close();

    if ($data) {
        // Devolver los datos con claves estandarizadas
        return [
            'nombre_completo' => $data['nombre_completo'], 
            'cedula_socio' => $data['cedula_socio'], 
            'user_image_url' => $data[$map_image], 
            'fvencimiento' => $data[$map_fvencimiento],
            'tipo_socio' => $data[$map_tipo_socio],
        ];
    }

    return false; // Datos del socio no encontrados (si llega aquí, el JOIN falló)
}


// ===============================================
// CRON JOB Y LÓGICA DE USUARIO (MANTENIMIENTO DE ESTRUCTURA)
// ===============================================

function cds_activation() {
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'cds_activation' );

function cds_deactivation() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'cds_deactivation' );

function cds_remove_user_carnet_fields() {}
remove_action( 'show_user_profile', 'cds_add_user_carnet_fields' );
remove_action( 'edit_user_profile', 'cds_add_user_carnet_fields' );
remove_action( 'personal_options_update', 'cds_save_user_carnet_fields' );
remove_action( 'edit_user_profile_update', 'cds_save_user_carnet_fields' );


// ===============================================
// INTEGRACIÓN CON EL MENÚ "MI CUENTA" (WOOCOMMERCE)
// ===============================================

// CÓDIGO DE INTEGRACIÓN DE MENÚ (CRUCIAL PARA LA VISIBILIDAD)
function cds_add_carnet_endpoint() {
    add_rewrite_endpoint( 'carnet-digital', EP_PAGES );
}
add_action( 'init', 'cds_add_carnet_endpoint' );

function cds_carnet_query_vars( $vars ) {
    $vars[] = 'carnet-digital';
    return $vars;
}
add_filter( 'query_vars', 'cds_carnet_query_vars' );

function cds_add_carnet_link( $items ) {
    $logout = $items['customer-logout'];
    unset( $items['customer-logout'] );
    
    $items['carnet-digital'] = __( 'Mi Carnet', 'carnet-digital-socios' );
    $items['customer-logout'] = $logout;
    return $items;
}
add_filter( 'woocommerce_account_menu_items', 'cds_add_carnet_link' );

function cds_carnet_content() {
    if ( ! is_user_logged_in() ) {
        echo '<p>' . __( 'Necesitas iniciar sesión para ver tu carnet.', 'carnet-digital-socios' ) . '</p>';
        return;
    }
    include_once plugin_dir_path( __FILE__ ) . 'includes/carnet-template.php';
}
add_action( 'woocommerce_account_carnet-digital_endpoint', 'cds_carnet_content' );


// ===============================================
// CÓDIGO QR Y VERIFICACIÓN PÚBLICA (Se mantiene igual)
// ===============================================

function cds_encrypt_user_id( $user_id ) {
    $data = $user_id . '|' . time();
    return base64_encode( $data . CDS_SECRET_KEY );
}

function cds_decrypt_user_id( $encrypted_id ) {
    $decrypted = base64_decode( $encrypted_id );
    
    if ( strpos( $decrypted, CDS_SECRET_KEY ) === false ) {
        return false;
    }
    
    $parts = explode('|', str_replace(CDS_SECRET_KEY, '', $decrypted));
    $user_id = intval($parts[0]);

    if ($user_id > 0) {
        return $user_id;
    }
    return false;
}

function cds_add_verification_endpoint() {
    add_rewrite_rule( '^carnet-verify/([^/]*)/?$', 'index.php?cds_verify=$matches[1]', 'top' );
}
add_action( 'init', 'cds_add_verification_endpoint' );

function cds_verification_query_vars( $vars ) {
    $vars[] = 'cds_verify';
    return $vars;
}
add_filter( 'query_vars', 'cds_verification_query_vars' );

function cds_verification_template() {
    $encrypted_id = get_query_var( 'cds_verify' );
    
    if ( $encrypted_id ) {
        cds_display_verification_result( $encrypted_id );
        exit;
    }
}
add_action( 'template_redirect', 'cds_verification_template' );

function cds_display_verification_result( $encrypted_id ) {
    $user_id = cds_decrypt_user_id( $encrypted_id );
    $valid = false;
    $message = 'Carnet Inválido o Código Corrupto';
    $user_image_url = ''; // Variable para la URL de la foto

    if ( $user_id ) {
        // Obtener datos del usuario de la DB externa
        $user_data = cds_get_external_user_data( $user_id );
        
        if ( is_wp_error( $user_data ) ) {
             $message = 'ERROR: No se pudo conectar a la DB externa para verificar el carnet. Verifique la configuración.';
        } elseif ($user_data) {
            
            $message = 'Socio: ' . $user_data['nombre_completo'] . ' (Cédula: ' . $user_data['cedula_socio'] . ')';
            $fvencimiento = $user_data['fvencimiento'];
            $user_image_url = $user_data['user_image_url']; // <-- Obtenemos la URL de la foto
            
            // Verificar la vigencia
            if ( $fvencimiento && strtotime( $fvencimiento ) >= current_time( 'timestamp' ) ) {
                $valid = true;
                $status = 'VIGENTE';
                $expiry_text = 'Vence: ' . date_i18n( get_option( 'date_format' ), strtotime( $fvencimiento ) );
            } else {
                $status = 'VENCIDO';
                $expiry_text = 'Vencimiento: ' . ( $fvencimiento ? date_i18n( get_option( 'date_format' ), strtotime( $fvencimiento ) ) : 'No Asignado' );
            }
        }
    }

    // Estilo básico para la página de verificación
    ?>
    <!DOCTYPE html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo( 'charset' ); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Verificación de Carnet</title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background-color: #f4f4f4; }
            .verification-box { 
                background-color: #fff; 
                padding: 30px; 
                border-radius: 10px; 
                box-shadow: 0 0 10px rgba(0,0,0,0.1); 
                display: inline-block; 
                max-width: 400px;
                width: 90%;
            }
            .photo-display {
                width: 120px;
                height: 120px;
                border-radius: 5px;
                overflow: hidden;
                margin: 0 auto 20px;
                border: 3px solid #ddd;
                background-color: #eee;
                display: flex;
                justify-content: center;
                align-items: center;
            }
            .photo-display img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            .status-valid { color: white; background-color: #28a745; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 1.5em; margin-bottom: 20px; }
            .status-expired { color: white; background-color: #dc3545; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 1.5em; margin-bottom: 20px; }
            .status-invalid { color: white; background-color: #6c757d; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 1.5em; margin-bottom: 20px; }
            h1 { font-size: 1.5em; margin-bottom: 5px; }
            p { font-size: 1.1em; color: #555; }
        </style>
    </head>
    <body>
        <div class="verification-box">
            <?php if ( $user_data && !is_wp_error($user_data) ) : ?>
                <div class="photo-display">
                    <?php if ( !empty($user_image_url) ) : ?>
                        <img src="<?php echo esc_url($user_image_url); ?>" alt="Foto del Socio">
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>
                </div>

                <div class="status-<?php echo $valid ? 'valid' : 'expired'; ?>">
                    <?php echo $valid ? 'VIGENTE' : 'VENCIDO'; ?>
                </div>
                
                <h1><?php echo esc_html( $message ); ?></h1>
                <p><strong>Estado:</strong> <?php echo esc_html( $expiry_text ); ?></p>
                <p style="margin-top: 15px; font-size: 0.9em; color: #999;">Verificado por <?php echo esc_html( get_bloginfo('name') ); ?></p>

            <?php else : // Fallo de datos o código corrupto ?>
                <div class="status-invalid">ERROR DE VERIFICACIÓN</div>
                <h1><?php echo esc_html( $message ); ?></h1>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
}