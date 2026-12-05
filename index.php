<?php

declare(strict_types=1);

require __DIR__ . '/lib/ui.php';

cabecera(
    'PROYECTO ADMINISTRACIÓN DE BD.<br>PROCESO ETL',
    'Un proceso ETL por cada tabla del Data Warehouse.',
    true
);
?>

<div class="lista">

  <!-- BARRA DE EJECUCIÓN DE TODAS LAS TABLAS -->
  <div class="card row">
    <button id="btnTodos" class="primary">Ejecutar todos</button>
    <span class="hint" style="margin:0">
      Carga todas las tablas: primero las dimensiones y al final la tabla de hechos.
    </span>
  </div>

  <!--TABLA DE ESTADO DEL DATA WAREHOUSE -->
  <table>
    <thead>
      <tr>
        <th>Tablas del Data Warehouse</th>
        <th class="n">Filas en DW</th>
        <th class="acc"></th>
      </tr>
    </thead>
    <tbody id="tb"></tbody>
  </table>

  <!--CONSOLA DE SALIDA -->
  <h3 id="consola" style="margin-top:26px">Consola</h3>
  <pre id="con"></pre>

</div>

<?php pie(); ?>

<!--LÓGICA DE CARGA Y EJECUCIÓN DE PROCESOS-->
<script>
  const consola = $('#con');
  let enCurso = false;


//Consulta el estado actual de las tablas del Data Warehouse y dibuja la tabla.
  async function cargar() {
    try {
      const estado = await api('estado');

      $('#tb').innerHTML = estado.map(item => `
        <tr>
          <td><b>${item.tabla}</b></td>
          <td class="n">${item.filas ?? 'no existe'}</td>
          <td class="acc">
            <a class="btn ghost" href="configurar.php?tabla=${item.tabla}">Configurar</a>
            <button onclick="correr('${item.tabla}')">Ejecutar</button>
          </td>
        </tr>
      `).join('');
    } catch (err) {
      log(consola, 'x ' + err.message);
    }
  }

//Ejecuta el proceso ETL individual de una tabla destino.
  async function correr(tabla) {
    if (enCurso) {
      log(consola, '… Espere: hay un proceso ejecutándose.');
      return false;
    }

    enCurso = true;
    log(consola, `-> Ejecutando ETL de ${tabla}...`);

    let ok = false;

    try {
      const res = await api('ejecutar', {}, { destino: tabla });
      pintar(consola, res);
      ok = res.ok;
    } catch (err) {
      log(consola, 'x ' + err.message);
    }

    enCurso = false;
    await cargar();
    return ok;
  }

//  Ejecuta secuencialmente todos los procesos ETL en el orden definido (dimensiones -> hechos).
  $('#btnTodos').onclick = async () => {
    if (enCurso) return;

    let estado;
    try {
      estado = await api('estado');
    } catch (err) {
      log(consola, 'x ' + err.message);
      return;
    }

    for (const [indice, item] of estado.entries()) {
      log(consola, `Proceso ${indice + 1} de ${estado.length} —`);

      if (!item.perfil) {
        log(consola, `Se detiene: ${item.tabla} no tiene proceso configurado.`);
        return;
      }

      const exito = await correr(item.tabla);
      if (!exito) {
        log(consola, 'Se detuvo la ejecución por el error anterior.');
        return;
      }
    }

    log(consola, 'Todos los procesos terminaron con éxito.');
  };

  // Carga inicial al abrir la página
  cargar();
</script>
</body>
</html>
