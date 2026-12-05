//ACCESO AL HTML Y CONEXIÓN CON API.PHP

 //Busca y devuelve el primer elemento de la pantalla que coincida.
const $ = selector => document.querySelector(selector);

//Realiza peticiones GET o POST hacia api.php con un límite de espera de 2 minutos.
async function api(accion, params = {}, body = null) {
  const controller = new AbortController();
  const timeoutId  = setTimeout(() => controller.abort(), 120000);
  let response;

  try {
    const query = new URLSearchParams({ a: accion, ...params });

    response = await fetch(`api.php?${query}`, {
      method:  body ? 'POST' : 'GET',
      headers: { 'Content-Type': 'application/json' },
      body:    body ? JSON.stringify(body) : undefined,
      signal:  controller.signal,
    });
  } catch (err) {
    if (err.name === 'AbortError') {
      throw new Error(
        'Tiempo de espera agotado: Oracle puede estar esperando un COMMIT pendiente en otra sesión (SQL Developer).'
      );
    }
    throw new Error('No se pudo conectar con el servidor PHP: ' + err.message);
  } finally {
    clearTimeout(timeoutId);
  }

  const data = await response.json().catch(() => {
    throw new Error('Respuesta inválida del servidor PHP (revise la consola de php -S).');
  });

  if (!response.ok || (data && data.error)) {
    throw new Error(data.error || 'Error de servidor');
  }

  return data;
}

//CONSOLA DE SALIDA EN INTERFAZ

//Agrega una línea de texto al contenedor de consola y desplaza el scroll al final.
function log(contenedor, texto) {
  contenedor.textContent += texto + '\n';
  contenedor.scrollTop = contenedor.scrollHeight;
}

//Formatea e imprime el resultado de ejecución de un proceso ETL en la consola.
function pintar(contenedor, resultado) {
  (resultado.log || []).forEach(linea => log(contenedor, '   ' + linea));

  if (resultado.ok) {
    log(contenedor, '-> ' + resultado.mensaje);
  } else {
    log(contenedor, 'x ERROR en la etapa: ' + resultado.etapa);
    log(contenedor, '   Motivo: ' + resultado.mensaje);
  }
}
