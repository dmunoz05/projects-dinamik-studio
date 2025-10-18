<?php
/*
Plugin Name: Excel de Usuarios de Bingo
Plugin URI: http://www.wordpress.org
Description: Plugin para ingresar excel con usuarios 
Author: Daniel Muñoz
Version: 2.0
Author URI: https://github.com/dmunoz05
*/

//Evitar acceso directo al archivo
if (!defined('ABSPATH')) {
    exit;
}

//Función de activación del plugin
function mi_plugin_excel_bingo_activation()
{
    //Crea la tabla en la base de datos si no existe
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_bingo';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $tabla (
            id INT NOT NULL AUTO_INCREMENT,
            tipid VARCHAR(10) NOT NULL,
            numide VARCHAR(20) NOT NULL,
            tipo_prestador VARCHAR(10) NOT NULL,
            ciudad VARCHAR(20) NOT NULL,
            apreciado VARCHAR(20) NOT NULL,
            doctor VARCHAR(20) NOT NULL,
            nombre VARCHAR(50) NOT NULL,
            especialidad VARCHAR(50) NOT NULL,
            correo VARCHAR(50) NOT NULL,
            telefono VARCHAR(50)NOT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'mi_plugin_excel_bingo_activation');


//Funcion de desactivacion del plugin
function mi_plugin_excel_bingo_desactivation()
{
    //Elimina la tabla de la base de datos al desactivar el plugin
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_bingo';
    $wpdb->query("DROP TABLE IF EXISTS $tabla");
}
register_deactivation_hook(__FILE__, 'mi_plugin_excel_bingo_desactivation');


// Función para agregar una página en el menú de administración
function mi_plugin_excel_bingo_menu()
{
    add_menu_page(
        'Excel asistentes',
        'Excel asistentes',
        'manage_options',
        'mi-plugin-excel-credit',
        'mi_plugin_excel_bingo_admin_page',
        'dashicons-groups',
        20
    );
}
add_action('admin_menu', 'mi_plugin_excel_bingo_menu');


// Función para mostrar la página de administración del plugin
function mi_plugin_excel_bingo_admin_page()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'users_excel_bingo';


    // Procesar nuevo registro
    if (isset($_POST['mi_plugin_excel_bingo_submit'])) {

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

                $tipid = $datos_fila[0];
                $numide =  $datos_fila[1];
                $tipo_prestador = $datos_fila[2];
                $ciudad = $datos_fila[3];
                $apreciado = $datos_fila[4];
                $doctor = $datos_fila[5];
                $nombre = $datos_fila[6];  
                $especialidad = $datos_fila[7];  
                $correo = $datos_fila[8];  
                $telefono = $datos_fila[9];               

                $wpdb->insert(
                    $tabla,
                    array('tipid' => $tipid, 'numide' => $numide, 'tipo_prestador' => $tipo_prestador, 'ciudad' => $ciudad, 'apreciado' => $apreciado, 'doctor' => $doctor, 'nombre' => $nombre, 'especialidad' => $especialidad, 'correo' => $correo, 'telefono' => $telefono),
                    array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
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
                        <input type="submit" value="Cargar archivo" name="mi_plugin_excel_bingo_submit"
                            id="mi_plugin_excel_bingo_submit">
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
                <th>tipid</th>
                <th>numide</th>
                <th>tipo_prestador</th>
                <th>ciudad</th>
                <th>apreciado</th>
                <th>doctor</th>
                <th>nombre</th>
                <th>especialidad</th>
                <th>correo</th>
                <th>telefono</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($registros as $registro) { ?>
                <tr>
                    <td>
                        <?php echo $registro->tipid; ?>
                    </td>
                    <td>
                        <?php echo $registro->numide; ?>
                    </td>
                    <td>
                        <?php echo $registro->tipo_prestador; ?>
                    </td>
                    <td>
                        <?php echo $registro->ciudad; ?>
                    </td>
                    <td>
                        <?php echo $registro->apreciado; ?>
                    </td>
                    <td>
                        <?php echo $registro->doctor; ?>
                    </td>
                    <td>
                        <?php echo $registro->nombre; ?>
                    </td>
                    <td>
                        <?php echo $registro->especialidad; ?>
                    </td>
                    <td>
                        <?php echo $registro->correo; ?>
                    </td>
                    <td>
                        <?php echo $registro->telefono; ?>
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

?>