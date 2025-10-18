<?php 

// Registro del endpoint personalizado para tipos de crédito 2
function custom_api_types_credit_four()
{
    register_rest_route('custom-api/v1', '/credit-types-four', array(
        'methods' => 'GET',
        'callback' => 'custom_api_get_types_credit_four',
        'permission_callback' => 'custom_api_check_authentication_credits',
    	)
    );
}
add_action('rest_api_init', 'custom_api_types_credit_four');

// Función de devolución de llamada para el endpoint personalizado
function custom_api_get_types_credit_four($request)
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'type_credit_dates';

    $sql = "SELECT * FROM $tabla";

    // Consulta los registros de la base de datos
    $registros = $wpdb->get_results($sql);

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);

    // Agregar cabeceras CORS    
    $response->header('Access-Control-Allow-Origin', 'https://feinco.com.co');
    $response->header('Access-Control-Allow-Methods', 'GET');
    $response->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept');

    return $response;
}

function custom_api_check_authentication_credits() {
    $username = sanitize_text_field($_SERVER['PHP_AUTH_USER']);
    $password = sanitize_text_field($_SERVER['PHP_AUTH_PW']);

    // Verifica las credenciales personalizadas
    if ($username === 'feincoAuth' && $password === 'ancPu19_2qKA=') {
        return true; // Autenticación exitosa
    } else {
        return new WP_Error('rest_forbidden', esc_html__('Credenciales inválidas.'), array('status' => 401));
    }
}

function custom_api_check_authentication_credits_($request)
{
    $authorization = $request->get_header('Authorization');

    if (strpos($authorization, 'Basic ') === 0) {
        $base64Credentials = substr($authorization, 6); // Eliminar "Basic " del encabezado

        // Decodificar las credenciales Base64
        $credentials = base64_decode($base64Credentials);

        // Dividir las credenciales en username y password
        list($username, $password) = explode(':', $credentials);

        // Verificar las credenciales
        if ($username === 'feincoAuth' && $password === 'ancPu19_2qKA=') {
            return true; // Autenticación exitosa
        }
    }

    return new WP_Error('rest_forbidden', esc_html__('Credenciales inválidas.'), array('status' => 401));
}


?>