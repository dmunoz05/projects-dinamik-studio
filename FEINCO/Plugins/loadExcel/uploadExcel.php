<?php
/*
Plugin Name: Excel de Usuarios
Plugin URI: http://www.wordpress.org
Description: Plugin para ingresar excel con usuarios 
Author: Daniel Muñoz
Version: 1.0
Author URI: http//www.xyz.com
*/

//Evitar acceso directo al archivo
if (!defined('ABSPATH')) {
    exit;
}

//Función de activación del plugin
function mi_plugin_excel_credit_activation()
{
    //Crea la tabla en la base de datos si no existe
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_credit';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $tabla (
            id INT NOT NULL AUTO_INCREMENT,
            tipo_identificacion VARCHAR(100) NOT NULL,
            nro_identificacion VARCHAR(100) NOT NULL,
            nombre VARCHAR(100) NOT NULL,
            ahorros VARCHAR(100) NOT NULL,
            aportes VARCHAR(100) NOT NULL, 
            cartera VARCHAR(100) NOT NULL,    
            servicios VARCHAR(100) NOT NULL,   
             contrasena VARCHAR(10) NOT NULL DEFAULT SUBSTRING(MD5(RAND()), 1, 10),
            PRIMARY KEY (id)
        ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'mi_plugin_excel_credit_activation');


//Funcion de desactivacion del plugin
function mi_plugin_excel_credit_desactivation()
{
    //Elimina la tabla de la base de datos al desactivar el plugin
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_credit';
    $wpdb->query("DROP TABLE IF EXISTS $tabla");
}
register_deactivation_hook(__FILE__, 'mi_plugin_excel_credit_desactivation');


// Función para agregar una página en el menú de administración
function mi_plugin_excel_credit_menu()
{
    add_menu_page(
        'Excel usuarios',
        'Excel usuarios',
        'manage_options',
        'mi-plugin-excel-credit',
        'mi_plugin_excel_credit_admin_page',
        'dashicons-groups',
        20
    );
}
add_action('admin_menu', 'mi_plugin_excel_credit_menu');


//Genarar contraseña random para cada usuario
function generateRandomPassword($length = 12)
{
    // Caracteres que se utilizarán para generar la contraseña
    $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%?¿&*/=()-_';

    // Genera una cadena de bytes aleatorios
    $bytes = random_bytes($length);

    // Convierte los bytes en una cadena legible utilizando los caracteres definidos
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $index = ord($bytes[$i]) % strlen($characters);
        $password .= $characters[$index];
    }

    return $password;
}


// Función para mostrar la página de administración del plugin
function mi_plugin_excel_credit_admin_page()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_credit';


    // Procesar nuevo registro
    if (isset($_POST['mi_plugin_excel_credit_submit'])) {

        // Verifica que se haya subido el archivo        
        if ($_FILES['archivo_excel']['error'] === UPLOAD_ERR_OK) {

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
            $objPHPExcel = \PhpOffice\PhpSpreadsheet\IOFactory::load($archivo_temporal);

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

                // Aquí puedes procesar cada celda de la fila y guardar los datos en la base de datos
                $datos_fila = array();
                foreach ($celdas as $celda) {
                    $datos_fila[] = $celda->getValue();
                }

                $tipo_identificacion = $datos_fila[0];
                $nro_identificacion = $datos_fila[1];
                $nombre = $datos_fila[2];
                $ahorros = $datos_fila[3];
                $aportes = $datos_fila[4];
                $cartera = $datos_fila[5];
                $servicios = $datos_fila[6];                
                // $contrasena = generateRandomPassword();

                $wpdb->insert(
                    $tabla,
                    array('tipo_identificacion' => $tipo_identificacion, 'nro_identificacion' => $nro_identificacion, 'nombre' => $nombre, 'ahorros' => $ahorros, 'aportes' => $aportes, 'cartera' => $cartera, 'servicios' => $servicios),
                    array('%s', '%s', '%s', '%s', '%s', '%s', '%s'),
                );

            }
        }
    }

    //Obtener los registos de la base de datos
    $registros = $wpdb->get_results("SELECT * FROM $tabla");
    ?>

    <style>
        .div-content-row-inputs {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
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
            width: auto;
            margin: 1rem;
            position: relative;
            display: flex;
            justify-content: space-between;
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
                        <label for="archivo_excel">Selecciona un archivo Excel:</label>
                        <input type="file" name="archivo_excel" id="archivo_excel">
                        <input type="submit" value="Cargar archivo" name="mi_plugin_excel_credit_submit"
                            id="mi_plugin_excel_credit_submit">
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla con los registros existentes -->
    <h2 class="h2-title">Registros Existentes</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>Tipo Identificación</th>
                <th>Nro Identificación</th>
                <th>Nombre</th>
                <th>Ahorros</th>
                <th>Aportes</th>
                <th>Cartera</th>
                <th>Servicios</th>
                <th>Contraseña</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($registros as $registro) { ?>
                <tr>
                    <td>
                        <?php echo $registro->tipo_identificacion; ?>
                    </td>
                    <td>
                        <?php echo $registro->nro_identificacion; ?>
                    </td>
                    <td>
                        <?php echo $registro->nombre; ?>
                    </td>
                    <td>
                        <?php echo $registro->ahorros; ?>
                    </td>
                    <td>
                        <?php echo $registro->aportes; ?>
                    </td>
                    <td>
                        <?php echo $registro->cartera; ?>
                    </td>
                    <td>
                        <?php echo $registro->servicios; ?>
                    </td>
                    <td>
                        <?php echo $registro->contrasena; ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <script>
        var cardAddCard = document.querySelector(".card-add-cards");
        var btnAddCard = document.querySelector(".btn_add_card");

        btnAddCard.addEventListener("click", function () {
            cardAddCard.classList.toggle("display");
            let cardEditCard = document.querySelector(".card-edit-cards");

            if (cardEditCard) {
                cardEditCard.remove();
            }
        });
    </script>
    <?php
}

// Registro del endpoint personalizado para tipos de crédito 2
function custom_api_excel_users()
{
    register_rest_route(
        'custom-api/v1',
        '/excel-users',
        array(
            'methods' => 'GET',
            'callback' => 'custom_api_get_excel_users',
        )
    );
}
add_action('rest_api_init', 'custom_api_excel_users');

// Función de devolución de llamada para el endpoint personalizado
function custom_api_get_excel_users($request)
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_credit';

    $sql = "SELECT * FROM $tabla";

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


?>