<?php

/** Dashboard de Analíticas Empresariales 
 * 
 *  Módulo: BusinessAnalytics para Dolibarr
 *  @author Balsera Developer
 * 
 */

// Cargamos el entorno Dolibarr
require_once $_SERVER['DOCUMENT_ROOT'] . '/dolibarr/htdocs/main.inc.php';
// Verificar que Dolibarr se cargó correctamente
if (!defined('DOL_DOCUMENT_ROOT')) {
    die('Error: Dolibarr environment not loaded');
}

// Librerías de Dolibarr
require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions2.lib.php';

// Verificar permisos del usuario para ver el dashboard
if (!isset($user) || !$user->rights->businessanalytics->dashboard->read) {
    accessforbidden();
}

// Parámetros de fecha por defecto (año y mes)
$year = GETPOST('year', 'int') ? GETPOST('year', 'int') : date('Y');
$month = GETPOST('month', 'int') ? GETPOST('month', 'int') : date('m');

// Inicio de página Dolibarr
llxHeader('', 'Analytics Dashboard', '');

// Título de la ficha
print load_fiche_titre('Dashboard de Analíticas Empresariales', '', 'fa-chart-line');

?>

<link rel="stylesheet" type="text/css" href="style.css">

<!-- Contenedor principal del dashboard -->
<div class="dashboard-container">
    <!-- Filtros de año y mes -->
    <div class="filters">
        <form method="GET">
            <div class="filter-container">
                <strong class="filtros-title">Filtros</strong>
                <!-- Selector de año -->
                <select name="year" onchange="this.form.submit()">
                    <?php
                    // Opciones de los últimos 5 años
                    for ($y = date('Y'); $y >= date('Y') - 5; $y--) {
                        $selected = ($y == $year) ? 'selected' : '';
                        echo "<option value='$y' $selected>$y</option>";
                    }
                    ?>
                </select>
                <!-- Selector de mes -->
                <select name="month" onchange="this.form.submit()">
                    <option value="0" <?= ($month == 0) ? 'selected' : '' ?>>Todo el año</option>
                    <?php
                    for ($m = 1; $m <= 12; $m++) {
                        $selected = ($m == $month) ? "selected" : '';
                        $meses = array(
                            1 => "Enero", 2 => "Febrero",
                            3 => "Marzo", 4 => "Abril",
                            5 => "Mayo", 6 => "Junio",
                            7 => "Julio", 8 => "Agosto",
                            9 => "Septiembre", 10 => "Octubre",
                            11 => "Noviembre", 12 => "Diciembre"
                        );
                        echo "<option value='$m' $selected>$meses[$m]</option>";
                    }
                    ?>
                </select>
            </div>
        </form>
  </div>
        <!-- KPIs principales -->
        <div class="col-md-5">
            <!-- KPI: Clientes nuevos -->
            <div class="col-md-3">
                <div class="kpi-card customers">
                    <div class="kpi-label">
                        <img src="https://cdn-icons-png.flaticon.com/512/747/747376.png" alt="Clientes Nuevos" style="width:40px;vertical-align:middle;margin-right:5px;">
                        Clientes Nuevos
                    </div>
                    <div class="kpi-number">
                        <?php
                        // Consulta SQL para contar clientes nuevos en el periodo seleccionado
                        $sql = "SELECT COUNT(*) as total FROM " . MAIN_DB_PREFIX . "societe s 
                        WHERE s.client IN (1,3)";
                        if ($month > 0) {
                            $sql .= " AND YEAR(s.datec) = $year AND MONTH(s.datec) = $month";
                        } else {
                            $sql .= " AND YEAR(s.datec) = $year";
                        }
                        $result = $db->query($sql);
                        if ($result) {
                            $obj = $db->fetch_object($result);
                            echo $obj->total ?? 0;
                        } else {
                            echo "0";
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- KPI: Productos activos -->
            <div class="col-md-3">
                <div class="kpi-card products">
                    <div class="kpi-label">
                        <img src="https://cdn-icons-png.flaticon.com/512/679/679720.png" alt="Productos Activos" style="width:40px;vertical-align:middle;margin-right:5px;">
                        Productos Activos
                    </div>
                    <div class="kpi-number">
                        <?php
                        // Consulta SQL para contar productos activos
                        $sql = "SELECT COUNT(*) as total FROM " . MAIN_DB_PREFIX . "product p 
                        WHERE p.tosell = 1";
                        $result = $db->query($sql);
                        if ($result) {
                            $obj = $db->fetch_object($result);
                            echo $obj->total ?? 0;
                        } else {
                            echo "0";
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- KPI: Facturas pendientes -->
            <div class="col-md-3">
                <div class="kpi-card invoices">
                    <div class="kpi-label">
                        <img src="https://raw.githubusercontent.com/lucide-icons/lucide/main/icons/file-text.svg" alt="Facturas Pendientes" style="width:40px;vertical-align:middle;margin-right:5px;">
                        Facturas Pendientes
                    </div>
                    <div class="kpi-number">
                        <?php
                        // Consulta SQL para contar facturas pendientes de pago
                        $sql = "SELECT COUNT(*) as total FROM " . MAIN_DB_PREFIX . "facture f 
                        WHERE f.fk_statut = 1 AND f.paye = 0";
                        $result = $db->query($sql);
                        if ($result) {
                            $obj = $db->fetch_object($result);
                            echo $obj->total ?? 0;
                        } else {
                            echo "0";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
  

    <!-- KPI: Ventas totales -->
    <div class="kpi-card-sales">
        <div class="kpi-label">Ventas totales</div>
        <div class="kpi-number" id="totalSales">
            <?php
            // Consulta SQL para sumar el total de ventas (total_ht) de facturas validadas
            $sql = "SELECT SUM(f.total_ht) as total FROM " . MAIN_DB_PREFIX . "facture f WHERE f.fk_statut >= 1";
            // Filtrado por fechas
            if ($month > 0) {
                $sql .= " AND YEAR(f.datec) = $year AND MONTH(f.datec) = $month";
            } else {
                $sql .= " AND YEAR(f.date_valid) = $year";
            }
            $result = $db->query($sql);
            if ($result) {
                $obj = $db->fetch_object($result);
                echo number_format($obj->total ?? 0, 2, ',', '.');
            } else {
                echo "0.00";
            }
            ?>€
        </div>
    </div>
</div>

<!-- SECCIÓN DE GRÁFICOS -->
<div class="charts-container">
    <div class="graficos-fila">
        <div class="grafico-item">
            <h4>Evolución de Ventas <?= $year ?></h4>
            <canvas id="salesChart" width="400" height="200"></canvas>
        </div>
        <div class="grafico-item">
            <h4>Top Clientes</h4>
            <canvas id="customersChart" width="400" height="200"></canvas>
        </div>
        <div class="grafico-item">
            <h4>Ventas por Producto</h4>
            <canvas id="productsChart" width="400" height="200"></canvas>
        </div>
    </div>
</div>

</div>

</div>

<!-- Chart.js para los gráficos -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>

<?php
// Datos para gráfico de evolución de ventas por mes
$salesData = array();
$labels = array();
for ($i = 1; $i <= 12; $i++) {
    $sql = "SELECT SUM(f.total_ht) as total FROM " . MAIN_DB_PREFIX . "facture f 
            WHERE f.fk_statut >= 1 AND YEAR(f.datec) = $year AND MONTH(f.datec) = $i";
    $result = $db->query($sql);
    if ($result) {
        $obj = $db->fetch_object($result);
        $salesData[] = floatval($obj->total ?? 0);
    } else {
        $salesData[] = 0;
    }
    $labels[] = date('M', mktime(0, 0, 0, $i, 1));
}

// Datos para gráfico de top clientes
$customersData = array();
$customerLabels = array();
$sql = "SELECT s.nom, SUM(f.total_ht) as total 
        FROM " . MAIN_DB_PREFIX . "facture f 
        INNER JOIN " . MAIN_DB_PREFIX . "societe s ON f.fk_soc = s.rowid 
        WHERE f.fk_statut >= 1 AND YEAR(f.datec) = $year 
        GROUP BY s.rowid 
        ORDER BY total DESC LIMIT 5";
$result = $db->query($sql);
if ($result) {
    while ($obj = $db->fetch_object($result)) {
        $customerLabels[] = $obj->nom;
        $customersData[] = floatval($obj->total);
    }
}
?>

<script>
    // Mostrar datos en consola para depuración
    console.log('Sales Data:', <?php echo json_encode($salesData); ?>);
    console.log('Labels:', <?php echo json_encode($labels); ?>);
    console.log('Customer Data:', <?php echo json_encode($customersData); ?>);
    console.log('Customer Labels:', <?php echo json_encode($customerLabels); ?>);

    // Verificar que Chart.js está cargado
    if (typeof Chart === 'undefined') {
        console.error('Chart.js no está cargado correctamente');
        alert('Error: Chart.js no está disponible');
    } else {
        console.log('Chart.js cargado correctamente');
    }

    // Verificar que los elementos canvas existen
    if (!document.getElementById('salesChart')) {
        console.error('Elemento salesChart no encontrado');
    }
    if (!document.getElementById('customersChart')) {
        console.error('Elemento customersChart no encontrado');
    }
    if (!document.getElementById('productsChart')) {
        console.error('Elemento productsChart no encontrado');
    }

    // Crear gráfico de evolución de ventas (línea)
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($labels); ?>,
            datasets: [{
                label: 'Ventas (€)',
                data: <?php echo json_encode($salesData); ?>,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString() + '€';
                        }
                    }
                }
            }
        }
    });

    // Crear gráfico de top clientes (doughnut)
    const customersCtx = document.getElementById('customersChart').getContext('2d');
    const customersChart = new Chart(customersCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($customerLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($customersData); ?>,
                backgroundColor: [
                    '#FF6384',
                    '#36A2EB',
                    '#FFCE56',
                    '#4BC0C0',
                    '#9966FF'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Crear gráfico de ventas por producto (bar, datos simulados)
    const productsCtx = document.getElementById('productsChart').getContext('2d');
    const productsChart = new Chart(productsCtx, {
        type: 'bar',
        data: {
            labels: ['Producto A', 'Producto B', 'Producto C', 'Producto D', 'Producto E'],
            datasets: [{
                label: 'Ventas por Producto',
                data: [12000, 8500, 15600, 7200, 9800],
                backgroundColor: 'rgba(102, 126, 234, 0.8)',
                borderColor: '#667eea',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString() + '€';
                        }
                    }
                }
            }
        }
    });
</script>

<?php
// Fin de página Dolibarr
if (function_exists('llxFooter')) {
    llxFooter();
} else {
    print '</body></html>';
}
?>
