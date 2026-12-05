<?php

declare(strict_types=1);

require __DIR__ . '/lib/ui.php';

cabecera(
    'Configurar<br>proceso ETL',
    'Elija el origen (tabla o consulta), los campos, las conversiones y la tabla destino.'
);
?>

<!-- TARJETA DE ORIGEN DE DATOS-->
<div class="card">
  <h3>Origen de los datos</h3>

  <div class="seg">
    <label>
      <input type="radio" name="modo" value="tabla" checked>
      <span>Tabla de la base</span>
    </label>
    <label>
      <input type="radio" name="modo" value="consulta">
      <span>Consulta SQL</span>
    </label>
  </div>

  <div id="boxTabla">
    <label class="f">
      Tabla origen
      <select id="origen"></select>
    </label>
  </div>

  <div id="boxConsulta" class="hidden">
    <label class="f">
      Consulta SELECT 
      <textarea id="consulta" placeholder=""></textarea>
    </label>
    <button id="analizar">Analizar consulta</button>
  </div>

  <p class="hint">Seleccione los campos a extraer:</p>
  <div class="chips" id="chips"></div>
</div>

<!-- TARJETA DE DESTINO (DATA WAREHOUSE)-->
<div class="card">
  <h3>Destino (Data Warehouse)</h3>

  <label class="f">
    Tabla destino
    <select id="destino"></select>
  </label>

  <p class="hint" id="pkinfo"></p>
</div>

<!--TARJETA DE CONVERSIÓN Y MAPEO DE CAMPOS -->
<div class="card">
  <h3>Conversión de datos</h3>

  <p class="hint">
    Cada fila toma un campo del origen, le aplica una conversión y lo envía a una columna del destino.
    Para concatenar escriba el texto a agregar; puede incluir otro campo entre llaves, por ejemplo <code>{a1}</code>.
  </p>

  <table id="maps">
    <thead>
      <tr>
        <th>Campo origen</th>
        <th>Conversión</th>
        <th>Parámetro</th>
        <th>Columna destino</th>
        <th></th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>

  <p>
    <button id="add">+ Agregar fila</button>
  </p>
</div>

<!--TARJETA DE GUARDADO Y EJECUCIÓN-->
<div class="card">
  <h3>Guardar y ejecutar</h3>

  <div class="row">
    <button id="ejecutar" class="primary">Guardar y ejecutar</button>
  </div>

  <pre id="con" style="margin-top:14px"></pre>
</div>

<?php pie(); ?>

<!-- LÓGICA DE INTERFAZ Y LLAMADAS A LA API-->
<script>
  //Estado global y utilidades 
  const tabla = new URLSearchParams(location.search).get('tabla') || '';
  let OPS = {};
  let srcCols = [];
  let dstCols = [];

  const modo  = () => document.querySelector('input[name=modo]:checked').value;
  const filas = () => [...document.querySelectorAll('#maps tbody tr')];
  const opts  = (lista, sel) => lista.map(x => `<option ${x == sel ? 'selected' : ''}>${x}</option>`).join('');
  const esc   = str => (str || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;');

  const reiniciar = () => { $('#maps tbody').innerHTML = ''; };
  const mostrar   = err => log($('#con'), 'x ' + err.message);

  //Gestión de filas de mapeo
  function addRow(m = {}) {
    const tr = document.createElement('tr');

    const opcionesSrc  = opts(srcCols.map(c => c.name), m.src);
    const opcionesOp   = Object.entries(OPS)
      .map(([k, v]) => `<option value="${k}" ${k == m.op ? 'selected' : ''}>${v}</option>`)
      .join('');
    const opcionesDest = dstCols
      .map(c => `<option value="${c.name}" ${c.name == m.dest ? 'selected' : ''}>${c.name} (${c.type})</option>`)
      .join('');

    tr.innerHTML = `
      <td><select class="src">${opcionesSrc}</select></td>
      <td><select class="op">${opcionesOp}</select></td>
      <td><input class="param" placeholder="solo para concatenar" value="${esc(m.param)}"></td>
      <td><select class="dest">${opcionesDest}</select></td>
      <td><button class="x">Eliminar</button></td>
    `;

    tr.querySelector('.x').onclick    = () => { tr.remove(); marcar(); };
    tr.querySelector('.src').onchange = marcar;

    $('#maps tbody').append(tr);
    marcar();
  }

  function marcar() {
    const usados = new Set(filas().map(tr => tr.querySelector('.src').value));
    document.querySelectorAll('#chips input').forEach(chk => {
      chk.checked = usados.has(chk.value);
    });
  }

  function chips() {
    $('#chips').innerHTML = srcCols
      .map(c => `<label class="chip"><input type="checkbox" value="${c.name}"><span>${c.name}</span></label>`)
      .join('');

    document.querySelectorAll('#chips input').forEach(chk => {
      chk.onchange = () => {
        if (chk.checked) {
          const libres = dstCols
            .map(c => c.name)
            .filter(n => !filas().some(tr => tr.querySelector('.dest').value === n));

          const coincidencia = libres.find(n => n.toLowerCase() === chk.value.toLowerCase()) || libres[0];
          addRow({ src: chk.value, op: 'none', dest: coincidencia });
        } else {
          filas()
            .filter(tr => tr.querySelector('.src').value === chk.value)
            .forEach(tr => tr.remove());
        }
        marcar();
      };
    });

    marcar();
  }

  // Serialización del perfil y carga de metadatos 
  const perfil = () => ({
    modo:     modo(),
    origen:   modo() === 'tabla' ? $('#origen').value : '',
    consulta: modo() === 'consulta' ? $('#consulta').value.trim() : '',
    destino:  $('#destino').value,
    maps:     filas().map(tr => ({
      src:   tr.querySelector('.src').value,
      op:    tr.querySelector('.op').value,
      param: tr.querySelector('.param').value,
      dest:  tr.querySelector('.dest').value,
    })),
  });

  function vistaModo() {
    $('#boxTabla').classList.toggle('hidden', modo() !== 'tabla');
    $('#boxConsulta').classList.toggle('hidden', modo() !== 'consulta');
  }

  async function cargarCols() {
    srcCols = modo() === 'tabla'
      ? await api('cols_origen', { t: $('#origen').value })
      : await api('cols_consulta', {}, { consulta: $('#consulta').value });
    chips();
  }

  async function cargarDestino() {
    const res = await api('cols_destino', { t: $('#destino').value });
    dstCols = res.cols;
    $('#pkinfo').textContent = 'Llave primaria del destino (debe tener un campo asignado): ' + res.pk.join(', ');
  }

  async function guardar() {
    await api('guardar', {}, perfil());
    log($('#con'), 'Proceso guardado para ' + $('#destino').value);
  }

  // Inicialización de interfaz 
  async function init() {
    try {
      OPS = await api('ops');
      const [origenes, destinos] = await Promise.all([api('origenes'), api('destinos')]);

      $('#origen').innerHTML  = opts(origenes);
      $('#destino').innerHTML = opts(destinos, tabla);

      // La pantalla siempre arranca en blanco: NO se cargan consulta, campos ni mapeos guardados.
      // El perfil guardado sigue existiendo (lo usan los botones de index.php) y solo
      // se reemplaza cuando se pulsa "Guardar y ejecutar".
      vistaModo();
      await cargarDestino();
      await cargarCols();   // en modo tabla muestra los campos de la tabla, todos sin marcar
    } catch (e) {
      mostrar(e);
    }
  }

  document.querySelectorAll('input[name=modo]').forEach(radio => {
    radio.onchange = async () => {
      vistaModo();
      reiniciar();
      srcCols = [];
      chips();
      if (modo() === 'tabla') {
        try { await cargarCols(); } catch (e) { mostrar(e); }
      }
    };
  });

  $('#origen').onchange = async () => {
    reiniciar();
    try { await cargarCols(); } catch (e) { mostrar(e); }
  };

  $('#analizar').onclick = async () => {
    reiniciar();
    srcCols = [];
    chips();
    try {
      await cargarCols();
      log($('#con'), '-> Consulta analizada: ' + srcCols.length + ' columnas.');
    } catch (e) {
      mostrar(e);
    }
  };

  // Al vaciar la consulta: se limpian chips y filas de mapeo de la pantalla.
  // El perfil guardado NO se toca; solo cambia cuando se guarda una configuración válida.
  $('#consulta').addEventListener('input', () => {
    if ($('#consulta').value.trim() !== '') return;

    reiniciar();
    srcCols = [];
    chips();
  });

  $('#destino').onchange = async () => {
    reiniciar();
    try {
      await cargarDestino();
      chips();
    } catch (e) {
      mostrar(e);
    }
  };

  $('#add').onclick = () => addRow();

  $('#ejecutar').onclick = async () => {
    const consola = $('#con');
    consola.textContent = '';

    try {
      await guardar();
      log(consola, '-> Ejecutando...');
      pintar(consola, await api('ejecutar', {}, { perfil: perfil() }));
    } catch (e) {
      mostrar(e);
    }
  };

  init();
</script>
</body>
</html>
