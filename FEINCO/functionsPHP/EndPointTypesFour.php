<?php


// Registro del endpoint personalizado para tipos de crédito 2
function custom_api_types_credit_excel()
{
    register_rest_route(
        'custom-api/v1',
        '/credit-types-excel',
        array(
            'methods' => 'GET',
            'callback' => 'custom_api_get_types_credit_excel',
        )
    );
}
add_action('rest_api_init', 'custom_api_types_credit_excel');

// Función de devolución de llamada para el endpoint personalizado
function custom_api_get_types_credit_excel($request)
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

    // Evitar el almacenamiento en caché en el navegador
    $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    $response->header('Pragma', 'no-cache');

    // Indicar que el contenido no debe ser interpretado como algo que se debe mostrar
    $response->header('X-Content-Type-Options', 'nosniff');
    return $response;
}



?>