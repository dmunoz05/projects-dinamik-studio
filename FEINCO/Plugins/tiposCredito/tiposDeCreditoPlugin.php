<?php
/*
Plugin Name: Tipos de Crédito
Plugin URI: http://www.wordpress.org
Description: Plugin para ingresar los tipos de crédito que maneja feinco para usar la información en el simulador
Author: Daniel Muñoz
Version: 1.0
Author URI: http//www.xyz.com
*/

//Evitar acceso directo al archivo
if (!defined('ABSPATH')) {
    exit;
}

//Función de activación del plugin
function mi_plugin_simulator_credit_activation()
{
    //Crea la tabla en la base de datos si no existe
    global $wpdb;
    $tabla = $wpdb->prefix . 'type_credit_dates';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $tabla (
            id INT NOT NULL AUTO_INCREMENT,
            title VARCHAR(500) NOT NULL,
            type_credit VARCHAR(500) NOT NULL,
            requirements VARCHAR(500) NOT NULL,
            max_amount VARCHAR(500) NOT NULL,
            term VARCHAR(500) NOT NULL, 
            rate VARCHAR(500) NOT NULL,    
            warranty VARCHAR(500) NOT NULL,   
            description_credit VARCHAR(500),   
            PRIMARY KEY (id)
        ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'mi_plugin_simulator_credit_activation');


//Funcion de desactivacion del plugin
function mi_plugin_simulator_credit_desactivation()
{
    //Elimina la tabla de la base de datos al desactivar el plugin
    global $wpdb;
    $tabla = $wpdb->prefix . 'type_credit_dates';
    $wpdb->query("DROP TABLE IF EXISTS $tabla");
}
register_deactivation_hook(__FILE__, 'mi_plugin_simulator_credit_desactivation');


// Función para agregar una página en el menú de administración
function mi_plugin_simulator_credit_menu()
{
    add_menu_page(
        'Tipos de credito',
        'Tipos de credito',
        'manage_options',
        'mi-plugin-simulator-credit',
        'mi_plugin_simulator_credit_admin_page',
        'dashicons-money-alt',
        20
    );
}
add_action('admin_menu', 'mi_plugin_simulator_credit_menu');


// Función para mostrar la página de administración del plugin
function mi_plugin_simulator_credit_admin_page()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'type_credit_dates';

    // Procesar eliminación de registros
    if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $wpdb->delete($tabla, array('id' => $id), array('%d'));
    }

    // Procesar edicion de registros
    if (isset($_POST['mi_plugin_simulator_credit_submit_edit'])) {
        $id = intval($_POST['mi_plugin_simulator_credit_id_edit']);
        $title = sanitize_text_field($_POST['mi_plugin_simulator_title_credit_edit']);
        $type_credit = sanitize_text_field($_POST['mi_plugin_simulator_credit_type_credit_edit']);
        $requirements = sanitize_text_field($_POST['mi_plugin_simulator_credit_requirements_edit']);
        $max_amount = sanitize_text_field($_POST['mi_plugin_simulator_credit_max_amount_edit']);
        $term = sanitize_text_field($_POST['mi_plugin_simulator_credit_term_edit']);
        $rate = sanitize_text_field($_POST['mi_plugin_simulator_credit_rate_edit']);
        $warranty = sanitize_text_field($_POST['mi_plugin_simulator_credit_warranty_edit']);
        $description_credit = sanitize_text_field($_POST['mi_plugin_simulator_credit_description_credit_edit']);

        $wpdb->update(
            $tabla,
            array('title' => $title, 'type_credit' => $type_credit, 'requirements' => $requirements, 'max_amount' => $max_amount, 'term' => $term, 'rate' => $rate, 'warranty' => $warranty, 'description_credit' => $description_credit),
            array('id' => $id),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
            array('%d'),
        );
    }

    // Procesar nuevo registro
    if (isset($_POST['mi_plugin_simulator_credit_submit'])) {
        $title = sanitize_text_field($_POST['mi_plugin_simulator_title_credit']);
        $type_credit = sanitize_text_field($_POST['mi_plugin_simulator_credit_type_credit']);
        $requirements = sanitize_text_field($_POST['mi_plugin_simulator_credit_requirements']);
        $max_amount = sanitize_text_field($_POST['mi_plugin_simulator_credit_max_amount']);
        $term = sanitize_text_field($_POST['mi_plugin_simulator_credit_term']);
        $rate = sanitize_text_field($_POST['mi_plugin_simulator_credit_rate']);
        $warranty = sanitize_text_field($_POST['mi_plugin_simulator_credit_warranty']);
        $description_credit = sanitize_text_field($_POST['mi_plugin_simulator_credit_description_credit_edit']);

        $wpdb->insert(
            $tabla,
            array('title' => $title, 'type_credit' => $type_credit, 'requirements' => $requirements, 'max_amount' => $max_amount, 'term' => $term, 'rate' => $rate, 'warranty' => $warranty, 'description_credit' => $description_credit),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
        );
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
    </style>

    <div class="div-content-card-add">
        <input class="btn_add_card" type="submit" value="Agregar tipo de crédito">
    </div>

    <div class="div-content-card-complete card-add-cards">
        <div class="div-card-content-elements">
            <div class="first-rows">
                <h1 class="h1-agregar-card">
                    Agregar tipo de crédito
                </h1>
            </div>

            <form method="post" enctype="multipart/form-data">
                <div class="total-rows">
                    <div class="div-content-row-inputs">
                        <div class="grid-inputs">
                            <label class="text-labels">Titulo </label>
                            <input placeholder="Ordinario 1" type="text" class="input-styles" maxlength="100"
                                name="mi_plugin_simulator_title_credit" id="mi_plugin_simulator_title_credit" required />
                        </div>
                    </div>
                    <div class="div-content-row-inputs">
                        <div class="grid-inputs">
                            <label class="text-labels">Tipo de Crédito </label>
                            <input placeholder="Ordinario 1" type="text" class="input-styles" maxlength="100"
                                name="mi_plugin_simulator_credit_type_credit" id="mi_plugin_simulator_credit_type_credit"
                                required />
                        </div>
                    </div>
                    <div class="div-content-row-inputs">
                        <div class="grid-inputs">
                            <label class="text-labels">Monto Máximo </label>
                            <input type="text" class="input-styles" maxlength="15" placeholder="100 SMMLV"
                                name="mi_plugin_simulator_credit_max_amount" id="mi_plugin_simulator_credit_max_amount"
                                required />
                        </div>
                    </div>
                    <div class="div-content-row-inputs">
                        <div class="grid-inputs">
                            <label class="text-labels">Plazo </label>
                            <input placeholder="12 meses" type="text" class="input-styles" maxlength="10"
                                name="mi_plugin_simulator_credit_term" id="mi_plugin_simulator_credit_term" required />
                        </div>
                    </div>
                    <div class="div-content-row-inputs">
                        <div class="grid-inputs">
                            <label class="text-labels">Tasa </label>
                            <input placeholder="1.5 / 6.00" type="text" class="input-styles" maxlength="20"
                                name="mi_plugin_simulator_credit_rate" id="mi_plugin_simulator_credit_rate" required />
                        </div>
                    </div>
                </div>
                <div class="total-rows">
                    <div class="div-content-row-inputs">
                        <div class="grid-inputs">
                            <label class="text-labels">Requisito </label>
                            <textarea placeholder="Mínimo 2 meses de afiliación al Fondo..." type="area"
                                class="textarea-style" maxlength="200" name="mi_plugin_simulator_credit_requirements"
                                id="mi_plugin_simulator_credit_requirements" required></textarea>
                        </div>
                    </div>
                    <div class="div-content-row-inputs">
                        <div class="div-content-row-inputs">
                            <div class="grid-inputs">
                                <label class="text-labels">Garantía</label>
                                <textarea placeholder="Aportes + Ahorros y pagaré..." type="area" class="textarea-style"
                                    name="mi_plugin_simulator_credit_warranty" id="mi_plugin_simulator_credit_warranty"
                                    maxlength="200" required></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="total-rows">
                    <div class="div-content-row-inputs">
                        <div class="div-content-row-inputs">
                            <div class="grid-inputs">
                                <label class="text-labels">Descripción</label>
                                <textarea placeholder="Este crédito será habilidado y mediante convocatoria..." type="area"
                                    class="textarea-style-description" name="mi_plugin_simulator_credit_description_credit"
                                    id="mi_plugin_simulator_credit_description_credit" maxlength="300"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="total-rows">
                    <div class="div-content-button">
                        <input class="btn_update" type="submit" id="mi_plugin_simulator_credit_submit"
                            name="mi_plugin_simulator_credit_submit" value="Guardar">
                    </div>
                </div>
            </form>
        </div>
    </div>


    <!-- Tabla con los registros existentes -->
    <h2>Registros Existentes</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>Titulo</th>
                <th>Tipo crédito</th>
                <th>Requisitos</th>
                <th>Monto Maximo</th>
                <th>Plazo</th>
                <th>Tasa</th>
                <th>Garantía</th>
                <th>Editar</th>
                <th>Eliminar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($registros as $registro) { ?>
                <tr>
                    <td>
                        <?php echo $registro->title; ?>
                    </td>
                    <td>
                        <?php echo $registro->type_credit; ?>
                    </td>
                    <td>
                        <?php echo $registro->requirements; ?>
                    </td>
                    <td>
                        <?php echo $registro->max_amount; ?>
                    </td>
                    <td>
                        <?php echo $registro->term; ?>
                    </td>
                    <td>
                        <?php echo $registro->rate; ?>
                    </td>
                    <td>
                        <?php echo $registro->warranty; ?>
                    </td>
                    <td>
                        <a class="label-btns-actions" id="edit-card"
                            href="?page=mi-plugin-suite&action=edit&id=<?php echo $registro->id; ?>">Editar</a>
                    </td>
                    <td>
                        <a class="label-btns-actions"
                            href="?page=mi-plugin-simulator-credit'&action=delete&id=<?php echo $registro->id; ?>"
                            onclick="return confirm('¿Estás seguro de eliminar este registro?')">Eliminar</a>
                    </td>

                </tr>
            <?php } ?>
        </tbody>
    </table>

    <?php
    if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $registro = $wpdb->get_row($wpdb->prepare("SELECT * FROM $tabla WHERE id = %d", $id));
        ?>
        <div class="div_form_update <?php echo $_GET['action']; ?>">
            <div class="div-content-card-complete card-edit-cards" id="card-edit-cards">
                <div class="div-card-content-elements">
                    <div class="first-rows">
                        <h1 class="h1-agregar-card">
                            Editar Tipo Credito
                        </h1>
                    </div>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="mi_plugin_simulator_credit_id_edit" value="<?php echo $registro->id; ?>">
                        <div class="total-rows">
                            <div class="div-content-row-inputs">
                                <div class="grid-inputs">
                                    <label class="text-labels">Titulo </label>
                                    <input placeholder="Ordinario 1" type="text" class="input-styles"
                                        name="mi_plugin_simulator_title_credit_edit" id="mi_plugin_simulator_title_credit_edit"
                                        maxlength="100" required value="<?php echo $registro->title; ?>" />
                                </div>
                            </div>
                            <div class="div-content-row-inputs">
                                <div class="grid-inputs">
                                    <label class="text-labels">Tipo de Crédito </label>
                                    <input placeholder="Ordinario 1" type="text" class="input-styles"
                                        name="mi_plugin_simulator_credit_type_credit_edit"
                                        id="mi_plugin_simulator_credit_type_credit_edit" maxlength="100" required
                                        value="<?php echo $registro->type_credit; ?>" />
                                </div>
                            </div>
                            <div class="div-content-row-inputs">
                                <div class="grid-inputs">
                                    <label class="text-labels">Monto Máximo </label>
                                    <input type="text" class="input-styles" name="mi_plugin_simulator_credit_max_amount_edit"
                                        placeholder="100 SMMLV" id="mi_plugin_simulator_credit_max_amount_edit" maxlength="15"
                                        required value="<?php echo $registro->max_amount; ?>" />
                                </div>
                            </div>
                            <div class="div-content-row-inputs">
                                <div class="grid-inputs">
                                    <label class="text-labels">Plazo </label>
                                    <input type="text" class="input-styles" name="mi_plugin_simulator_credit_term_edit"
                                        placeholder="12 meses" id="mi_plugin_simulator_credit_term_edit" maxlength="10" required
                                        value="<?php echo $registro->term; ?>" />
                                </div>
                            </div>
                            <div class="div-content-row-inputs">
                                <div class="grid-inputs">
                                    <label class="text-labels">Tasa </label>
                                    <input type="text" class="input-styles" name="mi_plugin_simulator_credit_rate_edit"
                                        placeholder="1.5 / 6.00" id="mi_plugin_simulator_credit_rate_edit" maxlength="20"
                                        required value="<?php echo $registro->rate; ?>" />
                                </div>
                            </div>
                        </div>
                        <div class="total-rows">
                            <div class="div-content-row-inputs">
                                <div class="grid-inputs">
                                    <label class="text-labels">Requisito </label>
                                    <textarea placeholder="Mínimo 2 meses de afiliación al Fondo..." type="area"
                                        class="textarea-style" name="mi_plugin_simulator_credit_requirements_edit"
                                        id="mi_plugin_simulator_credit_requirements_edit" maxlength="200" required
                                        value="<?php echo $registro->requirements; ?>"></textarea>
                                </div>
                            </div>
                            <div class="div-content-row-inputs">
                                <div class="div-content-row-inputs">
                                    <div class="grid-inputs">
                                        <label class="text-labels">Garantía</label>
                                        <textarea placeholder="Aportes + Ahorros y pagaré..." type="area" class="textarea-style"
                                            name="mi_plugin_simulator_credit_warranty_edit"
                                            id="mi_plugin_simulator_credit_warranty_edit" maxlength="200" required
                                            value="<?php echo $registro->warranty; ?>"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="total-rows">
                            <div class="div-content-row-inputs">
                                <div class="div-content-row-inputs">
                                    <div class="grid-inputs">
                                        <label class="text-labels">Descripción</label>
                                        <textarea placeholder="Este crédito será habilidado y mediante convocatoria..."
                                            type="area" class="textarea-style-description"
                                            name="mi_plugin_simulator_credit_description_credit_edit"
                                            id="mi_plugin_simulator_credit_description_credit_edit" maxlength="300"
                                            value="<?php echo $registro->description_credit; ?>"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="total-rows">
                            <div class="div-content-button">
                                <input class="btn_update" type="submit" id="mi_plugin_simulator_credit_submit_edit"
                                    name="mi_plugin_simulator_credit_submit_edit" value="Guardar">
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <?php
    }
    ?>
        <script>
            var div_form_update = document.querySelector(".div_form_update");
            var btn_update = document.querySelector(".btn_update");

            btn_update.addEventListener("click", function () {
                div_form_update.classList.toggle("novisible");
            });

            var cardAddCard = document.querySelector(".card-add-cards");
            var btnAddCard = document.querySelector(".btn_add_card");
            var btnEditCard = document.querySelector("#edit-card");

            btnAddCard.addEventListener("click", function () {
                cardAddCard.classList.toggle("display");
                let cardEditCard = document.querySelector(".card-edit-cards");

                if (cardEditCard) {
                    cardEditCard.remove();
                }
            });


            let btnUptadeEdit = document.querySelector(".btn_update_edit");

            if (btnUptadeEdit !== null & btnUptadeEdit !== undefined) {
                btnUptadeEdit.addEventListener("click", function () {
                    debugger;
                    let cardEditCard = document.querySelector(".card-edit-cards");
                    cardEditCard.classList.remove("display");
                    cardEditCard.classList.add("novisible");
                });
            }
        </script>
        <?php
}


function shortcode_simulator_credit_func($atts)
{
    // Código que define la funcionalidad del shortcode
    // Puedes escribir aquí el código PHP que desees ejecutar

    // Por ejemplo, aquí hay un ejemplo de consulta a una tabla en la base de datos de WordPress
    global $wpdb;

    // Realiza la consulta a la tabla "wp_mi_tabla" (reemplaza "wp_mi_tabla" con el nombre de tu tabla)
    $results = $wpdb->get_results("SELECT * FROM type_credit_dates");

    // Procesa los resultados de la consulta
    $html_form = '';

    $html_form .= '<div> ' .
        '<div>';
    foreach ($results as $row) {
        $html_form .= ' <h1 className="title-h1-credit" ' .
            'Esta funcionando el shorcode' .
            ' ' . $row->type_credit . ' ' .
            '</h1>';
    }
    $html_form .= '</div>' .
        '</div>';

    return $html_form;
}
add_shortcode('shortcode_simulator_credit', 'shortcode_simulator_credit_func');