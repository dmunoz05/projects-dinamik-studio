<?php

// Registro del endpoint personalizado para tipos de crédito 2
function custom_api_types_credit_four()
{
    register_rest_route(
        'custom-api/v1',
        '/credit-types-four',
        array(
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
    // Verificar el token de acceso
    $token = $request->get_header('Authorization');

    // Comparar el token con un valor específico (en este caso, "mi_token_especial")
    if ($token === 'yXm5O-VbEMYMYw43pgK2Pz8R2N=CKLMmeEC?OQBhXHybD9miuA/SrIIypUdypsQMD=SduN1q=!niYLF2TCtdwOtSgxm?Mm4gyuLj8eXHp50m0DRl9QDZMnRzlVR-mDh-ZaurlVB1z72bq8QU3gYok0hDH-oEZxP-TebtC?i9I9l=cd70gKenv8I4vFt3Vr3xtFhf?vif0HPASfiv04lIUnzXXbARdCfBeDv1pTTuknstyo-MsOLyL01X3bMNTr2T') {
        // Token válido, procede con la consulta y respuesta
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

        return $registros;
    } else {
        // Token inválido, responder con un error de acceso no autorizado
        $error_response = array("message" => "Acceso denegado");
        return rest_ensure_response($error_response)->set_status(401);
    }
}


?>