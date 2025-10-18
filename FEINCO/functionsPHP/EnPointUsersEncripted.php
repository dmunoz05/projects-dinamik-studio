<?php


// Registro del endpoint personalizado para users excel
function custom_api_load_users_excel()
{
    register_rest_route(
        'custom-api/v1',
        '/users_excel_credit',
        array(
            'methods' => 'GET',
            'callback' => 'custom_api_get_users_excel',
        )
    );
}
add_action('rest_api_init', 'custom_api_load_users_excel');

// Encriptar data
function encrypt_data($data, $encryption_key)
{
    // $cipher = "aes-128-cbc";
    // $iv_length = openssl_cipher_iv_length($cipher);
    // $iv = openssl_random_pseudo_bytes($iv_length);
    // $encrypted_data = openssl_encrypt($data, $cipher, $encryption_key, 0, $iv);
    // return base64_encode($iv . $encrypted_data);


    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($payload, 'aes-256-cbc', $key, 0, $iv);
    return base64_encode($encrypted . '::' . $iv);
}

// function encrypt_data($data, $encryption_key)
// {
//     // Selecciona el cifrado y modo de operación
//     $cipher = "aes-128-cbc";

//     // Genera un IV (vector de inicialización) aleatorio
//     $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($cipher));

//     // Cifra los datos utilizando openssl_encrypt
//     $encrypted_data = openssl_encrypt($data, $cipher, $encryption_key, OPENSSL_RAW_DATA, $iv);

//     // Combina el IV y los datos cifrados
//     $ciphertext = $iv . $encrypted_data;

//     // Convierte la cadena en formato base64 para su transporte
//     $base64Encoded = base64_encode($ciphertext);

//     return $base64Encoded;
// }



// Encriptar data
// function encrypt_data($data, $encryption_key)
// {
//     $cipher = "aes-256-cbc";
//     $iv_length = openssl_cipher_iv_length($cipher);
//     $iv = openssl_random_pseudo_bytes($iv_length);
//     $encrypted_data = openssl_encrypt($data, $cipher, $encryption_key, 0, $iv);

//     // Combina el IV con los datos cifrados
//     $ivAndEncryptedData = $iv . $encrypted_data;

//     // Convierte la combinación en una cadena base64
//     $base64Encoded = base64_encode($ivAndEncryptedData);

//     return $base64Encoded;
// }



function custom_api_get_users_excel($request)
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_credit';

    $sql = "SELECT * FROM $tabla";

    // Consulta los registros de la base de datos
    $registros = $wpdb->get_results($sql);

    // Convierte los datos a JSON
    $data_json = json_encode($registros);

    // Encripta los datos
    $encryption_key = 'XBUg4atMeU=tDHFk9VFRCChrP5?epdTw8-l?=ByM9VJvhKv81rNroon?CE8Di1eSiTcf7IDukr!kAFRLOvVzmFEHAJjRc9DL!0Sy3yhY1hg=ub2ZmpbABtUCxE3k?mgg'; // Reemplaza con tu clave de cifrado
    $encrypted_data = encrypt_data($data_json, $encryption_key);

    // Devuelve los datos encriptados en formato JSON
    $response = rest_ensure_response(array('data' => $encrypted_data));

    // Resto del código para las cabeceras CORS y otros encabezados...

    return $response;
}


?>