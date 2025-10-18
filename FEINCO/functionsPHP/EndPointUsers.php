<?php

// Registro del endpoint personalizado para users excel
function custom_api_load_users()
{
    register_rest_route(
        'custom-api/v1',
        '/users',
        array(
            'methods' => 'GET',
            'callback' => 'custom_api_get_users',
        )
    );
}
add_action('rest_api_init', 'custom_api_load_users');

// Función de devolución de llamada para el endpoint personalizado
function custom_api_get_users($request)
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_credit';

    $sql = "SELECT * FROM $tabla";

    // Consulta los registros de la base de datos
    $registros = $wpdb->get_results($sql);

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);

    // Agregar cabeceras CORS    
    $response->header('Access-Control-Allow-Origin', 'https://feinco.com.co');
    $response->header('Access-Control-Allow-Methods', 'GET');
    $response->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept');

    // Evitar el almacenamiento en caché en el navegador
    $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    $response->header('Pragma', 'no-cache');

    // Indicar que el contenido no debe ser interpretado como algo que se debe mostrar
    $response->header('X-Content-Type-Options', 'nosniff');

    return $response;
}



/*******************/
function custom_api_check_authentication()
{
    $username = sanitize_text_field($_SERVER['PHP_AUTH_USER']);
    $password = sanitize_text_field($_SERVER['PHP_AUTH_PW']);

    // Verifica las credenciales personalizadas
    if ($username === 'feincoAuth' && $password === 'ancPu19_2qKA=') {
        return true; // Autenticación exitosa
    } else {
        return new WP_Error('rest_forbidden', esc_html__('Credenciales inválidas.'), array('status' => 401));
    }
}

?>