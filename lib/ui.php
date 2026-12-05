<?php

declare(strict_types=1);

//CABECERA Y ESTRUCTURA SUPERIOR DE LA PAGINA

//Imprime la apertura del documento HTML, la barra de navegación y el encabezaDO
function cabecera(string $titulo, string $subtitulo, bool $compacto = false): void
{
    $paginaActual = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $tituloLimpio = htmlspecialchars(strip_tags(str_replace('<br>', ' ', $titulo)));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $tituloLimpio ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- Barra superior -->
  <div class="top">ETL PHP · Grupo 6 · Data Warehouse del supermercado</div>

  <!-- Navegación principal -->
  <nav>
    <div class="logo">
      <svg viewBox="0 0 24 24" fill="none" stroke="#2f4f3e" stroke-width="1.8" stroke-linecap="round">
        <path d="M5 19C5 10 10 5 20 4c0 10-5 15-14 15z" />
        <path d="M5 19c3-5 6-8 10-10" />
      </svg>
      UNIVERSIDAD NACIONAL AUTÓNOMA DE HONDURAS
    </div>

    <div class="links">
      <a href="index.php" class="<?= $paginaActual === 'index.php' ? 'act' : '' ?>">Inicio</a>
      <a href="configurar.php" class="<?= $paginaActual === 'configurar.php' ? 'act' : '' ?>">Configurar</a>
    </div>
  </nav>

  <!-- Encabezado principal -->
  <header class="hero<?= $compacto ? ' compact' : '' ?>">
    <span class="eyebrow"> Extraer - Transformar - Cargar</span>
    <h1><?= $titulo ?></h1>
    <p class="sub"><?= htmlspecialchars($subtitulo) ?></p>
    <svg class="under" viewBox="0 0 260 20">
      <path d="M4 12 C60 4 120 16 256 6" fill="none" stroke="#d99a3e" stroke-width="4" stroke-linecap="round" />
    </svg>
  </header>

  <main>
<?php
}

//Cierra la etiqueta <main> e incluye el script principal de la interfaz.
function pie(): void
{
?>
  </main>
  <script src="app.js"></script>
<?php
}
