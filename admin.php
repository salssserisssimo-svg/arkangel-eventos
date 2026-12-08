<?php
session_start();
$autenticado = !empty($_SESSION["admin_autenticado"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel Privado | Arkangel Eventos</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="index.css" />
</head>
<body>

  <header>
    <div class="nav-wrapper">
      <a href="index.html" class="logo">Arkangel <span>Eventos</span></a>
      <nav aria-label="Navegación administrativa">
        <ul>
          <li><a href="index.html">← Volver a la web pública</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main style="max-width: 860px;">
    <section class="panel panel-list">
      <div class="section-header">
        <span>Acceso Restringido · Administración</span>
        <h2>Panel Privado de Clientes</h2>
      </div>

      <div id="bloqueoPrivado" class="privado-box" style="<?php echo $autenticado ? 'display:none;' : ''; ?>">
        <p class="privado-texto">
          Esta sección es privada. Ingresa la clave de administración para consultar las solicitudes registradas.
        </p>
        <div class="form-group">
          <label for="clavePrivada">Clave de acceso</label>
          <input
            type="password"
            id="clavePrivada"
            placeholder="Introduce la clave de acceso"
            onkeydown="if(event.key==='Enter') iniciarSesionAdmin()"
          />
        </div>
        <button type="button" class="btn" id="btnLogin" onclick="iniciarSesionAdmin()">
          Iniciar Sesión
        </button>
        <div id="errorClave" class="alerta err" role="alert"></div>
      </div>

      <div id="contenidoPrivado" class="privado-contenido" style="<?php echo $autenticado ? '' : 'display:none;'; ?>">
        <div class="privado-barra" style="flex-wrap: wrap;">
          <span class="privado-estado">● Sesión privada activa (<span id="contadorClientes">0</span> registros)</span>
          <div style="display:flex; gap:0.5rem;">
            <button type="button" class="btn btn-outline btn-sm" onclick="cargarClientesPrivados()">
              Actualizar
            </button>
            <button type="button" class="btn btn-outline btn-sm" onclick="cerrarSesionAdmin()">
              Cerrar sesión
            </button>
          </div>
        </div>

        <div class="form-group" style="margin-top: 1rem;">
          <label for="buscadorClientes">Filtrar solicitudes</label>
          <input
            type="search"
            id="buscadorClientes"
            placeholder="Buscar por nombre, correo, tipo de evento o salón..."
            oninput="filtrarClientes()"
          />
        </div>

        <ul id="listaClientes" class="lista-clientes">
          <li class="cliente-card cliente-vacio">Cargando solicitudes...</li>
        </ul>
      </div>
    </section>
  </main>

  <script>
    let clientesCache = [];

    function renderizarListaClientes(listaClientes) {
      const lista = document.getElementById("listaClientes");
      const contador = document.getElementById("contadorClientes");
      lista.innerHTML = "";
      if (contador) contador.textContent = listaClientes.length;

      if (!Array.isArray(listaClientes) || listaClientes.length === 0) {
        lista.innerHTML = '<li class="cliente-card cliente-vacio">No hay solicitudes que coincidan.</li>';
        return;
      }

      listaClientes.forEach(function (cliente) {
        const li = document.createElement("li");
        li.className = "cliente-card";

        const top = document.createElement("div");
        top.className = "cliente-top";
        const strong = document.createElement("strong");
        strong.textContent = cliente.nombre || "";
        const pill = document.createElement("span");
        pill.className = "pill-evento";
        pill.textContent = cliente.tipo_evento || "";
        top.appendChild(strong);
        top.appendChild(pill);

        const meta1 = document.createElement("div");
        meta1.className = "cliente-meta";
        meta1.textContent = "Correo: " + (cliente.correo || "") + (cliente.telefono ? " · Tel: " + cliente.telefono : "");

        const meta2 = document.createElement("div");
        meta2.className = "cliente-meta";
        meta2.textContent = "Fecha evento: " + (cliente.fecha_evento || "Por confirmar") + (cliente.invitados ? " · Invitados: " + cliente.invitados : "");

        li.appendChild(top);
        li.appendChild(meta1);
        li.appendChild(meta2);

        if (cliente.detalles) {
          const notas = document.createElement("div");
          notas.className = "cliente-notas";
          notas.textContent = "Notas: " + cliente.detalles;
          li.appendChild(notas);
        }

        lista.appendChild(li);
      });
    }

    function filtrarClientes() {
      const texto = (document.getElementById("buscadorClientes").value || "").toLowerCase().trim();
      if (!texto) {
        renderizarListaClientes(clientesCache);
        return;
      }
      const filtrados = clientesCache.filter(function (c) {
        const bloque = [c.nombre, c.correo, c.telefono, c.tipo_evento, c.detalles].join(" ").toLowerCase();
        return bloque.includes(texto);
      });
      renderizarListaClientes(filtrados);
    }

    async function cargarClientesPrivados() {
      try {
        const respuesta = await fetch("obtener_clientes.php");
        const data = await respuesta.json();
        if (!respuesta.ok || !data.ok) {
          document.getElementById("contenidoPrivado").style.display = "none";
          document.getElementById("bloqueoPrivado").style.display = "block";
          return;
        }
        clientesCache = data.clientes || [];
        filtrarClientes();
      } catch (error) {
        console.error("Error al cargar clientes:", error);
      }
    }

    async function iniciarSesionAdmin() {
      const inputClave = document.getElementById("clavePrivada");
      const errorClave = document.getElementById("errorClave");
      const btnLogin = document.getElementById("btnLogin");

      const datos = new URLSearchParams();
      datos.append("accion", "login");
      datos.append("clave", inputClave.value);

      try {
        btnLogin.disabled = true;
        const respuesta = await fetch("admin_auth.php", {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: datos.toString()
        });
        const data = await respuesta.json();

        if (!respuesta.ok || !data.ok) {
          errorClave.textContent = data.mensaje || "Clave incorrecta.";
          errorClave.className = "alerta err";
          return;
        }

        errorClave.textContent = "";
        inputClave.value = "";
        document.getElementById("bloqueoPrivado").style.display = "none";
        document.getElementById("contenidoPrivado").style.display = "block";
        await cargarClientesPrivados();
      } catch (error) {
        errorClave.textContent = "Error de conexión con el servidor.";
        errorClave.className = "alerta err";
      } finally {
        btnLogin.disabled = false;
      }
    }

    async function cerrarSesionAdmin() {
      await fetch("admin_auth.php?accion=logout", { method: "POST" });
      clientesCache = [];
      document.getElementById("listaClientes").innerHTML = "";
      document.getElementById("contenidoPrivado").style.display = "none";
      document.getElementById("bloqueoPrivado").style.display = "block";
    }

    <?php if ($autenticado): ?>
    document.addEventListener("DOMContentLoaded", cargarClientesPrivados);
    <?php endif; ?>
  </script>

</body>
</html>