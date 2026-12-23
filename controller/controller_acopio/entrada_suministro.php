<?php
// Obtener los datos del movimiento enviados por el formulario
$sede = $_POST['sede'];
$cantidad = $_POST['cantidad'];
$fecha = $_POST['fecha'];

// Cargar los datos del inventario general desde el archivo JSON
$rutadata = __DIR__ . '/../../data/data_acopio/inventario.json';
$data = json_decode(file_get_contents($rutadata), true);
// Buscar la sede indicada y sumar la cantidad recibida a sus suministros
if(file_exists($rutadata)){
    foreach ($data as $key => $value) {
        if ($value['sede'] === $sede) {
            // Guardar el inventario actualizado y confirmar la operación
            $data[$key]['suministro'] += $cantidad;
            file_put_contents($rutadata, json_encode($data , JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            echo "Suministro actualizado correctamente.";
            break;
        }
    }
} else {
    // Informar si el archivo que contiene el inventario no existe
    echo "El archivo no existe.";
}
// Mostrar el suministro del primer registro del inventario
echo $data[0]['suministro'];
?>