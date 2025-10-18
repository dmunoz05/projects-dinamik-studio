<?php
/*
Plugin Name: Login KCP
Plugin URI: http://www.wordpress.org
Description: Plugin para logueo de usuario con carga desde excel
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
use Firebase\JWT\JWT;

//Función de activación del plugin
function form_login_users_activation()
{
    //Crea la tabla en la base de datos si no existe
    global $wpdb;
    $tablaValidate = $wpdb->prefix . 'user_validate_register';
    $tablaRegister = $wpdb->prefix . 'user_excel_register';
    $tablaAdmin = $wpdb->prefix . 'user_admin_register';
    $tablaParameters = $wpdb->prefix . 'user_parameters';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $tablaValidate (
          id BIGINT NOT NULL AUTO_INCREMENT,
          username VARCHAR(100) NOT NULL,
          date_register DATE NOT NULL,
          date_time TIME NOT NULL,
          PRIMARY KEY (id)
        ) $charset_collate;

        CREATE TABLE $tablaRegister (
          id BIGINT NOT NULL AUTO_INCREMENT,
          username VARCHAR(100) NOT NULL,
          date_register DATE NOT NULL,
          date_time TIME NOT NULL,
          PRIMARY KEY (id)
        ) $charset_collate;

        CREATE TABLE $tablaAdmin (
            id INT NOT NULL AUTO_INCREMENT,
            password_admin VARCHAR(200) NOT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;

        CREATE TABLE $tablaParameters (
            id INT NOT NULL AUTO_INCREMENT,
            links JSON NOT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    //Insert values in table admin
    $insert_params = "INSERT INTO $tablaAdmin
    (password_admin)
    VALUES('42Yq1=q76qTOuKBzQ9*K*pJx0mtj}Xh2u0(am5YR*W:[PI.0a');";
    $wpdb->query($insert_params);

    //Insert values in table parameters
    $insert_params = "INSERT INTO $tablaParameters
    (links)
    VALUES('{\"link_one\": \"https://innventa.s3.us-east-1.amazonaws.com/Kimberly_Clark/Campus_KPC_2025_02563%23%26%25!!%2302512/index.htm\", \"link_two\": \"https://campuskcp.com/kcp\", \"link_three\": \"https://campuskcp.com\"}');";
    $wpdb->query($insert_params);
}
register_activation_hook(__FILE__, 'form_login_users_activation');


//Funcion de desactivacion del plugin
function form_login_users_desactivate()
{
    //Elimina la tabla de la base de datos si existe
    global $wpdb;
    $tablaValidate = $wpdb->prefix . 'user_validate_register';
    $tablaRegister = $wpdb->prefix . 'user_excel_register';
    $tablaAdmin = $wpdb->prefix . 'user_admin_register';
    $tablaParameters = $wpdb->prefix . 'user_parameters';
    $sql_valid = "DROP TABLE IF EXISTS $tablaValidate;";
    $sql_register = "DROP TABLE IF EXISTS $tablaRegister;";
    $sqlAdmin = "DROP TABLE IF EXISTS $tablaAdmin;";
    $sqlParameters = "DROP TABLE IF EXISTS $tablaParameters;";
    $wpdb->query($sqlParameters);
    $wpdb->query($sql_valid);
    $wpdb->query($sql_register);
    $wpdb->query($sqlAdmin);
}
register_deactivation_hook(__FILE__, 'form_login_users_desactivate');

// Función para agregar una página en el menú de administración
function form_login_users_menu()
{
    add_menu_page(
        'Form login access', // Título de la página
        'Login KCP', // Título del menú
        'manage_options', // Capacidad requerida para acceder a la página
        'form-login-access', // Slug de la página
        'form_login_access_page', // Función que muestra el contenido de la página
        'dashicons-admin-users', // Icono del menú
        30 // Posición del menú
    );
}
add_action('admin_menu', 'form_login_users_menu');

function clean_username($username) {
    // 1. Eliminar caracteres invisibles como saltos de línea, tabulaciones, espacios no rompibles
    $username = preg_replace('/[\x00-\x1F\x7F\xA0]/u', '', $username);

    // 2. Trim para eliminar espacios al inicio y final
    $username = trim($username);

    // 3. Remover caracteres especiales potencialmente peligrosos
    $username = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

    return $username;
}


// Función para mostrar la página de administración del plugin
function form_login_access_page()
{
    // Carga el archivo de vista de la página
    global $wpdb;
    $tabla = $wpdb->prefix . 'user_excel_register';
    $tablaValidate = $wpdb->prefix . 'user_validate_register';

    // Procesar nuevo registro
    if (isset($_POST['mi_plugin_excel_submit'])) {

        // Verifica que se haya subido el archivo
        if ($_FILES['archivo_excel']['error'] === UPLOAD_ERR_OK) {

            // Validación de la extensión del archivo
            $extension = pathinfo($_FILES['archivo_excel']['name'], flags: PATHINFO_EXTENSION);
            if ($extension != 'xlsx' && $extension != 'xls' && $extension != 'csv') {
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
                echo '<form method="post" action="">';
                echo '<button type="submit" name="redirect">Intentar de nuevo</button>';
                echo '</form>';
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

                $username = clean_username($datos_fila[0]);
                $date_register = !empty($datos_fila[1]) ? $datos_fila[1] : '0000-00-00';
                $date_time = !empty($datos_fila[2]) ? $datos_fila[2] : '00:00:00';

                $wpdb->insert(
                    $tablaValidate,
                    array(
                        'username' => $username,
                        'date_register' => $date_register,
                        'date_time' => $date_time
                    ),
                    array('%s', '%s', '%s')
                );
            }
        } else {
            echo 'Error al subir el archivo';
        }
    }

    //Obtener los registos de la base de datos
    $registros = $wpdb->get_results("SELECT * FROM $tabla");
    $registros_user = $wpdb->get_results("SELECT * FROM $tablaValidate");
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
                        <input type="submit" value="Cargar archivo" name="mi_plugin_excel_submit"
                            id="mi_plugin_excel_submit">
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
                <th>Shorcode campus</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input style="width: 14rem;" type="text" value="[form_login_shortcode]" readonly></td>
                <td><input style="width: 14rem;" type="text" value="[form_admin_shortcode]" readonly></td>
                <td><input style="width: 14rem;" type="text" value="[kcp_shortcode]" readonly></td>
            </tr>
        </tbody>
    </table>

    <!-- Tabla con los registros existentes -->
    <h2 class="h2-title">Registros Existentes</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>Usuario</th>
                <th>Fecha ingreso</th>
                <th>Hora ingreso</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($registros as $registro) { ?>
                <tr>
                    <td>
                        <?php echo $registro->username; ?>
                    </td>
                    <td>
                        <?php echo $registro->date_register; ?>
                    </td>
                    <td>
                        <?php echo $registro->date_time; ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <!-- Tabla con los registros existentes -->
    <h2 class="h2-title">Base de datos cargada</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>Usuario</th>
                <th>Fecha</th>
                <th>Hora</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($registros_user as $registro) { ?>
                <tr>
                    <td>
                        <?php echo $registro->username; ?>
                    </td>
                    <td>
                        <?php echo $registro->date_register; ?>
                    </td>
                    <td>
                        <?php echo $registro->date_time; ?>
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
    $tabla = $wpdb->prefix . 'user_excel_register';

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



// Get parameters
function getParameters()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/get_parameters/',
        array(
            'methods' => 'GET',
            'callback' => 'getParametersFunction'
        )
    );
}
add_action('rest_api_init', 'getParameters');


function getParametersFunction()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'user_parameters';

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


function clean_and_validate_email($email) {
    // 1. Eliminar caracteres invisibles o especiales (espacios no rompibles, saltos de línea, etc.)
    $email = trim(preg_replace('/[\x00-\x1F\x7F\xA0]/u', '', $email));

    // 2. Validar que el resultado sea un correo válido
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false; // Retorna falso si el email no es válido
    }

    return $email; // Retorna el correo limpio si es válido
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
    $tabla = $wpdb->prefix . 'user_validate_register';

    $mail = $request->get_param('mail');

    // Obtener y limpiar el parámetro
    $mail = trim($request->get_param('mail'));

    $sql = $wpdb->prepare("SELECT * FROM $tabla wuvr WHERE RTRIM(LTRIM((wuvr.username))) = RTRIM(LTRIM((%s)));", $mail);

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

//Update field register
function insertFieldRegister()
{
    register_rest_route(
        'custom-api/v1',
        '/api-json/v1/insert_field_register/',
        array(
            'methods' => 'POST',
            'callback' => 'insertFieldRegisterFunction'
        )
    );
}
add_action('rest_api_init', 'insertFieldRegister');
function insertFieldRegisterFunction($request)
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'user_excel_register';
    $tablaParameters = $wpdb->prefix . 'user_parameters';
    $tablaAdmin = $wpdb->prefix . 'user_admin_register';

    $username = sanitize_text_field($request->get_param('username'));
    $date_register = sanitize_text_field($request->get_param('date_register'));
    $date_time = sanitize_text_field($request->get_param('date_time'));

    //Actualizar registro
    $sql = $wpdb->prepare("INSERT INTO $tabla (username, date_register, date_time) VALUES (%s, %s, %s)", $username, $date_register, $date_time);
    $wpdb->query($sql);

    // Verificar si se actualizó correctamente
    $updated_rows = $wpdb->rows_affected;

    if ($updated_rows <= 0) {
        return new WP_Error('insert_failed', 'No se actualizo el registro', array('status' => 500));
    }

    $sqlParmeters = $wpdb->prepare("SELECT * FROM $tablaParameters");
    $sqlAdmin = $wpdb->prepare("SELECT * FROM $tablaAdmin");

    // Consulta los registros de la base de datos
    $registros = $wpdb->get_results($sqlParmeters);
    $registrosAdmin = $wpdb->get_results($sqlAdmin);

    // Devuelve los datos en formato JSON
    $response = rest_ensure_response($registros);
    $responseAdmin = rest_ensure_response($registrosAdmin);

    $key = $responseAdmin->data[0]->password_admin;

    $payload = [
        "usuario" => $username,
        "data" => $response->data,
        "exp" => time() + 3600
    ];

    // Incluye la librería JWT
    require_once __DIR__ . '/vendor/autoload.php';

    $token = JWT::encode($payload, $key, 'HS256');

    $response_data = array(
        'message' => 'Registro ingresado exitosamente',
        'data' => $token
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


/************************************ FRONTEND ************************************/

// Add the shortcode function for renderer

function kcp_function_shortcode()
{
    // Add the HTML
    $kcp_html = '
        <iframe
            id="iframeKCP"
            sandbox="allow-scripts allow-same-origin allow-popups"
            referrerpolicy="no-referrer"
            loading="lazy"
            allowfullscreen
        >
        </iframe>
    ';

    //Add the style
    $kcp_style = '<style>
        * {
            margin: 0;
            padding: 0;
            border: 0;
            overflow: hidden;
        }
        html,
        body {
            width: 100%;
            height: 100%;
        }
        iframe {
            width: 100vw !important;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: none;
        }
    </style>';

    //Add the script
    $kcp_script = '
        <script src="https://cdn.jsdelivr.net/npm/jwt-decode/build/jwt-decode.min.js"></script>
        <script>
            document.addEventListener("DOMContentLoaded", async function () {
                var urlApiPhp = window.location.origin + "/wp-json/custom-api/v1/api-json/v1";
                var iframe = document.getElementById("iframeKCP");

                async function getToken() {
                try {
                    let token = localStorage.getItem("1HZtGuiX9Fz8DZo4");
                    if (!token) {
                    console.log("No hay token guardado.");
                    window.location.href = "https://campuskcp.com";
                    return;
                    }
                    let decoded = jwt_decode(token);
                    console.log(
                    "Usuario: " +
                        decoded.usuario +
                        "\nExpiración: " +
                        new Date(decoded.exp * 1000)
                    );
                    let link = JSON.parse(decoded?.data[0].links);
                    const currentTime = Date.now() / 1000;
                    if (decoded.exp < currentTime) {
                    console.log("Token expirado");
                    window.location.href = link.link_three;
                    } else {
                    if (link && link.link_one) {
                        iframe.src = link.link_one;
                        iframe.style.display = "block";
                    } else {
                        console.log("No se encontró una URL válida en el token.");
                    }
                    }
                } catch (error) {
                    console.error("Error:", error);
                }
                }

                getToken();
            });
        </script>
    ';

    // Return the code
    return $kcp_html . $kcp_style . $kcp_script;
}

// Register the shortcode
add_shortcode('kcp_shortcode', 'kcp_function_shortcode');


function form_login_function_shortcode()
{
    // Add the HTML
    $form_login_html = '
        <div class="pop-up-modal"></div>
        <div id="loader" style="display: none;">
        <div class="wrapper">
            <div class="circle"></div>
            <div class="circle"></div>
            <div class="circle"></div>
            <div class="shadow"></div>
            <div class="shadow"></div>
            <div class="shadow"></div>
        </div>
        </div>
        <div class="div-content-window">
        <div class="div-content-section">
            <div class="form-inputs">
                <input
                id="name"
                name="your-name"
                class="input-form user_mail"
                type="text"
                placeholder="Correo corporativo"
                required
                autocomplete="off"
                />
                <button class="input-form-button btn-enviar">Ingresar</button>
            </div>
        </div>
        </div>
    ';

    //Add the style
    $form_login_style = '<style>
        .wrapper {
            width: 200px;
            height: 60px;
            position: relative;
            z-index: 1;
        }

        .circle {
            width: 20px;
            height: 20px;
            position: absolute;
            border-radius: 50%;
            background-color: #fff;
            left: 15%;
            transform-origin: 50%;
            animation: circle7124 0.5s alternate infinite ease;
        }

        @keyframes circle7124 {
            0% {
            top: 60px;
            height: 5px;
            border-radius: 50px 50px 25px 25px;
            transform: scaleX(1.7);
            }

            40% {
            height: 20px;
            border-radius: 50%;
            transform: scaleX(1);
            }

            100% {
            top: 0%;
            }
        }

        .circle:nth-child(2) {
            left: 45%;
            animation-delay: 0.2s;
        }

        .circle:nth-child(3) {
            left: auto;
            right: 15%;
            animation-delay: 0.3s;
        }

        .shadow {
            width: 20px;
            height: 4px;
            border-radius: 50%;
            background-color: rgba(0, 0, 0, 0.9);
            position: absolute;
            top: 62px;
            transform-origin: 50%;
            z-index: -1;
            left: 15%;
            filter: blur(1px);
            animation: shadow046 0.5s alternate infinite ease;
        }

        @keyframes shadow046 {
            0% {
            transform: scaleX(1.5);
            }

            40% {
            transform: scaleX(1);
            opacity: 0.7;
            }

            100% {
            transform: scaleX(0.2);
            opacity: 0.4;
            }
        }

        .shadow:nth-child(4) {
            left: 45%;
            animation-delay: 0.2s;
        }

        .shadow:nth-child(5) {
            left: auto;
            right: 15%;
            animation-delay: 0.3s;
        }

        #loader {
            display: grid;
            place-content: center;
            position: fixed;
            z-index: 10;
            opacity: 0.7;
            background-color: black;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
        }
        .div-content-window {
            height: 100%;
            width: 100%;
            display: grid;
            place-content: center;
            z-index: 2;
        }

        .form-inputs {
            gap: 10px;
            display: flex;
            flex-wrap: wrap;
            width: 35rem;
            justify-content: space-between;
        }

        .input-form {
            padding: 0.5rem 0.7rem;
            border: 1px solid transparent;
            border-radius: 25px !important;
            color: #2b2020;
            width: 100%;
            outline: none;
        }

        .input-form-button {
            padding: 0.5rem 0.7rem;
            border: 1px solid #c5c5c5;
            background-color: transparent;
            border-radius: 25px;
            color: #fff;
            cursor: pointer;
            outline: none;
            width: 100%;
        }

        .input-form-button:focus,
        .input-form-button:hover,
        .input-form-button:active {
            background-color: #3277ff !important;
        }

        h2.confirm-modal {
            color: #fff;
            font-family: "Red Hat Display", Sans-serif;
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

        .div-politicas {
            display: flex;
            gap: 15px;
            align-items: center;
            margin: 0.5rem 0;
            padding: 0 1rem;
        }

        .text-politicas {
            color: #fff;
        }

        p.p-modal-message {
            color: #fff;
            font-family: "Red Hat Display", Sans-serif;
            font-size: 22px;
            font-weight: 500;
            letter-spacing: 1.5px;
        }

        /*Modal */
        .pop-up-modal {
            display: none;
            position: fixed;
            top: 30%;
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

        .aceptar-button {
            text-decoration: none;
            position: relative;
            border: none;
            font-family: "Red Hat Display", Sans-serif;
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            background-color: #3277ff !important;
            color: #ffffff;
            border-style: none;
            border-radius: 100px;
            width: 20rem;
            height: max-content;
            line-height: 2em;
            text-align: center;
            background: #03a9f4;
            background-size: 300%;
            border-radius: 30px;
            z-index: 1;
            cursor: pointer;
            box-shadow: 0 15px 25px -4px rgba(0, 0, 0, 0.5),
                inset 0 -3px 4px -1px rgba(0, 0, 0, 0.2),
                0 -10px 15px -1px rgba(255, 255, 255, 0.6),
                inset 0 3px 4px -1px rgba(255, 255, 255, 0.2),
                inset 0 0 5px 1px rgba(255, 255, 255, 0.8),
                inset 0 20px 30px 0 rgba(255, 255, 255, 0.2);
            transition: all 300ms cubic-bezier(0.23, 1, 0.32, 1);
        }

        .cancel-button {
            text-decoration: none;
            position: relative;
            border: none;
            font-size: 14px;
            font-weight: 700;
            font-family: inherit;
            color: #000;
            width: 9em;
            height: 3em;
            line-height: 2em;
            text-align: center;
            background-color: rgb(255, 56, 86);
            background-size: 300%;
            border-radius: 30px;
            z-index: 1;
            cursor: pointer;
            box-shadow: 0 15px 25px -4px rgba(0, 0, 0, 0.5),
                inset 0 -3px 4px -1px rgba(0, 0, 0, 0.2),
                0 -10px 15px -1px rgba(255, 255, 255, 0.6),
                inset 0 3px 4px -1px rgba(255, 255, 255, 0.2),
                inset 0 0 5px 1px rgba(255, 255, 255, 0.8),
                inset 0 20px 30px 0 rgba(255, 255, 255, 0.2);
            transition: all 300ms cubic-bezier(0.23, 1, 0.32, 1);
        }

        .div-content-h1 {
            color: #fff;
        }

        .div-slogan {
            width: 100%;
            padding: 0.5rem;
        }

        .div-content-section {
            display: flex;
            width: 100%;
        }

        .div-img-bg {
            position: fixed;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            height: 100%;
        }

        .img-bg {
            width: 100%;
            height: 100%;
            object-fit: fill;
        }

        .icon-footer {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 25%;
        }

        .text-footer {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 75%;
        }

        .text-footer>p {
            color: #fff;
        }

        .div-logo>img {
            width: 100%;
        }

        @media screen and (min-width: 481px) and (max-width: 767px) {
            .div-content-section {
                display: block;
                height: 100%;
            }

            .div-slogan {
                padding: 1rem 4rem;
                text-align: center;
            }

            .div-content-window {
                display: flex;
                flex-direction: column;
                position: relative;
                z-index: 2;
                align-items: center;
                justify-items: center;
            }

            .form-inputs {
                display: flex;
                justify-content: center;
                width: 100%;
            }

            .main-form {
                width: 100%;
                padding: 1rem 3.5rem;
            }

            .pop-up-modal {
                display: none;
                position: fixed;
                top: 30%;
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

            h2.confirm-modal {
                color: #fff;
                font-family: "Red Hat Display", Sans-serif;
                font-size: 30px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 1.5px;
            }

            p.p-modal-message {
                color: #fff;
                font-family: "Red Hat Display", Sans-serif;
                font-size: 18px;
                font-weight: 500;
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
            .div-content-section {
                display: block;
                height: 100%;
            }

            .div-slogan {
                padding: 1rem 4rem;
                text-align: center;
            }

            .div-content-window {
                display: flex;
                flex-direction: column;
                position: relative;
                z-index: 2;
                align-items: center;
                justify-items: center;
            }

            .form-inputs {
                gap: 1rem;
                display: flex;
                width: 100%;
            }

            .pop-up-modal {
                display: none;
                position: fixed;
                top: 30%;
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

            h2.confirm-modal {
                color: #fff;
                font-family: "Red Hat Display", Sans-serif;
                font-size: 30px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 1.5px;
            }

            p.p-modal-message {
                color: #fff;
                font-family: "Red Hat Display", Sans-serif;
                font-size: 18px;
                font-weight: 500;
                letter-spacing: 1.5px;
            }
        }
    </style>';

    //Add the script
    $form_login_script = '
        <script src="https://cdn.jsdelivr.net/npm/jwt-decode/build/jwt-decode.min.js"></script>
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                //Variables del formulario
                var usersRegistresNow = [];
                var cancelLoop = false;
                var loader = document.getElementById("loader");
                var urlApiPhp = window.location.origin + "/wp-json/custom-api/v1/api-json/v1";

                const yourEmail = document.querySelector("input.user_mail");
                const submit = document.querySelector("button.btn-enviar");

                submit.addEventListener("click", submitForm);

                function showLoader(){
                loader.style.display = "grid";
                }

                function hiddenLoader(){
                loader.style.display = "none";
                }

                async function validateUserRegister(body) {
                let userExist = [];
                await fetch(`${urlApiPhp}/user_exists/?mail=${body.yourEmail.trim()}`, {
                    method: "POST",
                    headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    },
                })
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
                hiddenLoader();
                }

                function openModal(title, message) {
                hiddenLoader();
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
                return [];
                }

                async function saveUserRegister(body) {
                let res = [];
                await fetch(
                    `${urlApiPhp}/insert_field_register/?username=${body.username}&date_register=${body.date_register}&date_time=${body.date_time}`,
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
                    res = result;
                    })
                    .catch((error) => {
                    res = error;
                    console.error("Error: ", error);
                    });
                return res;
                }

                //Funcion para convertir fecha
                function convertDateForSave(time) {
                const year = time.getFullYear();
                const month = String(time.getMonth() + 1).padStart(2, "0");
                const day = String(time.getDate()).padStart(2, "0");
                const fechaFormateada = `${year}-${month}-${day}`;
                return fechaFormateada;
                }

                //Funcion para convertir fecha
                function convertTimeForSave(time) {
                const hours = String(time.getHours()).padStart(2, "0");
                const minutes = String(time.getMinutes()).padStart(2, "0");
                const seconds = String(time.getSeconds()).padStart(2, "0");
                const fechaFormateada = `${hours}:${minutes}:${seconds}`;
                return fechaFormateada;
                }

                async function saveToken(token) {
                try {
                    let decoded = jwt_decode(token);
                    localStorage.setItem("1HZtGuiX9Fz8DZo4", token);
                    let link = JSON.parse(decoded.data[0].links);
                    window.location.href = link.link_two;
                } catch (error) {
                    openModal(
                    "¡Lo sentimos!",
                    "Error en el inicio de sesión."
                    );
                }
                }

                async function submitForm() {
                let bodyValues = {
                    yourEmail: yourEmail.value.trim(),
                };

                //Validar que no hayan campos vacios
                const valueEmpty = validateEmptyFields(bodyValues);

                if (!valueEmpty.length == 0) {
                    openModal("¡Lo sentimos!", valueEmpty[0].message);
                    return;
                }

                showLoader();

                const userValid = await validateUserRegister(bodyValues);

                if (userValid.length > 0 && userValid[0].username != "") {
                    const fechaActual = new Date();
                    const timestampRegister = convertDateForSave(fechaActual);
                    const timestampTime = convertTimeForSave(fechaActual);

                    let bodySave = {
                    username: bodyValues.yourEmail,
                    date_register: timestampRegister,
                    date_time: timestampTime,
                    };

                    const save = await saveUserRegister(bodySave);
                    if (save?.message && save?.data) {
                    saveToken(save?.data);
                    }

                    setTimeout(() => {
                    location.reload();
                    }, 3000);
                } else {
                    openModal(
                    "¡Lo sentimos!",
                    "Si presentas inconveniente para ingresar, contacta a tu ejecutivo de KCP."
                    );
                }
                }
            });
        </script>
    ';

    // Return the code
    return $form_login_html . $form_login_style . $form_login_script;
}

// Register the shortcode
add_shortcode('form_login_shortcode', 'form_login_function_shortcode');




function form_admin_function_shortcode()
{
    // Add the HTML
    $user_admin_html = '
        <div class="pop-up-modal"></div>
        <div class="pop-up-modal-input"></div>
        <div class="centered">
            <button class="btn_export input-form-button btn-enviar">Descargar</button>
        </div>
    ';

    //Add the style
    $user_admin_style = '<style>
        * {
            padding: 0;
            margin: 0;
        }

        :root {
            color-scheme: light dark;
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
            font-family: "Red Hat Display", Sans-Serif;
            color: white;
        }

        input[type="button"].btn_export {
            font-family: "Red Hat Display", Sans-serif;
            font-size: 24px;
            font-weight: 800;
            fill: #3277ff;
            color: #3277ff;
            background-color: #ffffff;
            border-radius: 30px 30px 30px 30px;
            padding: 0.75rem 2rem 0.75rem 2rem;
            text-align: center;
            transition: all 0.3s;
        }

        .pop-up-modal {
            display: none;
            position: fixed;
            top: 30%;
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

        .pop-up-modal-input {
            display: none;
            position: fixed;
            top: 30%;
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

        .aceptar-button {
            padding: 5px 20px;
            text-decoration: none;
            position: relative;
            border: none;
            font-family: "Red Hat Display", Sans-serif;
            font-weight: 800;
            text-transform: uppercase;
            background-color: #3277ff !important;
            color: #ffffff;
            border-style: none;
            border-radius: 100px;
            line-height: 2em;
            text-align: center;
            background: #03a9f4;
            background-size: 300%;
            border-radius: 30px;
            width: 20rem;
            z-index: 1;
            cursor: pointer;
            box-shadow: 0 15px 25px -4px rgba(0, 0, 0, 0.5),
            inset 0 -3px 4px -1px rgba(0, 0, 0, 0.2),
            0 -10px 15px -1px rgba(255, 255, 255, 0.6),
            inset 0 3px 4px -1px rgba(255, 255, 255, 0.2),
            inset 0 0 5px 1px rgba(255, 255, 255, 0.8),
            inset 0 20px 30px 0 rgba(255, 255, 255, 0.2);
            transition: all 300ms cubic-bezier(0.23, 1, 0.32, 1);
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

        .input-form-button {
            padding: 0.5rem 0.7rem;
            border: 1px solid #c5c5c5;
            background-color: transparent;
            border-radius: 25px;
            color: #fff;
            cursor: pointer;
            outline: none;
            transition: all 0.3s;
            z-index: 10;
            position: relative;
            width: 38rem;
        }

        .input-form-button:focus,
        .input-form-button:hover,
        .input-form-button:active {
            scale: 1.1;
            background-color: #3277ff !important;
        }

        @media screen and (max-width: 479px) {
            .pop-up-modal {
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

            .input-form-button {
            padding: 0.5rem 0.7rem;
            border: 1px solid #c5c5c5;
            background-color: transparent;
            border-radius: 25px;
            color: #fff;
            cursor: pointer;
            outline: none;
            transition: all 0.3s;
            z-index: 10;
            position: relative;
            width: 15rem;
            }
        }

        @media screen and (min-width: 481px) and (max-width: 767px) {
            .pop-up-modal {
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
        }
    </style>';

    //Add the script
    $user_admin_script = '
        <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.0.0/crypto-js.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js"></script>
        <script>
            var userAll = [];
            var password = "";
            var urlApiPhp = window.location.origin + "/wp-json/custom-api/v1/api-json/v1";
            const btnAdmin = document
                .querySelector(".btn_export")
                .addEventListener("click", admin);

            function admin() {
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

            async function getUsersRegister() {
                let count = -1;
                const users = await fetch(`${urlApiPhp}/get_users_registers`)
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
                inputValue = input?.value;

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
                document
                    .querySelector(".aceptar-button")
                    .addEventListener("click", closeModal);
                }, 1000);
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
                    { key: "username", header: "Correo electrónico" },
                    { key: "date_register", header: "Fecha Registro" },
                    { key: "date_time", header: "Hora Registro" },
                ];

                // Agrega los datos reales a la hoja de cálculo
                userAll.forEach((user) => {
                    ws.addRow({
                    username: user.username,
                    date_register: user.date_register,
                    date_time: user.date_time,
                    });
                });

                // Genera y descarga el archivo Excel
                wb.xlsx.writeBuffer().then(function (buffer) {
                    saveAs(
                    new Blob([buffer], { type: "application/octet-stream" }),
                    workbookName
                    );
                });
                } else {
                openModal("Actualmente no ha ingresado ningun usuario");
                window.location.reload();
                return;
                }
            }
        </script>';

    // Return the code
    return $user_admin_html . $user_admin_style . $user_admin_script;
}

// Register the shortcode
add_shortcode('form_admin_shortcode', 'form_admin_function_shortcode');


?>