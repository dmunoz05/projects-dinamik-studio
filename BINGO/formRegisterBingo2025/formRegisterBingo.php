<?php
/*
Plugin Name: Form register users Bingo
Plugin URI: http://www.wordpress.org
Description: Plugin para registro de usuarios desde formulario con carga de usuario desde excel
Author: Daniel Muñoz
Version: 1.0
Author URI: https://dmunozholguin.com
*/

//Evitar acceso directo al archivo
if (!defined('ABSPATH')) {
    exit;
}

//Require the autoloader for Email
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

//Función de activación del plugin
function form_register_users_activation()
{
    //Crea la tabla en la base de datos si no existe
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';
    $tablaAdmin = $wpdb->prefix . 'user_admin_register';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $tabla (
          id INT NOT NULL AUTO_INCREMENT,
          name_user VARCHAR(100) NOT NULL,
          document VARCHAR(15) NOT NULL,
          mail VARCHAR(100)NOT NULL,
          phone VARCHAR(20) NOT NULL,
          is_register INT,
          date_register VARCHAR(20) NOT NULL,
          PRIMARY KEY (id)
        ) $charset_collate;

        CREATE TABLE $tablaAdmin (
            id INT NOT NULL AUTO_INCREMENT,
            password_admin VARCHAR(200) NOT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    //Insert values in table admin
    $insert_params = "INSERT INTO $tablaAdmin
    (password_admin)
    VALUES('42Yq1=q76qTOuKBzQ9*K*pJx0mtj}Xh2u0(am5YR*W:[PI.0a');";
    $wpdb->query($insert_params);
}
register_activation_hook(__FILE__, 'form_register_users_activation');


//Funcion de desactivacion del plugin
function form_register_users_desactivate()
{
    //Elimina la tabla de la base de datos si existe
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';
    $tablaAdmin = $wpdb->prefix . 'user_admin_register';
    $sql = "DROP TABLE IF EXISTS $tabla;";
    $sqlAdmin = "DROP TABLE IF EXISTS $tablaAdmin;";
    $wpdb->query($sql);
    $wpdb->query($sqlAdmin);
}
register_deactivation_hook(__FILE__, 'form_register_users_desactivate');

// Función para agregar una página en el menú de administración
function form_register_users_menu()
{
    add_menu_page(
        'Form register users bingo', // Título de la página
        'Form Register Users Bingo', // Título del menú
        'manage_options', // Capacidad requerida para acceder a la página
        'form-register-users', // Slug de la página
        'form_register_users_page', // Función que muestra el contenido de la página
        'dashicons-admin-users', // Icono del menú
        30 // Posición del menú
    );
}
add_action('admin_menu', 'form_register_users_menu');


// Función para mostrar la página de administración del plugin
function form_register_users_page()
{
    // Carga el archivo de vista de la página
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';


    // Procesar nuevo registro
    if (isset($_POST['mi_plugin_excel_bingo_submit'])) {

        // Verifica que se haya subido el archivo
        if ($_FILES['archivo_excel']['error'] === UPLOAD_ERR_OK) {

            // Validación de la extensión del archivo
            $extension = pathinfo($_FILES['archivo_excel']['name'], flags: PATHINFO_EXTENSION);
            if ($extension != 'xlsx' && $extension != 'xls') {
                // Mostrar el mensaje de error
                echo 'El archivo debe ser un archivo Excel (.xlsx o .xls)<br>';

                // Renderizar el botón
                echo '<form method="post" action="">';
                echo '<button type="submit" name="redirect">OK</button>';
                echo '</form>';

                // Si el botón es presionado
                if (isset($_POST['redirect'])) {
                    // Obtener el host directamente desde la variable de servidor
                    $host = $_SERVER['HTTP_HOST'];
                    $redirect_url = "https://$host/wp-admin/admin.php?page=form-register-users";

                    // Redirigir
                    header("Location: $redirect_url");
                    exit; // Detener la ejecución posterior
                }
                return; // Detener el proceso si el archivo no es válido
            }

            // Procesar eliminación de registros antes de insert (SI EXISTEN)
            $registros = $wpdb->get_var("SELECT COUNT(*) FROM $tabla");

            if ($registros > 0) {
                // Si hay registros en la tabla, procedemos con la eliminación de todos los registros
                $wpdb->query("DELETE FROM $tabla");
            }

            // Incluye la librería PHPExcel
            require_once __DIR__ . '/vendor/autoload.php';

            // Obtiene el nombre temporal del archivo subido
            $archivo_temporal = $_FILES['archivo_excel']['tmp_name'];

            // Carga el archivo Excel usando PHPExcel
            try {
                $objPHPExcel = \PhpOffice\PhpSpreadsheet\IOFactory::load($archivo_temporal);
            } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
                echo 'Error al cargar el archivo: ', $e->getMessage();
                return;
            }

            // Selecciona la primera hoja del archivo Excel
            $hoja = $objPHPExcel->getActiveSheet();

            $primer_fila = true; // Variable para indicar si es la primera fila del archivo

            foreach ($hoja->getRowIterator() as $fila) {
                $celdas = $fila->getCellIterator();
                $celdas->setIterateOnlyExistingCells(false); // Incluye celdas vacías

                // Saltar la primera fila (encabezados de columnas)
                if ($primer_fila) {
                    $primer_fila = false;
                    continue;
                }

                // Aquí se procesa cada celda de la fila y guardar los datos en la base de datos
                $datos_fila = array();
                foreach ($celdas as $celda) {
                    $datos_fila[] = $celda->getValue();
                }

                $name_user = $datos_fila[0];
                $document =  $datos_fila[1];
                $mail = $datos_fila[2];
                $phone = $datos_fila[3];
                $is_register = 0;
                $date_register = "";

                $wpdb->insert(
                    $tabla,
                    array(
                        'name_user' => $name_user,
                        'document' => $document,
                        'mail' => $mail,
                        'phone' => $phone,
                        'is_register' => $is_register,
                        'date_register' => $date_register
                    ),
                    array('%s', '%s', '%s', '%s', '%d', '%s')
                );
            }
        } else {
            echo 'Error al subir el archivo';
        }
    }

    //Obtener los registos de la base de datos
    $registros = $wpdb->get_results("SELECT * FROM $tabla");
?>

    <style>
        .div-content-row-inputs {
            display: flex;
            flex-direction: row;
            justify-content: space-around;
        }

        .input-styles {
            border: #000 1px solid;
            border-radius: 10px;
            height: 1rem;
            width: 10rem;
            padding: 0.3rem;
        }

        .div-content-card-complete {
            height: 100%;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 1rem;
        }

        .div-content-card-add {
            cursor: pointer;
            height: 100%;
            width: 100%;
            display: flex;
            justify-content: start;
            align-items: center;
            margin-top: 1rem;
        }

        .div-card-content-elements {
            background: #fff;
            height: fit-content;
            width: 95%;
            border: 1px solid;
            border-radius: 25px;
            padding: 10px;
        }

        .total-rows {
            height: auto;
            width: 100%;
            margin: 1rem;
            position: relative;
        }

        .total-rows-two {
            height: auto;
            width: auto;
            margin: 1rem;
            position: relative;
            display: flex;
            justify-content: space-around;
        }

        .first-rows {
            display: flex;
            justify-content: center;
            text-align: center;
        }

        .h1-agregar-card {
            font-family: Arial, Helvetica, sans-serif;
            font-weight: 700;
            font-size: 24px;
            color: #000;
        }

        .grid-inputs {
            display: grid;
            place-items: start;
        }

        .textarea-style {
            border: #000 1px solid;
            border-radius: 10px;
            height: auto;
            width: 30rem;
            padding: 0.5rem;
        }

        .textarea-style-description {
            border: #000 1px solid;
            border-radius: 10px;
            height: auto;
            width: 75rem;
            padding: 0.5rem;
        }

        .text-labels {
            font-size: 18px;
            font-weight: 500;
            font-family: Arial, Helvetica, sans-serif;
            letter-spacing: normal;
            line-height: 1.5;
            color: #000;
        }

        .div-content-button {
            display: flex;
            justify-content: center;
        }

        .btn_update {
            cursor: pointer;
            color: #fff;
            padding: 0.3rem;
            width: 10rem;
            border-radius: 10px;
            border: none;
            background: #2271b1;
        }

        .card-add-cards {
            display: none;
        }

        .card-add-cards.display {
            display: block;
        }

        .card-edit-cards.display {
            display: block;
        }

        .btn_add_card {
            cursor: pointer;
            color: #2271b1;
            padding: 0.3rem;
            width: 10rem;
            border-radius: 10px;
            border: 1px solid #2271b1;
            background: transparent;
        }

        .wp-list-table {
            display: block;
            width: fit-content;
        }

        .wp-list-table.display {
            display: none;
        }

        .novisible {
            display: none;
        }

        .h2-title {
            padding: 0.5rem 0;
        }
    </style>

    <div class="div-content-card-add">
        <input class="btn_add_card" type="submit" value="Actualizar archivo">
    </div>

    <div class="div-content-card-complete card-add-cards">
        <div class="div-card-content-elements">
            <div class="first-rows">
                <h1 class="h1-agregar-card">
                    Subir archivo
                </h1>
            </div>

            <form method="post" enctype="multipart/form-data">
                <div class="total-rows">
                    <div class="div-content-row-inputs">
                        <input type="file" name="archivo_excel" id="archivo_excel">
                        <input type="submit" value="Cargar archivo" name="mi_plugin_excel_bingo_submit"
                            id="mi_plugin_excel_bingo_submit">
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Shorcodes -->
    <h2>Shorcodes para renderizado</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>Shorcode formulario</th>
                <th>Shorcode usuario admin</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input style="width: 14rem;" type="text" value="[form_user_shortcode]" readonly></td>
                <td><input style="width: 14rem;" type="text" value="[user_admin_shortcode]" readonly></td>
            </tr>
        </tbody>
    </table>

    <!-- Tabla con los registros existentes -->
    <h2 class="h2-title">Registros Existentes</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>Nombre completo</th>
                <th>Identificación</th>
                <th>Email</th>
                <th>Contacto</th>
                <th>¿Se ha registrado?</th>
                <th>Fecha registro</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($registros as $registro) { ?>
                <tr>
                    <td>
                        <?php echo $registro->name_user; ?>
                    </td>
                    <td>
                        <?php echo $registro->document; ?>
                    </td>
                    <td>
                        <?php echo $registro->mail; ?>
                    </td>
                    <td>
                        <?php echo $registro->phone; ?>
                    </td>
                    <td>
                        <?php if ($registro->is_register == 0) {
                            echo "No";
                        } else {
                            echo "Si";
                        } ?>
                    </td>
                    <td>
                        <?php echo $registro->date_register; ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <script>
        var cardAddCard = document.querySelector(".card-add-cards");
        var btnAddCard = document.querySelector(".btn_add_card");

        btnAddCard.addEventListener("click", function() {
            cardAddCard.classList.toggle("display");
            let cardEditCard = document.querySelector(".card-edit-cards");

            if (cardEditCard) {
                cardEditCard.remove();
            }
        });
    </script>

<?php
}




/************************************ BACKEND ************************************/


/*** METHODS GET ***/


// Get all register users
function getAllRegister()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/get_users_registers/',
        array(
            'methods' => 'GET',
            'callback' => 'getAllRegistersFunction'
        )
    );
}
add_action('rest_api_init', 'getAllRegister');


function getAllRegistersFunction()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';

    $sql = $wpdb->prepare("SELECT * FROM $tabla");

    // Consulta los registros de la base de datos
    $registros = $wpdb->get_results($sql);

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);

    // Agregar cabeceras CORS
    $response->header('Access-Control-Allow-Origin', '*');
    $response->header('Access-Control-Allow-Methods', 'GET');
    $response->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept');

    return $response;
}

// Validate if a user is exists in excel
function validateAnUserRegister()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/user_exists/',
        array(
            'methods' => 'POST',
            'callback' => 'validateAnUserRegisterFunction'
        )
    );
}
add_action('rest_api_init', 'validateAnUserRegister');
function validateAnUserRegisterFunction($request)
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';

    $document = $request->get_param('document');

    $sql = $wpdb->prepare("SELECT * FROM $tabla WHERE document = %s", $document);

    // Consulta los registros de la base de datos
    $registros = $wpdb->get_results($sql);

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);

    // Agregar cabeceras CORS
    $response->header('Access-Control-Allow-Origin', '*');
    $response->header('Access-Control-Allow-Methods', 'POST');
    $response->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept');

    return $response;
}


// Validate users no registers
function validateUsersNoRegister()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/validate_users_no_registers/',
        array(
            'methods' => 'GET',
            'callback' => 'validateUsersNoRegisterFunction'
        )
    );
}
add_action('rest_api_init', 'validateUsersNoRegister');
function validateUsersNoRegisterFunction()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';
    $is_register = 0;

    $sql = $wpdb->prepare("SELECT * FROM $tabla WHERE is_register = %d", $is_register);

    // Consulta los registros de la base de datos
    $registros = $wpdb->get_results($sql);

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);

    // Agregar cabeceras CORS
    $response->header('Access-Control-Allow-Origin', '*');
    $response->header('Access-Control-Allow-Methods', 'GET');
    $response->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept');

    return $response;
}


// Validate users registers
function validateUsersRegister()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/validate_users_registers/',
        array(
            'methods' => 'GET',
            'callback' => 'validateUsersRegisterFunction'
        )
    );
}
add_action('rest_api_init', 'validateUsersRegister');
function validateUsersRegisterFunction()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';
    $is_register = 1;

    $sql = $wpdb->prepare("SELECT COUNT(*) AS count FROM $tabla WHERE is_register = $is_register");
    $registros = $wpdb->get_results($sql);

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);

    // Agregar cabeceras CORS
    $response->header('Access-Control-Allow-Origin', '*');
    $response->header('Access-Control-Allow-Methods', 'GET');
    $response->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept');
    // $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    // $response->header('Pragma', 'no-cache');
    // $response->header('Expires', '0');

    return $response;
}

// Validate users registers
function getAllUsersRegister()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/get_validate_users_registers/',
        array(
            'methods' => 'GET',
            'callback' => 'getAllUsersRegisterFunction'
        )
    );
}
add_action('rest_api_init', 'getAllUsersRegister');
function getAllUsersRegisterFunction()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';
    $is_register = 1;

    $registros = $wpdb->get_results("SELECT name_user, document, mail, phone, date_register FROM $tabla WHERE is_register = $is_register");

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);

    // Agregar cabeceras CORS
    $response->header('Access-Control-Allow-Origin', '*');
    $response->header('Access-Control-Allow-Methods', 'GET');
    $response->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept');

    return $response;
}

//Update field register
function updateFieldRegister()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/update_field_register/',
        array(
            'methods' => 'POST',
            'callback' => 'updateFieldRegisterFunction'
        )
    );
}
add_action('rest_api_init', 'updateFieldRegister');
function updateFieldRegisterFunction($request)
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_register';

    $name_user = $request->get_param('name_user');
    $mail = $request->get_param('mail');
    $phone = $request->get_param('phone');
    $document = $request->get_param('document');
    $date_register = $request->get_param('date_register');

    //Actualizar registro
    $sql = $wpdb->prepare("UPDATE $tabla SET is_register = 1, name_user = %s, date_register = %s, mail = %s, phone = %s WHERE document = %s", $name_user, $date_register, $mail, $phone, $document);
    $wpdb->query($sql);

    // Verificar si se actualizó correctamente
    $updated_rows = $wpdb->rows_affected;

    if ($updated_rows <= 0) {
        return new WP_Error('update_failed', 'No se actualizo el registro', array('status' => 500));
    }

    //Buscar usuario a actualizar
    $sqlUser = $wpdb->prepare("SELECT * FROM $tabla WHERE document = %s AND mail = %s", $document, $mail);
    $user = $wpdb->get_results($sqlUser);

    $response_data = array(
        'message' => 'Registro ingresado exitosamente',
        'user' => $user
    );

    return rest_ensure_response($response_data);
}


//Searh password admin
function searchPasswordAdmin()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/search_password_admin/',
        array(
            'methods' => 'POST',
            'callback' => 'searchPasswordAdminFunction'
        )
    );
}
add_action('rest_api_init', 'searchPasswordAdmin');

function searchPasswordAdminFunction($request)
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'user_admin_register';

    $params = $request->get_json_params();

    $sql = $wpdb->prepare("SELECT id FROM $tabla WHERE password_admin = %s", $params['password']);

    // Consulta los registros de la base de datos
    $registros = $wpdb->get_results($sql);

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);

    // Agregar cabeceras CORS
    $response->header('Access-Control-Allow-Origin', '*');
    $response->header('Access-Control-Allow-Methods', 'POST');
    $response->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept');

    return $response;
}



// Send Email
function sendEmail()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/send/mail/',
        array(
            'methods' => 'POST',
            'callback' => 'custom_api_post_send_mail'
        )
    );
}
add_action('rest_api_init', 'sendEmail');

function custom_api_post_send_mail($request)
{
    global $wpdb;
    $params = $request->get_json_params();

    // Cargar la librería PHPMailer
    require 'vendor/autoload.php';

    // Configuración del correo
    $mail = new PHPMailer();

    if (isset($params['to_name'], $params['to_mail'], $params['subject'], $params['message'], $params['time'])) {
        $to_name = sanitize_text_field($params['to_name']);
        $to_mail = sanitize_text_field($params['to_mail']);
        $subject = sanitize_text_field($params['subject']);
        $message = sanitize_text_field($params['message']);
        $time = sanitize_text_field($params['time']);

        try {
            $mail->isSMTP();
            $mail->SMTPAuth   = true;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;

            $mail->Host       = "smtp.hostinger.com";
            $mail->Port       = "465";
            $mail->Username   = "colmedica@bingocolmedica2025.com";
            $mail->Password   = "eM&/f+2g0";
            $title_mail       = "Registro Bingo Colmédica";

            // Configurar destinatario y asunto
            $mail->setFrom($mail->Username, $title_mail);
            $mail->addAddress($to_mail, $to_name);
            $mail->Subject = $subject;

            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';

            // Construir el cuerpo del correo
            $mail->isHTML(true);
            $mail->Body = '
                <!doctype html>
                <html xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
                    <head>
                        <!-- NAME: 1 COLUMN -->
                        <!--[if gte mso 15]>
                        <xml>
                            <o:OfficeDocumentSettings>
                            <o:AllowPNG/>
                            <o:PixelsPerInch>96</o:PixelsPerInch>
                            </o:OfficeDocumentSettings>
                        </xml>
                        <![endif]-->
                        <meta charset="UTF-8">
                        <meta http-equiv="X-UA-Compatible" content="IE=edge">
                        <meta name="viewport" content="width=device-width, initial-scale=1">
                        <title>*|MC:SUBJECT|*</title>
                        
                    <style type="text/css">
                        p{
                            margin:10px 0;
                            padding:0;
                        }
                        table{
                            border-collapse:collapse;
                        }
                        h1,h2,h3,h4,h5,h6{
                            display:block;
                            margin:0;
                            padding:0;
                        }
                        img,a img{
                            border:0;
                            height:auto;
                            outline:none;
                            text-decoration:none;
                        }
                        body,#bodyTable,#bodyCell{
                            height:100%;
                            margin:0;
                            padding:0;
                            width:100%;
                        }
                        .mcnPreviewText{
                            display:none !important;
                        }
                        #outlook a{
                            padding:0;
                        }
                        img{
                            -ms-interpolation-mode:bicubic;
                        }
                        table{
                            mso-table-lspace:0pt;
                            mso-table-rspace:0pt;
                        }
                        .ReadMsgBody{
                            width:100%;
                        }
                        .ExternalClass{
                            width:100%;
                        }
                        p,a,li,td,blockquote{
                            mso-line-height-rule:exactly;
                        }
                        a[href^=tel],a[href^=sms]{
                            color:inherit;
                            cursor:default;
                            text-decoration:none;
                        }
                        p,a,li,td,body,table,blockquote{
                            -ms-text-size-adjust:100%;
                            -webkit-text-size-adjust:100%;
                        }
                        .ExternalClass,.ExternalClass p,.ExternalClass td,.ExternalClass div,.ExternalClass span,.ExternalClass font{
                            line-height:100%;
                        }
                        a[x-apple-data-detectors]{
                            color:inherit !important;
                            text-decoration:none !important;
                            font-size:inherit !important;
                            font-family:inherit !important;
                            font-weight:inherit !important;
                            line-height:inherit !important;
                        }
                        table[align=left]{
                            float:left;
                        }
                        table[align=right]{
                            float:right;
                        }
                        #bodyCell{
                            padding:10px;
                        }
                        .templateContainer{
                            max-width:600px !important;
                        }
                        a.mcnButton{
                            display:block;
                        }
                        .mcnImage,.mcnRetinaImage{
                            vertical-align:bottom;
                        }
                        .mcnTextContent{
                            word-break:break-word;
                        }
                        .mcnTextContent img{
                            height:auto !important;
                        }
                        .mcnDividerBlock{
                            table-layout:fixed !important;
                        }
                        body,#bodyTable{
                            /*@editable*/background-color:#f4f4f4;
                        }
                        #bodyCell{
                            /*@editable*/border-top:0;
                        }
                        .templateContainer{
                            /*@editable*/border:0;
                        }
                        h1{
                            /*@editable*/color:#202020;
                            /*@editable*/font-family:Helvetica;
                            /*@editable*/font-size:9px;
                            /*@editable*/font-style:normal;
                            /*@editable*/font-weight:bold;
                            /*@editable*/line-height:125%;
                            /*@editable*/letter-spacing:1px;
                            /*@editable*/text-align:left;
                        }
                    /*
                    @tab Page
                    @section Heading 2
                    @tip Set the styling for all second-level headings in your emails.
                    @style heading 2
                    */
                        h2{
                            /*@editable*/color:#202020;
                            /*@editable*/font-family:Helvetica;
                            /*@editable*/font-size:9px;
                            /*@editable*/font-style:normal;
                            /*@editable*/font-weight:bold;
                            /*@editable*/line-height:125%;
                            /*@editable*/letter-spacing:normal;
                            /*@editable*/text-align:left;
                        }
                    /*
                    @tab Page
                    @section Heading 3
                    @tip Set the styling for all third-level headings in your emails.
                    @style heading 3
                    */
                        h3{
                            /*@editable*/color:#202020;
                            /*@editable*/font-family:Helvetica;
                            /*@editable*/font-size:20px;
                            /*@editable*/font-style:normal;
                            /*@editable*/font-weight:bold;
                            /*@editable*/line-height:125%;
                            /*@editable*/letter-spacing:normal;
                            /*@editable*/text-align:left;
                        }
                    /*
                    @tab Page
                    @section Heading 4
                    @tip Set the styling for all fourth-level headings in your emails. These should be the smallest of your headings.
                    @style heading 4
                    */
                        h4{
                            /*@editable*/color:#202020;
                            /*@editable*/font-family:Helvetica;
                            /*@editable*/font-size:18px;
                            /*@editable*/font-style:normal;
                            /*@editable*/font-weight:bold;
                            /*@editable*/line-height:125%;
                            /*@editable*/letter-spacing:normal;
                            /*@editable*/text-align:left;
                        }
                        #templatePreheader{
                            /*@editable*/background-color:#transparent;
                            /*@editable*/background-image:none;
                            /*@editable*/background-repeat:no-repeat;
                            /*@editable*/background-position:center;
                            /*@editable*/background-size:cover;
                            /*@editable*/border-top:0;
                            /*@editable*/border-bottom:0;
                            /*@editable*/padding-top:9px;
                            /*@editable*/padding-bottom:9px;
                        }
                        #templatePreheader .mcnTextContent,#templatePreheader .mcnTextContent p{
                            /*@editable*/color:#656565;
                            /*@editable*/font-family:Helvetica;
                            /*@editable*/font-size:12px;
                            /*@editable*/line-height:150%;
                            /*@editable*/text-align:left;
                        }
                        #templatePreheader .mcnTextContent a,#templatePreheader .mcnTextContent p a{
                            /*@editable*/color:#656565;
                            /*@editable*/font-weight:normal;
                            /*@editable*/text-decoration:underline;
                        }
                        #templateHeader{
                            /*@editable*/background-color:#transparent;
                            /*@editable*/background-image:none;
                            /*@editable*/background-repeat:no-repeat;
                            /*@editable*/background-position:center;
                            /*@editable*/background-size:contain;
                            /*@editable*/border-top:1px none ;
                            /*@editable*/border-bottom:1px none ;
                            /*@editable*/padding-top:0px;
                            /*@editable*/padding-bottom:0;
                        }
                        #templateHeader .mcnTextContent,#templateHeader .mcnTextContent p{
                            /*@editable*/color:#202020;
                            /*@editable*/font-family:Helvetica;
                            /*@editable*/font-size:16px;
                            /*@editable*/line-height:150%;
                            /*@editable*/text-align:left;
                        }
                        #templateHeader .mcnTextContent a,#templateHeader .mcnTextContent p a{
                            /*@editable*/color:#007C89;
                            /*@editable*/font-weight:normal;
                            /*@editable*/text-decoration:underline;
                        }
                        #templateBody{
                            /*@editable*/background-color:#f4f4f4;
                            /*@editable*/background-image:none;
                            /*@editable*/background-repeat:no-repeat;
                            /*@editable*/background-position:center;
                            /*@editable*/background-size:contain;
                            /*@editable*/border-top:0;
                            /*@editable*/border-bottom:2px solid #EAEAEA;
                            /*@editable*/padding-top:0;
                            /*@editable*/padding-bottom:0px;
                        }
                        #templateBody .mcnTextContent,#templateBody .mcnTextContent p{
                            /*@editable*/color:#202020;
                            /*@editable*/font-family:Helvetica;
                            /*@editable*/font-size:16px;
                            /*@editable*/line-height:150%;
                            /*@editable*/text-align:left;
                        }
                        #templateBody .mcnTextContent a,#templateBody .mcnTextContent p a{
                            /*@editable*/color:#007C89;
                            /*@editable*/font-weight:normal;
                            /*@editable*/text-decoration:underline;
                        }
                        #templateFooter{
                            /*@editable*/background-color:#f4f4f4;
                            /*@editable*/background-image:none;
                            /*@editable*/background-repeat:no-repeat;
                            /*@editable*/background-position:center;
                            /*@editable*/background-size:cover;
                            /*@editable*/border-top:0;
                            /*@editable*/border-bottom:0;
                            /*@editable*/padding-top:9px;
                            /*@editable*/padding-bottom:9px;
                        }
                        #templateFooter .mcnTextContent,#templateFooter .mcnTextContent p{
                            /*@editable*/color:#656565;
                            /*@editable*/font-family:Helvetica;
                            /*@editable*/font-size:12px;
                            /*@editable*/line-height:150%;
                            /*@editable*/text-align:center;
                        }
                        #templateFooter .mcnTextContent a,#templateFooter .mcnTextContent p a{
                            /*@editable*/color:#656565;
                            /*@editable*/font-weight:normal;
                            /*@editable*/text-decoration:underline;
                        }
                    @media only screen and (min-width:768px){
                        .templateContainer{
                            width:600px !important;
                        }

                }	@media only screen and (max-width: 480px){
                        body,table,td,p,a,li,blockquote{
                            -webkit-text-size-adjust:none !important;
                        }

                }	@media only screen and (max-width: 480px){
                        body{
                            width:100% !important;
                            min-width:100% !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnRetinaImage{
                            max-width:100% !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnImage{
                            width:100% !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnCartContainer,.mcnCaptionTopContent,.mcnRecContentContainer,.mcnCaptionBottomContent,.mcnTextContentContainer,.mcnBoxedTextContentContainer,.mcnImageGroupContentContainer,.mcnCaptionLeftTextContentContainer,.mcnCaptionRightTextContentContainer,.mcnCaptionLeftImageContentContainer,.mcnCaptionRightImageContentContainer,.mcnImageCardLeftTextContentContainer,.mcnImageCardRightTextContentContainer,.mcnImageCardLeftImageContentContainer,.mcnImageCardRightImageContentContainer{
                            max-width:100% !important;
                            width:100% !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnBoxedTextContentContainer{
                            min-width:100% !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnImageGroupContent{
                            padding:9px !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnCaptionLeftContentOuter .mcnTextContent,.mcnCaptionRightContentOuter .mcnTextContent{
                            padding-top:9px !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnImageCardTopImageContent,.mcnCaptionBottomContent:last-child .mcnCaptionBottomImageContent,.mcnCaptionBlockInner .mcnCaptionTopContent:last-child .mcnTextContent{
                            padding-top:18px !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnImageCardBottomImageContent{
                            padding-bottom:9px !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnImageGroupBlockInner{
                            padding-top:0 !important;
                            padding-bottom:0 !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnImageGroupBlockOuter{
                            padding-top:9px !important;
                            padding-bottom:9px !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnTextContent,.mcnBoxedTextContentColumn{
                            padding-right:18px !important;
                            padding-left:18px !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcnImageCardLeftImageContent,.mcnImageCardRightImageContent{
                            padding-right:18px !important;
                            padding-bottom:0 !important;
                            padding-left:18px !important;
                        }

                }	@media only screen and (max-width: 480px){
                        .mcpreview-image-uploader{
                            display:none !important;
                            width:100% !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Heading 1
                    @tip Make the first-level headings larger in size for better readability on small screens.
                    */
                        h1{
                            /*@editable*/font-size:22px !important;
                            /*@editable*/line-height:125% !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Heading 2
                    @tip Make the second-level headings larger in size for better readability on small screens.
                    */
                        h2{
                            /*@editable*/font-size:20px !important;
                            /*@editable*/line-height:125% !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Heading 3
                    @tip Make the third-level headings larger in size for better readability on small screens.
                    */
                        h3{
                            /*@editable*/font-size:18px !important;
                            /*@editable*/line-height:125% !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Heading 4
                    @tip Make the fourth-level headings larger in size for better readability on small screens.
                    */
                        h4{
                            /*@editable*/font-size:16px !important;
                            /*@editable*/line-height:150% !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Boxed Text
                    @tip Make the boxed text larger in size for better readability on small screens. We recommend a font size of at least 16px.
                    */
                        .mcnBoxedTextContentContainer .mcnTextContent,.mcnBoxedTextContentContainer .mcnTextContent p{
                            /*@editable*/font-size:13px !important;
                            /*@editable*/line-height:150% !important;
                        }

                }	@media only screen and (max-width: 480px){
                        #templatePreheader{
                            /*@editable*/display:block !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Preheader Text
                    @tip Make the preheader text larger in size for better readability on small screens.
                    */
                        #templatePreheader .mcnTextContent,#templatePreheader .mcnTextContent p{
                            /*@editable*/font-size:14px !important;
                            /*@editable*/line-height:150% !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Header Text
                    @tip Make the header text larger in size for better readability on small screens.
                    */
                        #templateHeader .mcnTextContent,#templateHeader .mcnTextContent p{
                            /*@editable*/font-size:16px !important;
                            /*@editable*/line-height:150% !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Body Text
                    @tip Make the body text larger in size for better readability on small screens. We recommend a font size of at least 16px.
                    */
                        #templateBody .mcnTextContent,#templateBody .mcnTextContent p{
                            /*@editable*/font-size:13px !important;
                            /*@editable*/line-height:150% !important;
                        }

                }	@media only screen and (max-width: 480px){
                    /*
                    @tab Mobile Styles
                    @section Footer Text
                    @tip Make the footer content text larger in size for better readability on small screens.
                    */
                        #templateFooter .mcnTextContent,#templateFooter .mcnTextContent p{
                            /*@editable*/font-size:14px !important;
                            /*@editable*/line-height:150% !important;
                        }

                }</style></head>
                    <body>
                        <!--*|IF:MC_PREVIEW_TEXT|*-->
                        <!--[if !gte mso 9]><!----><span class="mcnPreviewText" style="display:none; font-size:0px; line-height:0px; max-height:0px; max-width:0px; opacity:0; overflow:hidden; visibility:hidden; mso-hide:all;">*|MC_PREVIEW_TEXT|*</span><!--<![endif]-->
                        <!--*|END:IF|*-->
                        <center>
                            <table align="center" border="0" cellpadding="0" cellspacing="0" height="100%" width="100%" id="bodyTable">
                                <tr>
                                    <td align="center" valign="top" id="bodyCell">
                                        <!-- BEGIN TEMPLATE // -->
                                        <!--[if (gte mso 9)|(IE)]>
                                        <table align="center" border="0" cellspacing="0" cellpadding="0" width="600" style="width:600px;">
                                        <tr>
                                        <td align="center" valign="top" width="600" style="width:600px;">
                                        <![endif]-->
                                        <table border="0" cellpadding="0" cellspacing="0" width="100%" class="templateContainer">
                                            <tr>
                                                <td valign="top" id="templatePreheader"></td>
                                            </tr>
                                            <tr>
                                                <td valign="top" id="templateHeader"></td>
                                            </tr>
                                            <tr>
                                                <td valign="top" id="templateBody"><table border="0" cellpadding="0" cellspacing="0" width="100%" class="mcnImageBlock" style="min-width:100%;">
                    <tbody class="mcnImageBlockOuter">
                            <tr>
                                <td valign="top" style="padding:0px" class="mcnImageBlockInner">
                                    <table align="left" width="100%" border="0" cellpadding="0" cellspacing="0" class="mcnImageContentContainer" style="min-width:100%;">
                                        <tbody><tr>
                                            <td class="mcnImageContent" valign="top" style="padding-right: 0px; padding-left: 0px; padding-top: 0; padding-bottom: 0; text-align:center;">
                                                    <a href="https://bingocolmedica.co/" title="" class="" target="_blank">
                                                        <img align="center" alt="" src="https://mcusercontent.com/a429016372355ff5079c8f54d/images/a74c3394-6362-086d-be15-1798d77a9365.png" width="600" style="max-width:1080px; padding-bottom: 0; display: inline !important; vertical-align: bottom;" class="mcnImage">
                                                    </a>
                                            </td>
                                        </tr>
                                    </tbody></table>
                                </td>
                            </tr>
                    </tbody>
                </table><table border="0" cellpadding="0" cellspacing="0" width="100%" class="mcnFollowBlock" style="min-width:100%;">
                    <tbody class="mcnFollowBlockOuter">
                        <tr>
                            <td align="center" valign="top" style="padding:9px" class="mcnFollowBlockInner">
                                <table border="0" cellpadding="0" cellspacing="0" width="100%" class="mcnFollowContentContainer" style="min-width:100%;">
                    <tbody><tr>
                        <td align="center" style="padding-left:9px;padding-right:9px;">
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="min-width:100%;" class="mcnFollowContent">
                                <tbody><tr>
                                    <td align="center" valign="top" style="padding-top:9px; padding-right:9px; padding-left:9px;">
                                        <table align="center" border="0" cellpadding="0" cellspacing="0">
                                            <tbody><tr>
                                                <td align="center" valign="top">
                                                    <!--[if mso]>
                                                    <table align="center" border="0" cellspacing="0" cellpadding="0">
                                                    <tr>
                                                    <![endif]-->
                                                        <!--[if mso]>
                                                        <td align="center" valign="top">
                                                        <![endif]-->
                                                            <table align="left" border="0" cellpadding="0" cellspacing="0" class="mcnBlockFloatLeft" style="display:inline;">
                                                                <tbody><tr>
                                                                    <td valign="top" style="padding-right:10px; padding-bottom:9px;" class="mcnFollowContentItemContainer">
                                                                        <table border="0" cellpadding="0" cellspacing="0" width="100%" class="mcnFollowContentItem">
                                                                            <tbody><tr>
                                                                                <td align="left" valign="middle" style="padding-top:5px; padding-right:10px; padding-bottom:5px; padding-left:9px;">
                                                                                    <table align="left" border="0" cellpadding="0" cellspacing="0" width="">
                                                                                        <tbody><tr>
                                                                                                <td align="center" valign="middle" width="24" class="mcnFollowIconContent">
                                                                                                    <a href="https://www.instagram.com/colmedicamedicinaprepagada/?hl=es" target="_blank"><img src="https://cdn-images.mailchimp.com/icons/social-block-v2/dark-instagram-48.png" alt="Instagram" style="display:block;" height="24" width="24" class=""></a>
                                                                                                </td>
                                                                                        </tr>
                                                                                    </tbody></table>
                                                                                </td>
                                                                            </tr>
                                                                        </tbody></table>
                                                                    </td>
                                                                </tr>
                                                            </tbody></table>
                                                        <!--[if mso]>
                                                        </td>
                                                        <![endif]-->
                                                        <!--[if mso]>
                                                        <td align="center" valign="top">
                                                        <![endif]-->
                                                            <table align="left" border="0" cellpadding="0" cellspacing="0" class="mcnBlockFloatLeft" style="display:inline;">
                                                                <tbody><tr>
                                                                    <td valign="top" style="padding-right:0; padding-bottom:9px;" class="mcnFollowContentItemContainer">
                                                                        <table border="0" cellpadding="0" cellspacing="0" width="100%" class="mcnFollowContentItem">
                                                                            <tbody><tr>
                                                                                <td align="left" valign="middle" style="padding-top:5px; padding-right:10px; padding-bottom:5px; padding-left:9px;">
                                                                                    <table align="left" border="0" cellpadding="0" cellspacing="0" width="">
                                                                                        <tbody><tr>
                                                                                                <td align="center" valign="middle" width="24" class="mcnFollowIconContent">
                                                                                                    <a href="https://www.facebook.com/colmedicamedicina/" target="_blank"><img src="https://cdn-images.mailchimp.com/icons/social-block-v2/dark-facebook-48.png" alt="Facebook" style="display:block;" height="24" width="24" class=""></a>
                                                                                                </td>
                                                                                        </tr>
                                                                                    </tbody></table>
                                                                                </td>
                                                                            </tr>
                                                                        </tbody></table>
                                                                    </td>
                                                                </tr>
                                                            </tbody></table>
                                                        <!--[if mso]>
                                                        </td>
                                                        <![endif]-->
                                                    <!--[if mso]>
                                                    </tr>
                                                    </table>
                                                    <![endif]-->
                                                </td>
                                            </tr>
                                        </tbody></table>
                                    </td>
                                </tr>
                            </tbody></table>
                        </td>
                    </tr>
                </tbody></table>

                            </td>
                        </tr>
                    </tbody>
                </table></td>
                                            </tr>
                                            <tr>
                                                <td valign="top" id="templateFooter"><table border="0" cellpadding="0" cellspacing="0" width="100%" class="mcnTextBlock" style="min-width:100%;">
                    <tbody class="mcnTextBlockOuter">
                        <tr>
                            <td valign="top" class="mcnTextBlockInner" style="padding-top:9px;">
                                <!--[if mso]>
                                <table align="left" border="0" cellspacing="0" cellpadding="0" width="100%" style="width:100%;">
                                <tr>
                                <![endif]-->
                                <!--[if mso]>
                                <td valign="top" width="600" style="width:600px;">
                                <![endif]-->
                                <table align="left" border="0" cellpadding="0" cellspacing="0" style="max-width:100%; min-width:100%;" width="100%" class="mcnTextContentContainer">
                                    <tbody><tr>
                                        <td valign="top" class="mcnTextContent" style="padding-top:0; padding-right:18px; padding-bottom:9px; padding-left:18px;">
                                            <em>Copyright © 2025 Colmédica, Todos los derechos reservados.</em><br>
                <br>
                <strong>Para más información:</strong><br>
                Ingresa a&nbsp;<a href="https://bingocolmedica2023.com/" target="_blank">bingocolmedica2025.com</a>&nbsp; &nbsp;|&nbsp; &nbsp;Contáctanos:&nbsp;comunicacolmedica@colmedica.com
                                        </td>
                                    </tr>
                                </tbody></table>
                                <!--[if mso]>
                                </td>
                                <![endif]-->
                                <!--[if mso]>
                                </tr>
                                </table>
                                <![endif]-->
                            </td>
                        </tr>
                    </tbody>
                </table></td>
                                            </tr>
                                        </table>
                                        <!--[if (gte mso 9)|(IE)]>
                                        </td>
                                        </tr>
                                        </table>
                                        <![endif]-->
                                        <!-- // END TEMPLATE -->
                                    </td>
                                </tr>
                            </table>
                        </center>
                    <script type="text/javascript"  src="/Ci_MKH3w-V/X0/ePNdtusA/iQuEN4NX0Qc0GJOa9t/ER4cUUFz/Y01HfWlD/Y10"></script></body>
                </html>
            ';

            // Enviar el correo
            $mail->send();

            $response_data = array(
                'message' => 'El correo ha sido enviado correctamente'
            );

            return rest_ensure_response($response_data);
        } catch (Exception $e) {
            return new WP_Error('Error al enviar el correo:', array('status' => 400, 'error' => $e));
        }
    } else {
        return new WP_Error('missing_params', 'Los parámetros user_id_admin, name_user_admin, day_event, month_event, year_event, type_lapse, lapse, working_day, time_start y time_end son requeridos', array('status' => 400));
    }
}


/************************************ FRONTEND ************************************/

// Add the shortcode function for Calendar General of administation

function form_register_bingo_shortcode()
{
    // Add the HTML
    $form_gister_bingo_html = '
        <div class="pop-up-modal"></div>
        <div class="pop-up-modal-complete"></div>
        <div class="form-container">
            <div>
                <div class="form-row">
                    <div class="form-group">
                        <input
                        type="text"
                        id="your_name"
                        class="your_name"
                        placeholder="Nombre"
                        name="nombre"
                        />
                    </div>
                    <div class="form-group">
                        <input
                        type="text"
                        id="your_identificacion"
                        class="your_identificacion"
                        placeholder="Cédula"
                        name="cedula"
                        />
                    </div>
                    </div>
                    <div class="form-row">
                    <div class="form-group">
                        <input
                        type="email"
                        id="your_email"
                        class="your_email"
                        placeholder="Correo electrónico"
                        name="correo"
                        />
                    </div>
                    <div class="form-group">
                        <input
                        type="tel"
                        id="your_phone"
                        class="your_phone"
                        placeholder="Télefono"
                        name="telefono"
                        />
                    </div>
                    </div>
                    <div class="form-footer">
                    <input
                        type="checkbox"
                        id="acceptance"
                        class="acceptance"
                        name="acepto"
                    />
                    <p>
                        Al brindarnos tus datos, aceptas el tratamiento de tus datos
                        personales de conformidad con nuestra política de tratamiento de
                        datos.
                    </p>
                    <button type="submit" class="btn-enviar">ENVIAR</button>
                </div>
            </div>
        </div>
    ';

    //Add the style
    $form_gister_bingo_style = '<style>
        :root {
            --e-global-typography-text-font-family: "Silkscreen";
            --e-global-color-primary: #009ee2;
        }

        /* Loader */
        svg.loader {
            border: 16px solid #f3f3f3;
            border-top: 16px solid #0058a2;
            border-radius: 50%;
            width: 120px;
            height: 120px;
            animation: rotate4 2s linear infinite;
            margin: 0 auto;
        }

        @keyframes rotate4 {
            100% {
            transform: rotate(360deg);
            }
        }

        @keyframes dash4 {
            0% {
            stroke-dasharray: 1, 200;
            stroke-dashoffset: 0;
            }

            50% {
            stroke-dasharray: 90, 200;
            stroke-dashoffset: -35px;
            }

            100% {
            stroke-dashoffset: -125px;
            }
        }

        .form-container {
            background: transparent;
            padding: 20px 30px;
            border-radius: 4px;
            width: auto;
        }

        .form-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            width: 48%;
        }

        label {
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            font-size: 14px;
            margin-bottom: 5px;
            color: #000;
        }

        input[type="text"],
        input[type="email"],
        input[type="tel"] {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 2px;
            font-size: 14px;
        }

        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
        }

        .form-footer p {
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            color: #333;
            flex: 1;
            margin-left: 10px;
            margin-top: 10px;
        }

        .form-footer input[type="radio"] {
            margin-right: 5px;
        }

        .btn-enviar {
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            background-color: #0058a2;
            color: #fff;
            padding: 10px 25px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-enviar:hover {
            background-color: #005f7a;
        }

        /*Modal */
        .pop-up-modal {
            display: none;
            position: fixed;
            top: 15%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            background-color: #7b7b7b87;
            z-index: 9999;
            width: 700px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;

            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
        }

        .pop-up-modal-complete {
            display: none;
            position: fixed;
            top: 15%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            background-color: #7b7b7b87;
            z-index: 9999;
            width: 700px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;
            border-radius: 25px;
            -webkit-box-shadow: 10px 10px 80px 10px rgba(0, 0, 0, 0.75);
            -moz-box-shadow: 10px 10px 80px 10px rgba(0, 0, 0, 0.75);
            box-shadow: 10px 10px 80px 10px rgba(0, 0, 0, 0.75);
            -webkit-backdrop-filter: blur(20px);
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 32px;
        }

        /* Estilos viejos */

        .div-content-window {
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: #062451;
            position: fixed;
            z-index: 2;
            right: 50%;
            left: 50%;
            bottom: 0;
        }

        h2.confirm-modal {
            color: #0058a2;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            font-size: 40px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        label {
            color: #062451;
            font-family: Helvetica;
            font-weight: 600;
            font-size: 14px;
            line-height: 1.2;
        }

        p.p-modal-message {
            color: #383838;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 1.5px;
        }

        .aceptar-button {
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            background-color: #0058a2;
            color: #fff;
            padding: 10px 25px;
            border: none;
            border-radius: 3px;
            box-shadow: 3px 3px 5px rgba(0, 0, 0, 0.4);
            cursor: pointer;
            font-weight: bold;
        }

        .cancel-button {
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            color: #fff;
            padding: 10px 25px;
            background-color: rgb(255, 56, 86);
            border: none;
            border-radius: 3px;
            box-shadow: 3px 3px 5px rgba(0, 0, 0, 0.4);
            cursor: pointer;
            font-weight: bold;
        }

        .acceptance {
            -webkit-appearance: none;
            border-radius: 3px 3px 3px 3px;
            border-style: solid;
            border-width: 0;
            outline: 0;
            min-width: 1px;
            width: 16px;
            height: 15px;
            background: #ddd;
            padding: 3px;
            border: 1px solid #062451;
        }

        .acceptance:checked::after {
            content: "X";
            font-weight: 700;
            font-size: 14px;
            color: #000;
            position: relative;
            top: -10px;
            left: -1px;
        }

        @media screen and (min-width: 481px) and (max-width: 767px) {
            .pop-up-modal {
            display: none;
            position: fixed;
            top: 15%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            background-color: #7b7b7b87;
            z-index: 9999;
            width: 340px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;
            display: none;
            position: fixed;
            top: 15%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            width: 700px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;

            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
            }

            h2.confirm-modal {
            color: #0058a2;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            font-size: 30px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            }

            p.p-modal-message {
            color: #383838;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1.5px;
            }

            .acceptance:checked::after {
            top: -2px;
            left: -1px;
            }
            .acceptance {
            width: 25px;
            }
        }

        @media screen and (max-width: 479px) {
            .form-row {
            flex-direction: column;
            }

            .form-group {
            width: 100%;
            margin-bottom: 10px;
            }

            .form-footer {
            flex-direction: column;
            align-items: flex-start;
            }

            .pop-up-modal {
            display: none;
            position: fixed;
            top: 15%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            background-color: #7b7b7b87;
            z-index: 9999;
            width: 340px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;

            display: none;
            position: fixed;
            top: 15%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            background-color: #7b7b7b87;
            z-index: 9999;
            width: 700px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;

            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
            }

            h2.confirm-modal {
            color: #0058a2;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            font-size: 30px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            }

            p.p-modal-message {
            color: #383838;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1.5px;
            }
            .acceptance:checked::after {
            top: -10px;
            left: -1px;
            }
            .acceptance {
            width: 40px;
            }
        }
    </style>';

    //Add the script
    $form_gister_bingo_script = '
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=Silkscreen&display=swap"
            rel="stylesheet"
        />
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            //Variables del formulario
            var usersRegistresNow = [];
            var cancelLoop = false;
            var urlApiPhp = window.location.origin + "/wp-json/custom-api/v1/api-json/v1";
            const name = document.querySelector("input.your_name");
            const identification = document.querySelector(
                "input.your_identificacion"
            );
            const yourEmail = document.querySelector("input.your_email");
            const Telefono = document.querySelector("input.your_phone");
            const acceptance = document.querySelector("input.acceptance");
            const submit = document.querySelector("button.btn-enviar");

            submit.addEventListener("click", submitForm);

            function validateEmail(email) {
                let sucess = false;

                // Expresión regular para validar un correo electrónico
                const emailRegex = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,4}$/;

                if (emailRegex.test(email)) {
                sucess = true;
                }

                return sucess;
            }

            async function validateUserRegister(body) {
                let userExist = [];
                await fetch(
                `${urlApiPhp}/user_exists/?document=${body.identification}`,
                {
                    method: "POST",
                    headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    },
                }
                )
                .then((response) => response.json())
                .then((result) => {
                    if (result.length > 0) {
                    userExist = result;
                    }
                })
                .catch((error) => {
                    console.error("Error: ", error);
                });
                return userExist;
            }

            function Modal(title, message) {
                let modal = `
                    <div class="modal">
                        <h2 class="confirm-modal">${title}</h2>
                        <br/>
                        <p class="p-modal-message">
                        ${message}
                        </p>
                        <br/>
                        <div class="div_content_btn_event_dialog">
                        <button id="accept" class="aceptar-button">Cerrar</button>
                        </div>
                    </div>
                    `;

                return modal;
            }

            function closeModal() {
                const modalPopUp = document.querySelector(".pop-up-modal");
                modalPopUp.style.display = "none";
                modalPopUp.innerHTML = "";
            }

            function closeModalLoader() {
                const modalPopUp = document.querySelector(".pop-up-modal-complete");
                modalPopUp.style.display = "none";
                modalPopUp.innerHTML = "";
            }

            function openModalLoader() {
                const modalPopUp = document.querySelector(".pop-up-modal-complete");
                modalPopUp.style.display = "block";
                const setModal = `
                <div class="modal">
                    <h2 class="confirm-modal">Cargando...</h2>
                    <br/>
                    <svg class="loader" viewBox="25 25 50 50">
                    </svg>
                </div>
                `;
                modalPopUp.innerHTML = setModal;
                return;
            }

            function openModal(title, message) {
                const modalPopUp = document.querySelector(".pop-up-modal");
                modalPopUp.style.display = "block";
                const setModal = Modal(title, message);
                modalPopUp.innerHTML = setModal;
                setTimeout(() => {
                document
                    .querySelector(".aceptar-button")
                    .addEventListener("click", closeModal);
                }, 1000);
                return;
            }

            function validateEmptyFields(fields) {
                if (fields.name == "" || fields.name == "Nombre:") {
                return [
                    { field: fields.name, message: "Por favor ingrese el nombre" },
                ];
                }

                if (fields.identification == "" || fields.identification == "Cédula:") {
                return [
                    {
                    field: fields.identification,
                    message: "Por favor ingrese la cédula",
                    },
                ];
                }

                if (
                fields.yourEmail == "" ||
                fields.yourEmail == "Correo electrónico:"
                ) {
                return [
                    {
                    field: fields.yourEmail,
                    message: "Por favor ingrese el correo electronico",
                    },
                ];
                }

                if (fields.Telefono == "" || fields.Telefono == "Télefono:") {
                return [
                    {
                    field: fields.Telefono,
                    message: "Por favor ingrese el número de télefono",
                    },
                ];
                }

                if (!fields.acceptance) {
                return [
                    {
                    field: "Política de tratamiento de Datos",
                    message: "Acepta los terminos y condiciones",
                    },
                ];
                }

                return [];
            }

            //Función para enviar correo
            async function SendEmail(data) {
                const sendMsg = await fetch(`${urlApiPhp}/send/mail`, {
                method: "POST",
                body: JSON.stringify(data),
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                },
                })
                .then((response) => response.json())
                .then((result) => {
                    console.log(result);
                })
                .catch((error) => {
                    console.error("Error: ", error);
                });
            }

            async function saveUserRegister(body) {
                let res = [];
                await fetch(
                `${urlApiPhp}/update_field_register/?document=${body.document}&mail=${body.mail}&date_register=${body.date_register}&phone=${body.phone}&name_user=${body.name_user}`,
                {
                    method: "POST",
                    headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    },
                }
                )
                .then((response) => response.json())
                .then((result) => {
                    res = result.user[0];
                })
                .catch((error) => {
                    res = error;
                    console.error("Error: ", error);
                });
                return res;
            }

            //Funcion para convertir fecha
            function convertTimeForSave(time) {
                // Obtiene los componentes de la fecha y hora
                const year = time.getFullYear();
                const month = String(time.getMonth() + 1).padStart(2, "0"); // Agrega 1 al mes, ya que los meses se indexan desde 0
                const day = String(time.getDate()).padStart(2, "0");
                const hours = String(time.getHours()).padStart(2, "0");
                const minutes = String(time.getMinutes()).padStart(2, "0");
                const seconds = String(time.getSeconds()).padStart(2, "0");

                // Formatea la fecha y hora en el formato deseado
                const fechaFormateada = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
                return fechaFormateada;
            }

            async function submitForm() {
                //Añadir loader
                openModalLoader();

                let bodyValues = {
                name: name.value.trim(),
                identification: identification.value.trim(),
                yourEmail: yourEmail.value.trim(),
                Telefono: Telefono.value.trim(),
                acceptance: acceptance.checked,
                };

                //Validar que no hayan campos vacios
                const valueEmpty = validateEmptyFields(bodyValues);

                if (!valueEmpty.length == 0) {
                closeModalLoader();
                openModal("¡Lo sentimos!", valueEmpty[0].message);
                return;
                }

                const emailSuccess = validateEmail(bodyValues.yourEmail);
                if (!emailSuccess) {
                closeModalLoader();
                openModal(
                    "¡Lo sentimos!",
                    "Por favor, ingresa un correo electrónico válido"
                );
                return;
                }

                const userValid = await validateUserRegister(bodyValues);

                if (userValid.length > 0 && userValid[0].is_register == "0") {
                const fechaActual = new Date();
                const timestamp = convertTimeForSave(fechaActual);

                let bodySave = {
                    name_user: bodyValues.name,
                    document: userValid[0].document,
                    mail: bodyValues.yourEmail,
                    phone: bodyValues.Telefono,
                    is_register: 1,
                    date_register: timestamp,
                };

                const save = await saveUserRegister(bodySave);

                let bodyEmail = {
                    to_name: save.name_user,
                    to_mail: save.mail,
                    subject: "✈️🌎¡Tu registro al Bingo Colmédica fue exitoso! 💙❤️",
                    message: `Registro exitoso`,
                    description: `Asegúrate de descargar tu cartón 👉`,
                    time: save.date_register,
                };

                SendEmail(bodyEmail);
                openModal(
                    "¡Bienvenido!",
                    "Tu registro ha sido exitoso. Recibirás un correo con la confirmación."
                );
                } else if (userValid.length > 0 && userValid[0].is_register == "1") {
                openModal(
                    "¡Lo sentimos!",
                    "Tu registro no ha sido posible, ya se encuentra registrado."
                );
                } else {
                openModal(
                    "¡Lo sentimos!",
                    "Tu registro no ha sido posible, revisa los datos ingresados o contácte con la persona encargada de convenios médicos o Centros Médicos Colmédica, segun sea tu caso."
                );
                }
                closeModalLoader();
            }
        });
    </script>';

    // Return the code
    return $form_gister_bingo_html . $form_gister_bingo_style . $form_gister_bingo_script;
}

// Register the shortcode
add_shortcode('form_user_shortcode', 'form_register_bingo_shortcode');




function user_admin_shortcode()
{
    // Add the HTML
    $user_admin_html = '
        <div class="pop-up-modal"></div>
        <div class="pop-up-modal-input"></div>
        <div class="centered">
        <div
            style="
            display: flex;
            justify-content: center;
            gap: 1rem;
            text-align: center;
            "
        >
            <h1 style="top: 6px; position: relative;">Registros exitosos hasta la fecha:</h1>
            <h1 class="count_users"></h1>
        </div>
        <br />
        <br />
        <input class="btn_export" type="button" value="Exportar a excel" />
        </div>
    ';

    //Add the style
    $user_admin_style = '<style>
       :root {
            --e-global-typography-text-font-family: "Silkscreen";
            --e-global-color-primary: #009ee2;
            color-scheme: light dark;
        }

        * {
            padding: 0;
            margin: 0;
        }

        body {
            justify-content: center;
            align-items: center;
            margin: 0;
        }

        .centered {
            text-align: center;
        }

        h1 {
            font-size: 2em;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            color: white;
        }

        input[type="button"].btn_export {
            font-size: 24px;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            background-color: #0058a2;
            color: #fff;
            padding: 10px 25px;
            border: none;
            border-radius: 3px;
            box-shadow: 3px 3px 5px rgba(0, 0, 0, 0.4);
            cursor: pointer;
            font-weight: bold;
        }

        .count_users {
            margin: 0;
            padding: 0;
            font-size: 2.5rem;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            color: white;
        }

        .confirm-modal {
            margin: 0;
            padding: 0;
            font-size: 2.5rem;
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            color: #0058a2;
        }

        .pop-up-modal {
            display: none;
            position: fixed;
            top: 30%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            width: 700px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;
            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
        }

        .pop-up-modal-input {
            display: none;
            position: fixed;
            top: 30%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            width: 700px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;
            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
        }

        .aceptar-button {
            font-family: var(--e-global-typography-text-font-family), Sans-serif;
            background-color: #0058a2;
            color: #fff;
            padding: 10px 25px;
            border: none;
            border-radius: 3px;
            box-shadow: 3px 3px 5px rgba(0, 0, 0, 0.4);
            cursor: pointer;
            font-weight: bold;
        }

        .group {
            display: flex;
            line-height: 30px;
            align-items: center;
            justify-content: center;
            position: relative;
            gap: 10px;
            left: -12px;
            max-width: max-content;
        }

        .input-password {
            width: 100%;
            height: 45px;
            line-height: 30px;
            padding: 0 4rem !important;
            border: 2px solid transparent;
            border-radius: 30px !important;
            outline: none;
            background-color: #f8fafc;
            color: #0d0c22;
            transition: 0.5s ease;
        }

        .input-password::placeholder {
            color: #94a3b8;
        }

        .input-password:focus,
        input:hover {
            outline: none;
            border-color: rgba(129, 140, 248);
            background-color: #fff;
            box-shadow: 0 0 0 5px rgb(129 140 248 / 30%);
        }

        .icon {
            position: relative;
            left: 2.5rem;
            fill: none;
            width: 1rem;
            height: 1rem;
        }

        .div_content_btn_event_dialog {
            display: grid;
            justify-content: center;
        }

        .p-modal-message {
            font-weight: 600;
            font-size: 20px;
            color: #fff;
        }

        h2,
        .home.blog .entry-title {
            color: #fff;
            font-size: 20px;
            font-size: 1.25rem;
            font-weight: 300;
            font-weight: 600;
        }

        h1,
        h2,
        h3 {
            margin: 0;
            padding: 0;
        }

        @media screen and (max-width: 479px) {
            .pop-up-modal {
            display: none;
            position: fixed;
            top: 15%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            width: 370px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;
            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
            }

            .pop-up-modal-input {
            display: none;
            position: fixed;
            top: 30%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            width: 370px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;
            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
            }
        }

        @media screen and (min-width: 481px) and (max-width: 767px) {
            .pop-up-modal {
            display: none;
            position: fixed;
            top: 15%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            background-color: #7b7b7b87;
            z-index: 9999;
            width: 370px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;
            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
            }

            .pop-up-modal-input {
            display: none;
            position: fixed;
            top: 30%;
            right: 50%;
            left: 50%;
            transform: translateX(-50%);
            background-color: #7b7b7b87;
            z-index: 9999;
            width: 370px;
            padding: 4rem;
            max-height: 100%;
            overflow: hidden;
            text-align: center;
            /*Bordes nuevos estilos*/
            background-color: #c0c0c0;
            border-style: solid;
            --border-style: solid;
            border-width: 5px 0px 0px 5px;
            --border-top-width: 5px;
            --border-right-width: 0px;
            --border-bottom-width: 0px;
            --border-left-width: 5px;
            border-color: #e6e6e6;
            --border-color: #e6e6e6;
            box-shadow: -5px -5px 0px 0px #939393 inset;
            }
        }
    </style>';

    //Add the script
    $user_admin_script = '
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
        href="https://fonts.googleapis.com/css2?family=Silkscreen&display=swap"
        rel="stylesheet"
        />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.0.0/crypto-js.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js"></script>
        <script>
            var countUsers = document.querySelector(".count_users");
            var userAll = 0;
            var password = "";
            var urlApiPhp = window.location.origin + "/wp-json/custom-api/v1/api-json/v1";
            const btnAdmin = document.querySelector(".btn_export").addEventListener("click", admin)

            function admin() {
                if (countUsers.textContent == "0") {
                    openModal("No hay usuarios registrados actualmente");
                    return;
                }
                openModalInput("Ingrese la contraseña");
            }

            async function passwordGet(password) {
                let returnPass = false;
                await fetch(`${urlApiPhp}/search_password_admin`, {
                method: "POST",
                body: JSON.stringify({
                    password: password,
                }),
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                },
                })
                .then((response) => response.json())
                .then((result) => {
                    if (result.length > 0) {
                    returnPass = true;
                    }
                })
                .catch((error) => {
                    console.error("Error: ", error);
                });
                return returnPass;
            }

            function countUserSelect() {
                let count = -1;
                const users = fetch(`${urlApiPhp}/validate_users_registers`)
                .then((response) => response.json())
                .then((result) => {
                    count = result[0].count;
                    countUsers.textContent = count;
                })
                .catch((error) => {
                    console.error("Error: ", error);
                });
            }

            async function getUsersRegister() {
                let count = -1;
                const users = await fetch(`${urlApiPhp}/get_validate_users_registers`)
                    .then((response) => response.json())
                    .then((result) => {
                    userAll = result;
                    })
                    .catch((error) => {
                    console.error("Error: ", error);
                    });
                return;
            }

            function ModalInput(message) {
                let modal = `
                    <div class="modal">
                        <h2 class="confirm-modal">${message}</h2>
                        <br/>
                        <form>
                        <div class="div_content_btn_event_dialog">
                            <div class="group">
                                <svg stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" class="icon">
                                <path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" stroke-linejoin="round" stroke-linecap="round"></path>
                                </svg>
                                <input autocomplete="off" class="input-password" type="password" placeholder="Contraseña">
                            </div>
                        </div>
                        <br/>
                        <div class="div_content_btn_event_dialog">
                            <button id="accept" class="aceptar-button" onclick="closeModalInput()">Aceptar</button>
                        </div>
                        </form>
                    </div>
                    `;

                return modal;
            }

            function Modal(message) {
                let modal = `
                    <div class="modal">
                        <h2 class="confirm-modal">${message}</h2>
                        <br/>
                        <div class="div_content_btn_event_dialog">
                        <button id="accept" class="aceptar-button">Aceptar</button>
                        </div>
                    </div>
                    `;

                return modal;
            }

            function closeModal() {
                const modalPopUp = document.querySelector(".pop-up-modal");
                modalPopUp.style.display = "none";
                modalPopUp.innerHTML = "";
            }

            function closeModalInput() {
                const input = document.querySelector(".input-password");
                inputValue = input.value;

                const modalPopUpInput = document.querySelector(".pop-up-modal-input");
                modalPopUpInput.style.display = "none";
                modalPopUpInput.innerHTML = "";

                validateForExport(inputValue);
            }

            function openModalInput(message) {
                const modalPopUpInput = document.querySelector(".pop-up-modal-input");
                modalPopUpInput.style.display = "block";
                const setModalInput = ModalInput(message);
                modalPopUpInput.innerHTML = setModalInput;
                return;
            }

            function openModal(message) {
                const modalPopUp = document.querySelector(".pop-up-modal");
                modalPopUp.style.display = "block";
                const setModal = Modal(message);
                modalPopUp.innerHTML = setModal;
                setTimeout(() => {
                document.querySelector(".aceptar-button").addEventListener("click", closeModal);
                }, 1000)
                return;
            }

            async function validateUserAdmin(valueInput) {
                const pass = await passwordGet(valueInput);
                if (pass == true) {
                return true;
                }
                return false;
            }

            async function asyncCall(valueInput, callback) {
                const result = await callback(valueInput);
                if (!result) {
                openModal("La clave es incorrecta, intente de nuevo");
                return;
                }
                await getUsersRegister();
                RunExcelJSExport();
            }

            setInterval(countUserSelect, 10000);
            countUserSelect();

            // Función para formatear la fecha
            function formatFecha(fechaISO) {
                const fecha = new Date(fechaISO);
                const year = fecha.getFullYear();
                const month = String(fecha.getMonth() + 1).padStart(2, "0");
                const day = String(fecha.getDate()).padStart(2, "0");
                const hours = String(fecha.getHours()).padStart(2, "0");
                const minutes = String(fecha.getMinutes()).padStart(2, "0");
                const seconds = String(fecha.getSeconds()).padStart(2, "0");
                const format = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
                return format;
            }

            function validateForExport(value) {
                if (value === "") {
                openModal("Ingrese una contraseña en el campo");
                setTimeout(() => closeModalInput(), 2000);
                return;
                }
                const sucess = asyncCall(value, validateUserAdmin);
            }

            function RunExcelJSExport() {
                if (userAll && userAll.length > 0) {
                let wb = new ExcelJS.Workbook();
                let workbookName = "Usuarios_Registrados.xlsx";
                let worksheetName = "Usuarios_Registrados";

                // Crea la hoja de cálculo
                let ws = wb.addWorksheet(worksheetName);

                // Define las columnas de la hoja de cálculo
                ws.columns = [
                    { key: "name_user", header: "Nombre" },
                    { key: "document", header: "Documento" },
                    { key: "mail", header: "Correo" },
                    { key: "phone", header: "Telefono" },
                    {key: "date_register", header: "Fecha Registro"}
                ];

                // Agrega los datos reales a la hoja de cálculo
                userAll.forEach((user) => {
                    ws.addRow({
                    name_user: user.name_user,
                    document: user.document,
                    mail: user.mail,
                    phone: user.phone,
                    date_register: formatFecha(user.date_register),
                    });
                });

                // Genera y descarga el archivo Excel
                wb.xlsx.writeBuffer().then(function (buffer) {
                    saveAs(
                    new Blob([buffer], { type: "application/octet-stream" }),
                    workbookName
                    );
                });
                }
            }
        </script>';

    // Return the code
    return $user_admin_html . $user_admin_style . $user_admin_script;
}

// Register the shortcode
add_shortcode('user_admin_shortcode', 'user_admin_shortcode');


?>